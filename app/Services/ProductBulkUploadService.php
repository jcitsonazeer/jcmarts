<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\RateMaster;
use App\Models\SubCategory;
use App\Models\UomMaster;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ZipArchive;

class ProductBulkUploadService
{
    public const TEMPLATE_HEADERS = [
        'product_name',
        'category_name',
        'sub_category_name',
        'brand_name',
        'description',
        'warranty_info',
        'is_active',
        'primary_uom',
        'secondary_uom',
        'cost_price',
        'selling_price',
        'offer_percentage',
        'offer_price',
        'soldout_status',
        'stock_dependent',
        'is_active_rate',
        'stock_in_count',
        'stock_revalue_count',
        'product_image',
        'single_image_1',
        'single_image_2',
        'single_image_3',
        'single_image_4',
        'meta_title',
        'meta_description',
        'meta_keywords',
    ];

    public const IMAGE_FIELDS = [
        'product_image',
        'single_image_1',
        'single_image_2',
        'single_image_3',
        'single_image_4',
    ];

    private const MAX_ZIP_FILES = 500;
    private const MAX_ZIP_TOTAL_BYTES = 52428800; // 50MB
    private const MAX_IMAGE_BYTES = 614400; // 600KB

    public function __construct(
        protected ProductService $productService,
        protected RateMasterService $rateMasterService,
        protected StockInfoService $stockInfoService,
        protected ProductImageService $productImageService
    ) {
    }

