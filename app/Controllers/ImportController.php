<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Request;
use Tracelabs\Models\Investigation;
use Tracelabs\Services\LogNormalizer;
use Tracelabs\Services\CaseAccessDenied;
use Tracelabs\Services\RuleEngine;
use Tracelabs\Services\MLServiceClient;

class ImportController extends Controller
{
    public static function limits(): array
    {
        $post = ini_parse_quantity((string)ini_get('post_max_size'));
        $file = ini_parse_quantity((string)ini_get('upload_max_filesize'));
        $batch = ($post > 0) ? max(0, $post - 65536) : PHP_INT_MAX;
        if (getenv('VERCEL') || getenv('VERCEL_URL')) {
            // Leave headroom for multipart fields and headers on the hosted PHP function.
            $batch = min($batch, 4 * 1024 * 1024);
        }
        return [
            'file' => min($batch, $file > 0 ? $file : PHP_INT_MAX, LogNormalizer::MAX_FILE_BYTES),
            'batch' => min($batch, LogNormalizer::MAX_FILE_BYTES * (int)ini_get('max_file_uploads')),
            'count' => (int)ini_get('max_file_uploads'),
        ];
    }

    public function show(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireAccessibleInvestigation($id);
        if (!$investigation) {
            return;
        }

        $files = Investigation::getFiles($id);

        $this->view('import/index', [
            'pageTitle' => "Log Ingestion — {$investigation['title']}",
            'investigation' => $investigation,
            'files' => $files,
            'summary' => null,
            'error' => null,
            'welcome' => ($request->get('welcome') === '1')
        ]);
    }

    public function upload(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireAccessibleInvestigation($id);
        if (!$investigation) {
            return;
        }
        if (!$this->requireCaseWriter()) {
            return;
        }
        if (!$this->requireCsrf($request)) {
            return;
        }

        $uploads = $this->collectUploads();
        if (empty($uploads)) {
            $this->renderError($id, $investigation, 'Please select one or more valid log files to upload.');
            return;
        }

        $limits = self::limits();
        if (count($uploads) > $limits['count'] || array_sum(array_column($uploads, 'size')) > $limits['batch']) {
            $this->renderError($id, $investigation, 'This batch exceeds the upload limit. Select fewer files.', 413);
            return;
        }
        $processed = 0;
        $lastSha256 = '';
        $errors = [];
        $status = 422;

        foreach ($uploads as $file) {
            $filename = basename((string)$file['name']);
            $tempPath = (string)$file['tmp_name'];
            $fileSize = (int)($file['size'] ?? 0);


            if (strlen($filename) > 255 || !preg_match('//u', $filename)) {
                $errors[] = 'Invalid or overly long file name.';
                continue;
            }
            if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $fileSize > $limits['file']) {
                $errors[] = "{$filename}: file exceeds the upload limit.";
                $status = 413;
                continue;
            }
            if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($tempPath)) {
                $errors[] = "{$filename}: upload failed.";
                continue;
            }
            if ($fileSize <= 0) {
                $errors[] = "{$filename}: empty file.";
                continue;
            }
            if (LogNormalizer::formatFor($filename) === null) {
                $errors[] = "{$filename}: unsupported format. Export as structured CSV, JSON, Windows XML or a supported text log.";
                continue;
            }
            try {
                $importResult = LogNormalizer::process($id, $tempPath, $filename, (int)$_SESSION['user_id']);
                $lastSha256 = (string)($importResult['sha256_hash'] ?? '');
                $processed++;
            } catch (CaseAccessDenied $e) {
                $this->accessLost(); return;
            } catch (\Throwable $e) {
                if (get_class($e) === \RuntimeException::class) {
                    $errors[] = "{$filename}: " . $e->getMessage();
                    if (str_starts_with($e->getMessage(), 'Identical evidence')) {
                        $status = 409;
                    }
                } else {
                    error_log('TraceLab import failed (' . get_class($e) . ')');
                    $errors[] = "{$filename}: unable to save these records. Please retry.";
                    $status = 503;
                }
            }
        }

        if ($processed === 0) {
            $msg = !empty($errors) ? implode(' ', $errors) : 'No valid files could be ingested.';
            $this->renderError($id, $investigation, $msg, $status);
            return;
        }

        // Run detection rules and ML scoring once after all files in the batch are ingested
        try {
            RuleEngine::analyze($id, (int)$_SESSION['user_id']);
            MLServiceClient::scoreInvestigation($id, (int)$_SESSION['user_id']);
        } catch (CaseAccessDenied $e) {
            $this->accessLost(); return;
        } catch (\Throwable $e) {
            error_log('TraceLab post-import analysis interrupted (' . get_class($e) . ')');
            $this->renderError($id, $investigation, 'Evidence saved. Analysis did not finish. Re-run it from Detections without re-uploading the files.', 503);
            return;
        }

        $this->redirect("/investigations/{$id}/timeline?imported={$processed}&rejected=" . count($errors) . "&sha256=" . urlencode($lastSha256));
    }

    /**
     * Normalizes both multi-file (log_files[]) and single-file (log_file) PHP upload arrays.
     *
     * @return array<int, array{name:string, tmp_name:string, size:int, error:int}>
     */
    private function collectUploads(): array
    {
        $items = [];

        if (isset($_FILES['log_files']) && is_array($_FILES['log_files']['name'])) {
            $count = count($_FILES['log_files']['name']);
            for ($i = 0; $i < $count; $i++) {
                $err = (int)($_FILES['log_files']['error'][$i] ?? UPLOAD_ERR_NO_FILE);
                if ($err === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $items[] = [
                    'name' => (string)($_FILES['log_files']['name'][$i] ?? ''),
                    'tmp_name' => (string)($_FILES['log_files']['tmp_name'][$i] ?? ''),
                    'size' => (int)($_FILES['log_files']['size'][$i] ?? 0),
                    'error' => $err,
                ];
            }
            return $items;
        }

        if (isset($_FILES['log_file']) && is_array($_FILES['log_file'])) {
            $err = (int)($_FILES['log_file']['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($err !== UPLOAD_ERR_NO_FILE) {
                $items[] = [
                    'name' => (string)($_FILES['log_file']['name'] ?? ''),
                    'tmp_name' => (string)($_FILES['log_file']['tmp_name'] ?? ''),
                    'size' => (int)($_FILES['log_file']['size'] ?? 0),
                    'error' => $err,
                ];
            }
        }

        return $items;
    }

    private function accessLost(): void
    {
        http_response_code(403);
        $this->view('errors/403', ['pageTitle'=>'Access denied','message'=>'Investigation access is no longer available.']);
    }

    private function renderError(int $id, array $investigation, string $message, int $status = 422): void
    {
        http_response_code($status);
        $files = Investigation::getFiles($id);
        $this->view('import/index', [
            'pageTitle' => "Log Ingestion — {$investigation['title']}",
            'investigation' => $investigation,
            'files' => $files,
            'summary' => null,
            'error' => $message,
            'welcome' => false,
        ]);
    }
}
