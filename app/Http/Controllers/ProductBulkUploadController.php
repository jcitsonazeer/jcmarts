<?php

namespace App\Http\Controllers;

use App\Services\ProductBulkUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductBulkUploadController extends Controller
{
    public function __construct(protected ProductBulkUploadService $bulkUploadService)
    {
    }

    public function index()
    {
        $this->cleanupOldBatches();
        return view('admin.products.bulk_upload');
    }

    public function template()
    {
        $csv = $this->bulkUploadService->templateCsv();
        $filename = 'product_bulk_upload_template.csv';
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function preview(Request $request)
    {
        $request->validate([
            'upload_file' => 'required|file|mimes:csv,txt,xlsx|max:5120',
            'images_zip' => 'nullable|file|mimes:zip|max:51200',
        ], [
            'upload_file.mimes' => 'Please upload a CSV or XLSX file.',
            'upload_file.max' => 'The file must not be larger than 5 MB.',
            'images_zip.mimes' => 'Images must be uploaded as a ZIP file.',
            'images_zip.max' => 'The ZIP file must not be larger than 50 MB.',
        ]);

        $adminId = session('admin_id');
        if (!$adminId) {
            return redirect()->route('admin.login')->with('error', 'Please login to continue.');
        }

        $file = $request->file('upload_file');
        $extension = strtolower((string) $file->getClientOriginalExtension());
        if ($extension === 'txt') {
            $extension = 'csv';
        }

        try {
            $parsed = $this->bulkUploadService->parseFile($file->getRealPath(), $extension);
        } catch (\Throwable $e) {
            return back()->withErrors(['upload_file' => $e->getMessage()])->withInput();
        }

        $rows = $parsed['rows'] ?? [];
        if (count($rows) === 0) {
            return back()->withErrors(['upload_file' => 'No data rows found in the file.'])->withInput();
        }
        if (count($rows) > 500) {
            return back()->withErrors(['upload_file' => 'Maximum 500 data rows are allowed per upload. Please split the file.'])->withInput();
        }

        $token = (string) Str::uuid();
        $imageMap = [];
        $hasZip = false;

        $zipFile = $request->file('images_zip');
        if ($zipFile) {
            $hasZip = true;
            try {
                $zipResult = $this->bulkUploadService->extractZip($zipFile->getRealPath(), $token);
                $imageMap = $zipResult['map'] ?? [];
            } catch (\Throwable $e) {
                $this->deleteBatchDir($token);
                return back()->withErrors(['images_zip' => $e->getMessage()])->withInput();
            }
        }

        $result = $this->bulkUploadService->validateRows($rows, $token, $imageMap, $hasZip);
        $previewRows = $this->attachPreviewDataUris($result['rows'], $token);

        $batch = [
            'token' => $token,
            'admin_id' => (int) $adminId,
            'original_name' => $file->getClientOriginalName(),
            'zip_name' => $zipFile ? $zipFile->getClientOriginalName() : null,
            'has_zip' => $hasZip,
            'image_map' => $imageMap,
            'created_at' => now()->toDateTimeString(),
            'header' => $parsed['header'] ?? [],
            'raw_rows' => $rows,
            'rows' => $result['rows'],
            'summary' => $result['summary'],
        ];

        $this->storeBatch($token, $batch);

        return view('admin.products.bulk_upload_preview', [
            'token' => $token,
            'originalName' => $file->getClientOriginalName(),
            'zipName' => $zipFile ? $zipFile->getClientOriginalName() : null,
            'rows' => $previewRows,
            'summary' => $result['summary'],
        ]);
    }

    private function attachPreviewDataUris(array $rows, string $token): array
    {
        $dir = $this->bulkUploadService->batchImagesDir($token);
        foreach ($rows as &$row) {
            $row['image_data'] = [];
            $preview = is_array($row['image_preview'] ?? null) ? $row['image_preview'] : [];
            foreach (ProductBulkUploadService::IMAGE_FIELDS as $field) {
                $name = $preview[$field] ?? null;
                if (!$name) {
                    $row['image_data'][$field] = null;
                    continue;
                }
                $path = $dir . DIRECTORY_SEPARATOR . basename((string) $name);
                $realDir = realpath($dir);
                $realPath = is_file($path) ? realpath($path) : false;
                if ($realDir === false || $realPath === false) {
                    $row['image_data'][$field] = null;
                    continue;
                }
                $realDirNorm = rtrim(str_replace('\\', '/', strtolower($realDir)), '/') . '/';
                $realPathNorm = str_replace('\\', '/', strtolower($realPath));
                if (strpos($realPathNorm, $realDirNorm) !== 0) {
                    $row['image_data'][$field] = null;
                    continue;
                }
                $data = @file_get_contents($realPath);
                if ($data === false || $data === '') {
                    $row['image_data'][$field] = null;
                    continue;
                }
                $mime = @mime_content_type($realPath) ?: 'image/png';
                $row['image_data'][$field] = 'data:' . $mime . ';base64,' . base64_encode($data);
            }
        }
        unset($row);
        return $rows;
    }

    public function imagePreview(Request $request)
    {
        $adminId = session('admin_id');
        if (!$adminId) {
            abort(403);
        }

        $token = (string) $request->query('token', '');
        $filename = (string) $request->query('name', '');

        if (!preg_match('/^[a-zA-Z0-9\-]+$/', $token)) {
            abort(404);
        }

        $batch = $this->readBatch($token);
        if (!$batch || (int) ($batch['admin_id'] ?? 0) !== (int) $adminId) {
            abort(404);
        }

        $filename = basename(trim($filename));
        if ($filename === '') {
            abort(404);
        }

        $dir = $this->bulkUploadService->batchImagesDir($token);
        $path = $dir . DIRECTORY_SEPARATOR . $filename;
        $realDir = realpath($dir);
        $realPath = realpath($path);
        if ($realDir === false || $realPath === false || !is_file($realPath)) {
            abort(404);
        }

        $realDirNorm = rtrim(str_replace('\\', '/', strtolower($realDir)), '/') . '/';
        $realPathNorm = str_replace('\\', '/', strtolower($realPath));
        if (strpos($realPathNorm, $realDirNorm) !== 0) {
            abort(404);
        }

        $mime = @mime_content_type($realPath) ?: 'application/octet-stream';

        return response()->file($realPath, [
            'Content-Type' => $mime,
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function commit(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        $adminId = session('admin_id');
        if (!$adminId) {
            return redirect()->route('admin.login')->with('error', 'Please login to continue.');
        }

        $token = (string) $request->input('token');
        $batch = $this->readBatch($token);

        if (!$batch) {
            return redirect()->route('admin.products.bulk-upload.index')
                ->with('error', 'Preview batch not found or expired. Please upload the file again.');
        }

        if ((int) ($batch['admin_id'] ?? 0) !== (int) $adminId) {
            return redirect()->route('admin.products.bulk-upload.index')
                ->with('error', 'This preview batch does not belong to your session. Please upload again.');
        }

        $rows = $batch['rows'] ?? [];
        $summary = $batch['summary'] ?? [];
        $rawRows = $batch['raw_rows'] ?? [];
        $imageMap = $batch['image_map'] ?? [];
        $hasZip = (bool) ($batch['has_zip'] ?? false);
        if (($summary['error_rows'] ?? 1) > 0) {
            return view('admin.products.bulk_upload_preview', [
                'token' => $token,
                'originalName' => $batch['original_name'] ?? '',
                'zipName' => $batch['zip_name'] ?? null,
                'rows' => $this->attachPreviewDataUris($rows, $token),
                'summary' => $summary,
                'commitError' => 'Cannot proceed: please fix the errors shown below and re-upload the file.',
            ]);
        }

        try {
            $result = $this->bulkUploadService->commit($rawRows !== [] ? $rawRows : $rows, (int) $adminId, $token, $imageMap, $hasZip);
        } catch (\Throwable $e) {
            $fresh = $this->bulkUploadService->validateRows($rawRows !== [] ? $rawRows : $rows, $token, $imageMap, $hasZip);
            $batch['rows'] = $fresh['rows'];
            $batch['summary'] = $fresh['summary'];
            $this->storeBatch($token, $batch);
            $freshRows = $fresh['rows'] ?? $rows;
            return view('admin.products.bulk_upload_preview', [
                'token' => $token,
                'originalName' => $batch['original_name'] ?? '',
                'zipName' => $batch['zip_name'] ?? null,
                'rows' => $this->attachPreviewDataUris($freshRows, $token),
                'summary' => $fresh['summary'] ?? $summary,
                'commitError' => $e->getMessage(),
            ]);
        }

        $this->deleteBatchDir($token);
        $this->deleteBatch($token);

        return redirect()->route('admin.products.index')
            ->with('success', 'Bulk upload completed. Products created: ' . $result['products_created']
                . ', Rates created: ' . $result['rates_created']
                . ', Stock rows added: ' . $result['stock_rows_created'] . '.');
    }

    private function storeBatch(string $token, array $batch): void
    {
        $dir = storage_path('app/bulk_uploads');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($dir . DIRECTORY_SEPARATOR . $token . '.json', json_encode($batch));
    }

    private function readBatch(string $token): ?array
    {
        if (!preg_match('/^[a-zA-Z0-9\-]+$/', $token)) {
            return null;
        }
        $path = storage_path('app/bulk_uploads/' . $token . '.json');
        if (!is_file($path)) {
            return null;
        }
        $json = file_get_contents($path);
        $data = json_decode((string) $json, true);
        return is_array($data) ? $data : null;
    }

    private function deleteBatch(string $token): void
    {
        if (!preg_match('/^[a-zA-Z0-9\-]+$/', $token)) {
            return;
        }
        $path = storage_path('app/bulk_uploads/' . $token . '.json');
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function deleteBatchDir(string $token): void
    {
        if (!preg_match('/^[a-zA-Z0-9\-]+$/', $token)) {
            return;
        }
        $dir = storage_path('app/bulk_uploads/' . $token . '_images');
        $this->rrmdir($dir);
    }

    private function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if ($items === false) return;
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->rrmdir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    private function cleanupOldBatches(): void
    {
        $dir = storage_path('app/bulk_uploads');
        if (!is_dir($dir)) {
            return;
        }
        $files = glob($dir . DIRECTORY_SEPARATOR . '*.json') ?: [];
        $cutoff = time() - 7200; // 2 hours
        foreach ($files as $file) {
            $token = basename($file, '.json');
            if (@filemtime($file) < $cutoff) {
                @unlink($file);
                $this->deleteBatchDir($token);
            }
        }
        $dirs = glob($dir . DIRECTORY_SEPARATOR . '*_images') ?: [];
        foreach ($dirs as $imgDir) {
            if (@filemtime($imgDir) < $cutoff) {
                $this->rrmdir($imgDir);
            }
        }
    }
}