    public function templateCsv(): string
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, self::TEMPLATE_HEADERS);
        fputcsv($out, [
            'Sample Product', 'Grocery', 'Rice', 'Brand A', 'Description', '1 Year', '1',
            'KG', '1 KG', '100.00', '120.00', '10', '', 'NO', 'YES', '1', '50', '',
            'sample_main.jpg', 'sample_1.jpg', 'sample_2.jpg', '', '',
            'Sample Meta Title', 'Sample meta description', 'sample, keywords'
        ]);
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        return (string) $csv;
    }

    public function parseFile(string $path, string $extension): array
    {
        $extension = strtolower($extension);
        if ($extension === 'csv') {
            return $this->parseCsv($path);
        }
        if ($extension === 'xlsx') {
            return $this->parseXlsx($path);
        }
        throw new \RuntimeException('Unsupported file type. Please upload a CSV or XLSX file.');
    }

    public function extractZip(string $zipPath, string $token): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('ZIP support requires PHP Zip extension on the server.');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('Unable to open the ZIP file.');
        }

        $extractDir = $this->batchImagesDir($token);
        if (!is_dir($extractDir)) {
            mkdir($extractDir, 0775, true);
        }

        $map = [];
        $totalBytes = 0;
        $extractedCount = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if (!$stat) {
                continue;
            }
            $name = (string) ($stat['name'] ?? '');
            if ($name === '' || str_ends_with($name, '/') || str_ends_with($name, '\\')) {
                continue;
            }

            $normalized = str_replace('\\', '/', $name);
            $baseName = basename($normalized);
            if ($baseName === '' || $baseName === '.' || $baseName === '..') {
                continue;
            }
            if (!$this->isSafeZipEntry($normalized)) {
                $zip->close();
                throw new \RuntimeException('ZIP contains an unsafe file path: ' . $name);
            }

            $ext = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                continue;
            }

            $size = (int) ($stat['size'] ?? 0);
            if ($size > self::MAX_IMAGE_BYTES) {
                $zip->close();
                throw new \RuntimeException('Image "' . $baseName . '" exceeds 600 KB limit.');
            }
            $totalBytes += $size;
            if ($totalBytes > self::MAX_ZIP_TOTAL_BYTES) {
                $zip->close();
                throw new \RuntimeException('ZIP total extracted size exceeds 50 MB limit.');
            }

            $extractedCount++;
            if ($extractedCount > self::MAX_ZIP_FILES) {
                $zip->close();
                throw new \RuntimeException('ZIP contains too many files (max ' . self::MAX_ZIP_FILES . ').');
            }

            $stream = $zip->getStream($name);
            if ($stream === false) {
                $zip->close();
                throw new \RuntimeException('Unable to read image from ZIP: ' . $baseName);
            }
            $contents = stream_get_contents($stream);
            fclose($stream);
            if ($contents === false) {
                $zip->close();
                throw new \RuntimeException('Unable to read image from ZIP: ' . $baseName);
            }
            if (strlen($contents) > self::MAX_IMAGE_BYTES) {
                $zip->close();
                throw new \RuntimeException('Image "' . $baseName . '" exceeds 600 KB limit.');
            }

            $safeName = $this->safeStoredName($baseName, $extractedCount);
            $target = $extractDir . DIRECTORY_SEPARATOR . $safeName;
            file_put_contents($target, $contents);

            $key = $this->normFileName($baseName);
            if (!isset($map[$key])) {
                $map[$key] = $safeName;
            }
            $relKey = $this->normFileName($normalized);
            if (!isset($map[$relKey])) {
                $map[$relKey] = $safeName;
            }
        }

        $zip->close();

        return [
            'dir' => $extractDir,
            'map' => $map,
            'count' => $extractedCount,
        ];
    }

    public function batchImagesDir(string $token): string
    {
        return storage_path('app/bulk_uploads/' . $token . '_images');
    }

    public function resolveImagePath(string $token, string $imageName, array $imageMap): ?string
    {
        $imageName = trim(str_replace('\\', '/', $imageName));
        if ($imageName === '' || $token === '') {
            return null;
        }
        $base = basename($imageName);
        $key = $this->normFileName($base);
        $safeName = $imageMap[$key] ?? null;
        if ($safeName === null) {
            $relKey = $this->normFileName($imageName);
            $safeName = $imageMap[$relKey] ?? null;
        }
        if ($safeName === null) {
            foreach ($imageMap as $k => $v) {
                if ($this->normFileName(basename((string) $k)) === $key) {
                    $safeName = $v;
                    break;
                }
            }
        }

        $dir = $this->batchImagesDir($token);
        if (!is_dir($dir)) {
            return null;
        }

        $candidates = [];
        if ($safeName !== null) {
            $candidates[] = basename((string) $safeName);
        }

        // Fallback: scan extracted files by original basename similarity (case-insensitive)
        $files = @scandir($dir) ?: [];
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            $candidates[] = $file;
        }

        $realDir = realpath($dir);
        if ($realDir === false) {
            return null;
        }
        $realDirNorm = rtrim(str_replace('\\', '/', strtolower($realDir)), '/') . '/';

        foreach ($candidates as $candidate) {
            $candidate = basename((string) $candidate);
            $path = $dir . DIRECTORY_SEPARATOR . $candidate;
            if (!is_file($path)) continue;
            $realPath = realpath($path);
            if ($realPath === false) continue;
            $realPathNorm = str_replace('\\', '/', strtolower($realPath));
            if (strpos($realPathNorm, $realDirNorm) !== 0) continue;

            // if we have a mapped safeName, prefer exact match
            if ($safeName !== null && $candidate === basename((string) $safeName)) {
                return $realPath;
            }
        }

        // basename-based fallback (handles map mismatch after batch reload)
        $baseLower = Str::lower($base);
        $baseNoExt = Str::lower(pathinfo($base, PATHINFO_FILENAME));
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            $fileLower = Str::lower($file);
            $fileBaseNoExt = Str::lower(pathinfo($file, PATHINFO_FILENAME));
            $match = ($fileLower === $baseLower)
                || ($fileBaseNoExt === $baseNoExt)
                || (str_starts_with($fileBaseNoExt, $baseNoExt . '_'));
            if (!$match) continue;
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            if (!is_file($path)) continue;
            $realPath = realpath($path);
            if ($realPath === false) continue;
            $realPathNorm = str_replace('\\', '/', strtolower($realPath));
            if (strpos($realPathNorm, $realDirNorm) !== 0) continue;
            return $realPath;
        }

        // final fallback to mapped safeName if it exists
        if ($safeName !== null) {
            $path = $dir . DIRECTORY_SEPARATOR . basename((string) $safeName);
            if (is_file($path)) {
                $realPath = realpath($path);
                if ($realPath !== false) return $realPath;
            }
        }

        return null;
    }
    public function validateRows(array $rows, string $token = '', array $imageMap = [], bool $hasZip = false): array
    {
        $categories = Category::query()->get(['id', 'category_name']);
        $subCategories = SubCategory::query()->get(['id', 'category_id', 'sub_category_name']);
        $brands = Brand::query()->get(['id', 'brand_name', 'is_active']);
        $uoms = UomMaster::query()->get(['id', 'primary_uom', 'secondary_uom']);
        $existingProducts = Product::query()->get(['id', 'product_name']);
        $existingRates = RateMaster::query()->get(['id', 'product_id', 'uom_id']);

        $brandMap = $this->buildNameMap($brands, 'brand_name', 'id', function ($b) {
            return (int) $b->is_active === 1;
        });

        $subMap = [];
        foreach ($subCategories as $sc) {
            $catName = $this->norm((string) optional($categories->firstWhere('id', $sc->category_id))->category_name);
            $key = $catName . '|' . $this->norm((string) $sc->sub_category_name);
            $subMap[$key][] = $sc;
            $subOnly = $this->norm((string) $sc->sub_category_name);
            $subMap['__only__|' . $subOnly][] = $sc;
        }

        $uomMap = [];
        foreach ($uoms as $u) {
            $k = $this->norm((string) $u->primary_uom) . '|' . $this->norm((string) $u->secondary_uom);
            $uomMap[$k][] = $u;
        }

        $productByNorm = [];
        foreach ($existingProducts as $p) {
            $n = $this->norm($this->normalizeProductName((string) $p->product_name));
            $productByNorm[$n] = $p;
        }

        $existingRateKeys = [];
        foreach ($existingRates as $r) {
            $existingRateKeys[(int) $r->product_id . '|' . (int) $r->uom_id] = true;
        }

        $seenProductNames = [];
        $seenRateKeys = [];
        $productGroups = [];
        $validated = [];
        $errorCount = 0;
        $warningCount = 0;

        foreach ($rows as $index => $row) {
            $rowNum = $row['_row_number'] ?? ($index + 2);
            $errors = [];
            $warnings = [];

            $productNameRaw = trim((string) ($row['product_name'] ?? ''));
            $productName = $this->normalizeProductName($productNameRaw);
            $productNorm = $this->norm($productName);
            $categoryName = trim((string) ($row['category_name'] ?? ''));
            $subCategoryName = trim((string) ($row['sub_category_name'] ?? ''));
            $brandName = trim((string) ($row['brand_name'] ?? ''));
            $primaryUom = trim((string) ($row['primary_uom'] ?? ''));
            $secondaryUom = trim((string) ($row['secondary_uom'] ?? ''));
            $costPrice = $this->blankToNull($row['cost_price'] ?? null);
            $sellingPrice = $this->blankToNull($row['selling_price'] ?? null);
            $offerPercentage = $this->blankToNull($row['offer_percentage'] ?? null);
            $offerPrice = $this->blankToNull($row['offer_price'] ?? null);
            $soldoutStatus = strtoupper(trim((string) ($row['soldout_status'] ?? 'NO')));
            $stockDependent = strtoupper(trim((string) ($row['stock_dependent'] ?? 'NO')));
            $isActive = $this->parseBool($row['is_active'] ?? '1', 'is_active', $errors);
            $isActiveRate = $this->parseBool($row['is_active_rate'] ?? '1', 'is_active_rate', $errors);
            $stockInCount = $this->blankToNull($row['stock_in_count'] ?? null);
            $stockRevalueCount = $this->blankToNull($row['stock_revalue_count'] ?? null);
            $description = trim((string) ($row['description'] ?? ''));
            $warrantyInfo = trim((string) ($row['warranty_info'] ?? ''));
            $metaTitle = trim((string) ($row['meta_title'] ?? ''));
            $metaDescription = trim((string) ($row['meta_description'] ?? ''));
            $metaKeywords = trim((string) ($row['meta_keywords'] ?? ''));

            if ($productName === '') $errors[] = 'product_name is required.';
            if ($subCategoryName === '') $errors[] = 'sub_category_name is required.';
            if ($primaryUom === '' || $secondaryUom === '') $errors[] = 'primary_uom and secondary_uom are required.';
            if ($costPrice === null || !is_numeric($costPrice) || (float) $costPrice < 0) $errors[] = 'cost_price is required and must be a number >= 0.';
            if ($sellingPrice === null || !is_numeric($sellingPrice) || (float) $sellingPrice < 0) $errors[] = 'selling_price is required and must be a number >= 0.';
            if (is_numeric($costPrice) && is_numeric($sellingPrice) && (float) $sellingPrice < (float) $costPrice) $errors[] = 'selling_price must be greater than or equal to cost_price.';
            if ($offerPercentage !== null && (!is_numeric($offerPercentage) || (float) $offerPercentage < 0 || (float) $offerPercentage > 100)) $errors[] = 'offer_percentage must be between 0 and 100.';
            if ($offerPrice !== null && (!is_numeric($offerPrice) || (float) $offerPrice < 0)) $errors[] = 'offer_price must be a number >= 0.';
            if (!in_array($soldoutStatus, ['YES', 'NO'], true)) $errors[] = 'soldout_status must be YES or NO.';
            if (!in_array($stockDependent, ['YES', 'NO'], true)) $errors[] = 'stock_dependent must be YES or NO.';
            if ($stockInCount !== null) {
                if (!ctype_digit((string) $stockInCount) || (int) $stockInCount < 1) $errors[] = 'stock_in_count must be a positive integer.';
                if ($stockDependent !== 'YES') $errors[] = 'stock_in_count is allowed only when stock_dependent is YES.';
            }
            if ($stockRevalueCount !== null && (!preg_match('/^-?\d+$/', (string) $stockRevalueCount))) $errors[] = 'stock_revalue_count must be an integer.';
            if (strlen($productName) > 150) $errors[] = 'product_name must be <= 150 characters.';
            if (strlen($description) > 1000) $errors[] = 'description must be <= 1000 characters.';
            if (strlen($warrantyInfo) > 500) $errors[] = 'warranty_info must be <= 500 characters.';
            if (strlen($metaTitle) > 255) $errors[] = 'meta_title must be <= 255 characters.';

            $subCategoryId = null;
            $resolvedCategoryName = $categoryName;
            if ($subCategoryName !== '') {
                $normSub = $this->norm($subCategoryName);
                $normCat = $this->norm($categoryName);
                $candidates = [];
                if ($normCat !== '') {
                    $key = $normCat . '|' . $normSub;
                    $candidates = $subMap[$key] ?? [];
                    if (empty($candidates)) $errors[] = 'Subcategory "' . $subCategoryName . '" not found under category "' . $categoryName . '".';
                } else {
                    $candidates = $subMap['__only__|' . $normSub] ?? [];
                    if (empty($candidates)) $errors[] = 'sub_category_name not found. Provide category_name to disambiguate if needed.';
                    elseif (count($candidates) > 1) {
                        $cats = collect($candidates)->map(fn ($s) => optional($categories->firstWhere('id', $s->category_id))->category_name)->filter()->unique()->values()->implode(', ');
                        $errors[] = 'Subcategory "' . $subCategoryName . '" is ambiguous (exists in: ' . $cats . '). Provide category_name.';
                        $candidates = [];
                    }
                }
                if (count($candidates) === 1) {
                    $sc = $candidates[0];
                    $subCategoryId = (int) $sc->id;
                    $resolvedCategoryName = (string) optional($categories->firstWhere('id', $sc->category_id))->category_name;
                } elseif (count($candidates) > 1) {
                    $errors[] = 'Subcategory "' . $subCategoryName . '" is ambiguous under category "' . $categoryName . '".';
                }
            }

            $brandId = null;
            if ($brandName !== '') {
                $bn = $this->norm($brandName);
                if (!array_key_exists($bn, $brandMap)) $errors[] = 'Brand "' . $brandName . '" not found (or inactive).';
                else $brandId = $brandMap[$bn]['id'];
            }

            $uomId = null;
            $uomLabel = '';
            if ($primaryUom !== '' && $secondaryUom !== '') {
                $uk = $this->norm($primaryUom) . '|' . $this->norm($secondaryUom);
                $uomCandidates = $uomMap[$uk] ?? [];
                if (empty($uomCandidates)) $errors[] = 'UOM "' . $primaryUom . ' / ' . $secondaryUom . '" not found.';
                elseif (count($uomCandidates) > 1) $errors[] = 'UOM "' . $primaryUom . ' / ' . $secondaryUom . '" is ambiguous.';
                else { $uomId = (int) $uomCandidates[0]->id; $uomLabel = $uomCandidates[0]->primary_uom . ' / ' . $uomCandidates[0]->secondary_uom; }
            }

            $productAction = 'create';
            $existingProductId = null;
            if ($productNorm !== '') {
                if (isset($seenProductNames[$productNorm])) {
                    $first = $seenProductNames[$productNorm];
                    $productAction = 'append_rate';
                    $prev = $validated[$productGroups[$productNorm]] ?? null;
                    if ($prev) {
                        if ($prev['sub_category_id'] !== $subCategoryId && $subCategoryId !== null) $errors[] = 'Product "' . $productName . '" conflicts with row ' . $first . ' (different subcategory).';
                        if (($prev['brand_id'] ?? null) !== $brandId) $errors[] = 'Product "' . $productName . '" conflicts with row ' . $first . ' (different brand).';
                        if (trim((string) ($prev['description'] ?? '')) !== $description) $errors[] = 'Product "' . $productName . '" conflicts with row ' . $first . ' (different description).';
                        if (trim((string) ($prev['warranty_info'] ?? '')) !== $warrantyInfo) $errors[] = 'Product "' . $productName . '" conflicts with row ' . $first . ' (different warranty_info).';
                        if (trim((string) ($prev['meta_title'] ?? '')) !== $metaTitle) $errors[] = 'Product "' . $productName . '" conflicts with row ' . $first . ' (different meta_title).';
                        if (trim((string) ($prev['meta_description'] ?? '')) !== $metaDescription) $errors[] = 'Product "' . $productName . '" conflicts with row ' . $first . ' (different meta_description).';
                        if (trim((string) ($prev['meta_keywords'] ?? '')) !== $metaKeywords) $errors[] = 'Product "' . $productName . '" conflicts with row ' . $first . ' (different meta_keywords).';
                        foreach (self::IMAGE_FIELDS as $imgField) {
                            $prevImg = trim((string) ($prev[$imgField] ?? ''));
                            $curImg = trim((string) ($row[$imgField] ?? $row[$imgField . '_path'] ?? ''));
                            if ($prevImg !== $curImg && ($prevImg !== '' || $curImg !== '')) $errors[] = 'Product "' . $productName . '" has conflicting image value for ' . $imgField . ' (row ' . $first . ').';
                        }
                    }
                } else {
                    if (isset($productByNorm[$productNorm])) {
                        $errors[] = 'Product "' . $productName . '" already exists (ID: ' . $productByNorm[$productNorm]->id . '). Existing products cannot be modified by bulk upload.';
                        $existingProductId = (int) $productByNorm[$productNorm]->id;
                        $productAction = 'conflict';
                    } else {
                        $seenProductNames[$productNorm] = $rowNum;
                        $productGroups[$productNorm] = count($validated);
                        $productAction = 'create';
                    }
                }
            }

            if ($productNorm !== '' && $uomId !== null) {
                $rateKey = $productNorm . '|' . $uomId;
                if (isset($seenRateKeys[$rateKey])) $errors[] = 'Duplicate rate/UOM for product "' . $productName . '" in file (first seen at row ' . $seenRateKeys[$rateKey] . ').';
                else $seenRateKeys[$rateKey] = $rowNum;
                if ($existingProductId !== null && isset($existingRateKeys[$existingProductId . '|' . $uomId])) $errors[] = 'Rate already exists for this product and UOM in DB.';
            }

            $imageData = [];
            $imagePreview = [];
            foreach (self::IMAGE_FIELDS as $imgField) {
                $imgValue = trim((string) ($row[$imgField] ?? $row[$imgField . '_path'] ?? ''));
                $imageData[$imgField] = $imgValue;
                $imagePreview[$imgField] = null;
                if ($imgValue === '') continue;
                if (!$hasZip) { $errors[] = $imgField . ': image "' . $imgValue . '" was provided but no ZIP file was uploaded.'; continue; }
                $resolved = $this->resolveImagePath($token, $imgValue, $imageMap);
                if ($resolved === null) { $errors[] = $imgField . ': image "' . $imgValue . '" not found in uploaded ZIP.'; continue; }
                $size = @filesize($resolved);
                if ($size === false || $size <= 0) { $errors[] = $imgField . ': image "' . $imgValue . '" is empty or unreadable.'; continue; }
                if ($size > self::MAX_IMAGE_BYTES) { $errors[] = $imgField . ': image "' . $imgValue . '" exceeds 600 KB.'; continue; }
                $ext = strtolower(pathinfo($resolved, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) { $errors[] = $imgField . ': image "' . $imgValue . '" must be jpg/jpeg/png.'; continue; }
                $info = @getimagesize($resolved);
                if ($info === false) { $errors[] = $imgField . ': image "' . $imgValue . '" is not a valid image.'; continue; }
                $mime = (string) ($info['mime'] ?? '');
                if (!in_array($mime, ['image/jpeg', 'image/png'], true)) { $errors[] = $imgField . ': image "' . $imgValue . '" must be a JPG or PNG image.'; continue; }
                $imagePreview[$imgField] = basename($resolved);
            }

            $status = empty($errors) ? 'valid' : 'error';
            if ($status === 'error') $errorCount++;
            if (!empty($warnings)) $warningCount++;

            $validated[] = [
                'row_number' => $rowNum,
                'status' => $status,
                'errors' => $errors,
                'warnings' => $warnings,
                'product_action' => $productAction,
                'product_name' => $productName,
                'product_name_norm' => $productNorm,
                'category_name' => $resolvedCategoryName,
                'sub_category_name' => $subCategoryName,
                'sub_category_id' => $subCategoryId,
                'brand_name' => $brandName,
                'brand_id' => $brandId,
                'description' => $description,
                'warranty_info' => $warrantyInfo,
                'meta_title' => $metaTitle,
                'meta_description' => $metaDescription,
                'meta_keywords' => $metaKeywords,
                'is_active' => $isActive ? 1 : 0,
                'primary_uom' => $primaryUom,
                'secondary_uom' => $secondaryUom,
                'uom_id' => $uomId,
                'uom_label' => $uomLabel,
                'cost_price' => is_numeric($costPrice) ? (string) $costPrice : $costPrice,
                'selling_price' => is_numeric($sellingPrice) ? (string) $sellingPrice : $sellingPrice,
                'offer_percentage' => $offerPercentage !== null && $offerPercentage !== '' ? (string) $offerPercentage : null,
                'offer_price' => $offerPrice !== null && $offerPrice !== '' ? (string) $offerPrice : null,
                'soldout_status' => $soldoutStatus,
                'stock_dependent' => $stockDependent,
                'is_active_rate' => $isActiveRate ? 1 : 0,
                'stock_in_count' => $stockInCount !== null && $stockInCount !== '' ? (int) $stockInCount : null,
                'stock_revalue_count' => $stockRevalueCount !== null && $stockRevalueCount !== '' ? (int) $stockRevalueCount : null,
                'product_image' => $imageData['product_image'],
                'single_image_1' => $imageData['single_image_1'],
                'single_image_2' => $imageData['single_image_2'],
                'single_image_3' => $imageData['single_image_3'],
                'single_image_4' => $imageData['single_image_4'],
                'image_preview' => $imagePreview,
            ];
        }

        $productCount = collect($validated)->pluck('product_name_norm')->filter()->unique()->count();

        return [
            'rows' => $validated,
            'summary' => [
                'total_rows' => count($validated),
                'error_rows' => $errorCount,
                'warning_rows' => $warningCount,
                'valid_rows' => count($validated) - $errorCount,
                'product_count' => $productCount,
            ],
        ];
    }
    public function commit(array $validatedRows, int $adminId, string $token = '', array $imageMap = [], bool $hasZip = false): array
    {
        $result = $this->validateRows($validatedRows, $token, $imageMap, $hasZip);
        $rows = $result['rows'];
        if (($result['summary']['error_rows'] ?? 0) > 0) {
            throw new \RuntimeException('Cannot proceed: the data contains validation errors. Please fix them and re-upload.');
        }

        $createdProducts = 0;
        $createdRates = 0;
        $createdStocks = 0;

        DB::transaction(function () use ($rows, $adminId, $token, $imageMap, $hasZip, &$createdProducts, &$createdRates, &$createdStocks) {
            $productIdByNorm = [];

            foreach ($rows as $row) {
                $norm = $row['product_name_norm'];
                if ($norm === '' || isset($productIdByNorm[$norm])) continue;

                $exists = Product::query()->whereRaw('LOWER(product_name) = ?', [Str::lower($row['product_name'])])->exists();
                if ($exists) throw new \RuntimeException('Product already exists: ' . $row['product_name'] . '. No data was imported.');

                $mainImageFile = $this->makeUploadedFile($token, $row['product_image'] ?? '', $imageMap, $hasZip);
                $product = $this->productService->create([
                    'sub_category_id' => $row['sub_category_id'],
                    'brand_id' => $row['brand_id'],
                    'product_name' => $row['product_name'],
                    'product_image' => $mainImageFile,
                    'description' => $row['description'] !== '' ? $row['description'] : null,
                    'warranty_info' => $row['warranty_info'] !== '' ? $row['warranty_info'] : null,
                    'meta_title' => ($row['meta_title'] ?? '') !== '' ? $row['meta_title'] : null,
                    'meta_description' => ($row['meta_description'] ?? '') !== '' ? $row['meta_description'] : null,
                    'meta_keywords' => ($row['meta_keywords'] ?? '') !== '' ? $row['meta_keywords'] : null,
                    'is_active' => $row['is_active'],
                ], $adminId);

                $productIdByNorm[$norm] = (int) $product->id;
                $createdProducts++;

                $singleData = [];
                foreach (['single_image_1', 'single_image_2', 'single_image_3', 'single_image_4'] as $field) {
                    $file = $this->makeUploadedFile($token, $row[$field] ?? '', $imageMap, $hasZip);
                    if ($file !== null) $singleData[$field] = $file;
                }
                if (!empty($singleData)) {
                    $this->productImageService->storeForProduct(['product_id' => $product->id] + $singleData, (int) $adminId);
                }
            }

            foreach ($rows as $row) {
                $norm = $row['product_name_norm'];
                $productId = $productIdByNorm[$norm] ?? null;
                if (!$productId) throw new \RuntimeException('Internal error: product not resolved for row ' . $row['row_number'] . '.');

                $rateExists = RateMaster::query()->where('product_id', $productId)->where('uom_id', $row['uom_id'])->exists();
                if ($rateExists) throw new \RuntimeException('Rate already exists for product "' . $row['product_name'] . '" and selected UOM. No data was imported.');

                $rateRow = [
                    'uom_id' => $row['uom_id'],
                    'cost_price' => $row['cost_price'],
                    'selling_price' => $row['selling_price'],
                    'offer_percentage' => $row['offer_percentage'],
                    'offer_price' => $row['offer_price'],
                    'soldout_status' => $row['soldout_status'],
                    'stock_dependent' => $row['stock_dependent'],
                    'is_active' => $row['is_active_rate'],
                    'stock_revalue_count' => $row['stock_revalue_count'],
                ];

                $created = $this->rateMasterService->createMultiple($productId, [$rateRow], $adminId);
                $rate = $created[0];
                $createdRates++;

                if (!empty($row['stock_in_count']) && $row['stock_dependent'] === 'YES') {
                    $this->stockInfoService->createStockIn((int) $rate->id, (int) $row['stock_in_count'], $adminId);
                    $createdStocks++;
                }
            }
        });

        return [
            'products_created' => $createdProducts,
            'rates_created' => $createdRates,
            'stock_rows_created' => $createdStocks,
        ];
    }

    private function makeUploadedFile(string $token, string $imageName, array $imageMap, bool $hasZip): ?UploadedFile
    {
        $imageName = trim((string) $imageName);
        if ($imageName === '' || !$hasZip || $token === '') return null;
        $path = $this->resolveImagePath($token, $imageName, $imageMap);
        if ($path === null) throw new \RuntimeException('Image file not found for "' . $imageName . '". Please re-upload.');
        $mime = @mime_content_type($path) ?: 'image/jpeg';
        return new UploadedFile($path, basename($path), $mime, null, true);
    }

    private function isSafeZipEntry(string $name): bool
    {
        if ($name === '' || str_contains($name, "\0")) return false;
        if (str_starts_with($name, '/') || str_starts_with($name, '\\')) return false;
        if (preg_match('/^[A-Za-z]:/', $name)) return false;
        $parts = preg_split('#[\\\/]+#', $name);
        foreach ($parts as $part) {
            if ($part === '..' || $part === '.') return false;
        }
        return true;
    }

    private function safeStoredName(string $baseName, int $i): string
    {
        $ext = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
        $ext = in_array($ext, ['jpg', 'jpeg', 'png'], true) ? $ext : 'jpg';
        $name = pathinfo($baseName, PATHINFO_FILENAME);
        $name = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $name);
        $name = trim((string) $name, '_');
        if ($name === '') $name = 'img';
        return $name . '_' . $i . '.' . $ext;
    }

    private function normFileName(string $value): string
    {
        $value = str_replace('\\', '/', trim($value));
        return Str::lower($value);
    }

    private function normalizeProductName($name): string
    {
        $name = trim((string) $name);
        $name = preg_replace('/\s+/', ' ', $name);
        return (string) $name;
    }

    private function norm(string $value): string
    {
        return Str::lower(trim(preg_replace('/\s+/', ' ', $value) ?? ''));
    }

    private function blankToNull($v)
    {
        if ($v === null) return null;
        if (is_string($v) && trim($v) === '') return null;
        return is_string($v) ? trim($v) : $v;
    }

    private function parseBool($v, string $field, array &$errors): bool
    {
        $s = Str::lower(trim((string) $v));
        if ($s === '' || in_array($s, ['1', 'true', 'yes', 'y', 'active'], true)) return true;
        if (in_array($s, ['0', 'false', 'no', 'n', 'inactive'], true)) return false;
        $errors[] = $field . ' must be 1/0 (or Yes/No).';
        return false;
    }

    private function buildNameMap($items, string $nameField, string $idField, ?callable $filter = null): array
    {
        $map = [];
        foreach ($items as $item) {
            if ($filter && !$filter($item)) continue;
            $n = $this->norm((string) $item->{$nameField});
            if ($n === '') continue;
            if (!isset($map[$n])) {
                $map[$n] = ['id' => (int) $item->{$idField}, 'name' => (string) $item->{$nameField}, 'count' => 0];
            }
            $map[$n]['count']++;
        }
        return $map;
    }

    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) throw new \RuntimeException('Unable to read the uploaded file.');
        $rows = [];
        $header = null;
        $lineNo = 0;
        while (($data = fgetcsv($handle)) !== false) {
            $lineNo++;
            if (count($data) === 1 && trim((string) $data[0]) === '') continue;
            if ($lineNo === 1 && isset($data[0])) $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]);
            if ($header === null) { $header = array_map(fn ($h) => $this->normalizeHeader($h), $data); continue; }
            $row = [];
            foreach ($header as $i => $key) { $row[$key] = isset($data[$i]) ? trim((string) $data[$i]) : ''; }
            $row['_row_number'] = $lineNo;
            $rows[] = $row;
        }
        fclose($handle);
        if ($header === null) throw new \RuntimeException('The uploaded file is empty.');
        return ['header' => $header, 'rows' => $rows];
    }

    private function parseXlsx(string $path): array
    {
        if (!class_exists(ZipArchive::class)) throw new \RuntimeException('XLSX support requires PHP Zip extension. Please upload a CSV file.');
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new \RuntimeException('Unable to open the XLSX file.');
        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $sx = @simplexml_load_string($ssXml);
            if ($sx && isset($sx->si)) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) { $sharedStrings[] = (string) $si->t; }
                    else { $text = ''; if (isset($si->r)) { foreach ($si->r as $run) { $text .= (string) $run->t; } } $sharedStrings[] = $text; }
                }
            }
        }
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (preg_match('#xl/worksheets/sheet.*\.xml#', (string) $name)) { $sheetXml = $zip->getFromName($name); break; }
            }
        }
        $zip->close();
        if ($sheetXml === false) throw new \RuntimeException('No worksheet found in the XLSX file.');
        $sx = @simplexml_load_string($sheetXml);
        if (!$sx) throw new \RuntimeException('Unable to read the XLSX worksheet.');
        $grid = [];
        $maxCol = 0;
        $rowsXml = $sx->sheetData->row ?? [];
        foreach ($rowsXml as $row) {
            $rowIndex = (int) $row['r'];
            $grid[$rowIndex] = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $colLetters = preg_replace('/\d+/', '', $ref);
                $colIndex = $this->columnIndex((string) $colLetters);
                $maxCol = max($maxCol, $colIndex);
                $type = (string) $c['t'];
                $value = '';
                if ($type === 's') { $idx = (int) ((string) $c->v); $value = $sharedStrings[$idx] ?? ''; }
                elseif ($type === 'inlineStr') { $value = (string) ($c->is->t ?? ''); }
                else { $value = isset($c->v) ? (string) $c->v : ''; }
                $grid[$rowIndex][$colIndex] = trim((string) $value);
            }
        }
        if (empty($grid)) throw new \RuntimeException('The uploaded file is empty.');
        ksort($grid);
        $header = null;
        $rows = [];
        foreach ($grid as $rowIndex => $cols) {
            $line = [];
            for ($i = 0; $i <= $maxCol; $i++) { $line[$i] = $cols[$i] ?? ''; }
            if (implode('', array_map('trim', $line)) === '') continue;
            if ($header === null) { $header = array_map(fn ($h) => $this->normalizeHeader($h), $line); continue; }
            $row = [];
            foreach ($header as $i => $key) { $row[$key] = $line[$i] ?? ''; }
            $row['_row_number'] = $rowIndex;
            $rows[] = $row;
        }
        if ($header === null) throw new \RuntimeException('The uploaded file is empty.');
        return ['header' => $header, 'rows' => $rows];
    }

    private function columnIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $num = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) { $num = $num * 26 + (ord($letters[$i]) - 64); }
        return max(0, $num - 1);
    }

    private function normalizeHeader($h): string
    {
        $h = preg_replace('/^\xEF\xBB\xBF/', '', (string) $h);
        $h = strtolower(trim((string) $h));
        $h = preg_replace('/[^a-z0-9]+/', '_', $h);
        $h = trim((string) $h, '_');
        $aliases = [
            'main_image' => 'product_image',
            'main_image_name' => 'product_image',
            'product_image_name' => 'product_image',
            'single_image_1_name' => 'single_image_1',
            'single_image_2_name' => 'single_image_2',
            'single_image_3_name' => 'single_image_3',
            'single_image_4_name' => 'single_image_4',
            'image_1' => 'single_image_1',
            'image_2' => 'single_image_2',
            'image_3' => 'single_image_3',
            'image_4' => 'single_image_4',
        ];
        return $aliases[$h] ?? $h;
    }
}
