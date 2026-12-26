<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Request;
use Tracelabs\Models\Investigation;
use Tracelabs\Services\LogNormalizer;
use Tracelabs\Services\RuleEngine;
use Tracelabs\Services\MLServiceClient;

class ImportController extends Controller
{
    private const ALLOWED_EXTS = ['csv', 'json', 'jsonl', 'ndjson', 'log', 'txt', 'syslog', 'xml'];
    private const MAX_FILE_BYTES = 10 * 1024 * 1024;

    public function show(Request $request, array $params): void
    {
        $id = (int)$params['id'];
        $investigation = $this->requireOwnedInvestigation($id);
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
        $investigation = $this->requireOwnedInvestigation($id);
        if (!$investigation) {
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

        $processed = 0;
        $lastSha256 = '';
        $errors = [];

        foreach ($uploads as $file) {
            $filename = basename((string)$file['name']);
            $tempPath = (string)$file['tmp_name'];
            $fileSize = (int)($file['size'] ?? 0);
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = "{$filename}: upload failed.";
                continue;
            }
            if ($fileSize <= 0 || $fileSize > self::MAX_FILE_BYTES) {
                $errors[] = "{$filename}: file size must be between 1 byte and 10 MB.";
                continue;
            }
            if (!in_array($ext, self::ALLOWED_EXTS, true)) {
                $errors[] = "{$filename}: unsupported format (.{$ext}).";
                continue;
            }
            if ($ext === 'json') {
                $rawContent = @file_get_contents($tempPath);
                if ($rawContent === false || (json_decode($rawContent, true) === null && !str_contains($rawContent, '{'))) {
                    $errors[] = "{$filename}: malformed or unreadable JSON.";
                    continue;
                }
            }

            try {
                $importResult = LogNormalizer::process($id, $tempPath, $filename);
                $lastSha256 = (string)($importResult['sha256_hash'] ?? '');
                $processed++;
            } catch (\Throwable $e) {
                $errors[] = "{$filename}: " . $e->getMessage();
            }
        }

        if ($processed === 0) {
            $msg = !empty($errors) ? implode(' ', $errors) : 'No valid files could be ingested.';
            $this->renderError($id, $investigation, $msg);
            return;
        }

        // Run detection rules and ML scoring once after all files in the batch are ingested
        RuleEngine::analyze($id);
        MLServiceClient::scoreInvestigation($id);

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

    private function renderError(int $id, array $investigation, string $message): void
    {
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
