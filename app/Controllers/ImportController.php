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

        // Check if sample data load requested
        $sampleType = $request->post('sample_dataset');
        if ($sampleType) {
            $samplePath = match($sampleType) {
                'auth' => __DIR__ . '/../../sample_data/scenario_1_brute_force.csv',
                'firewall' => __DIR__ . '/../../sample_data/scenario_2_firewall_exfil.json',
                'insider' => __DIR__ . '/../../sample_data/scenario_3_insider_threat.csv',
                'baseline' => __DIR__ . '/../../sample_data/scenario_4_clean_baseline.csv',
                default => null
            };

            if ($samplePath && file_exists($samplePath)) {
                $filename = basename($samplePath);
                $importResult = LogNormalizer::process($id, $samplePath, $filename);

                // Auto-run detection rules and ML scoring on import
                RuleEngine::analyze($id);
                MLServiceClient::scoreInvestigation($id);

                $this->redirect("/investigations/{$id}/timeline?imported=1&sha256=" . $importResult['sha256_hash']);
                return;
            }
        }

        // Handle uploaded file
        if (!isset($_FILES['log_file']) || $_FILES['log_file']['error'] !== UPLOAD_ERR_OK) {
            $files = Investigation::getFiles($id);
            $this->view('import/index', [
                'pageTitle' => "Import & Normalize Logs",
                'investigation' => $investigation,
                'files' => $files,
                'summary' => null,
                'error' => 'Please select a valid CSV or JSON file to upload.'
            ]);
            return;
        }

        $file = $_FILES['log_file'];
        $filename = basename((string)$file['name']);
        $tempPath = $file['tmp_name'];
        $fileSize = (int)($file['size'] ?? 0);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if ($fileSize <= 0 || $fileSize > 10 * 1024 * 1024) {
            $files = Investigation::getFiles($id);
            $this->view('import/index', [
                'pageTitle' => "Import & Normalize Logs",
                'investigation' => $investigation,
                'files' => $files,
                'summary' => null,
                'error' => 'File size must be between 1 byte and 10 MB.'
            ]);
            return;
        }

        $allowedExts = ['csv', 'json', 'jsonl', 'ndjson', 'log', 'txt', 'syslog', 'xml'];
        if (!in_array($ext, $allowedExts, true)) {
            $files = Investigation::getFiles($id);
            $this->view('import/index', [
                'pageTitle' => "Import & Normalize Logs",
                'investigation' => $investigation,
                'files' => $files,
                'summary' => null,
                'error' => 'Unsupported format. Supported formats: .csv, .json, .jsonl, .ndjson, .log, .txt, .syslog, .xml.'
            ]);
            return;
        }

        if ($ext === 'json') {
            $rawContent = @file_get_contents($tempPath);
            if ($rawContent === false || (json_decode($rawContent, true) === null && !str_contains($rawContent, '{'))) {
                $files = Investigation::getFiles($id);
                $this->view('import/index', [
                    'pageTitle' => "Import & Normalize Logs",
                    'investigation' => $investigation,
                    'files' => $files,
                    'summary' => null,
                    'error' => 'Uploaded JSON file is malformed or unreadable.'
                ]);
                return;
            }
        }

        // Process, calculate SHA-256 fingerprint, normalize records
        try {
            $importResult = LogNormalizer::process($id, $tempPath, $filename);

            // Run Rule checks and ML detection
            RuleEngine::analyze($id);
            MLServiceClient::scoreInvestigation($id);

            $this->redirect("/investigations/{$id}/timeline?imported=1&sha256=" . $importResult['sha256_hash']);
        } catch (\Throwable $e) {
            $files = Investigation::getFiles($id);
            $this->view('import/index', [
                'pageTitle' => "Import & Normalize Logs",
                'investigation' => $investigation,
                'files' => $files,
                'summary' => null,
                'error' => $e->getMessage(),
                'welcome' => false
            ]);
        }
    }
}
