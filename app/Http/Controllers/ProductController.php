<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductImageService;
use App\Services\ProductService;
use App\Services\RateMasterService;
use App\Services\StockInfoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class ProductController extends Controller
{
    use BulkDeletes;
    protected $productService;

    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));
        $products = $this->productService->getAll($search);

        return view('admin.products.index', compact('products', 'search'));
    }

    public function create(RateMasterService $rateMasterService)
    {
        $categories = Category::orderBy('category_name')->get(['id', 'category_name']);
        $subCategories = $this->productService->getSubCategoriesForDropdown();
        $brands = $this->productService->getBrandsForDropdown();
        $units = $rateMasterService->getUomsForDropdown();

        return view('admin.products.create', compact('categories', 'subCategories', 'brands', 'units'));
    }

    public function store(
        Request $request,
        ProductImageService $imageService,
        RateMasterService $rateMasterService,
        StockInfoService $stockInfoService
    )
    {
        $request->merge([
            'brand_name' => trim((string) $request->input('brand_name')),
            'product_name' => $this->normalizeProductName($request->input('product_name')),
        ]);

        $validatedData = $request->validate([
            'category_id' => 'required|integer|exists:category,id',
            'sub_category_id' => [
                'required', 'integer',
                Rule::exists('sub_category', 'id')->where('category_id', (int) $request->input('category_id')),
            ],
            'brand_name' => 'nullable|string|max:120',
            'product_name' => 'required|string|max:150|unique:products,product_name',
            'product_image' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            'single_image_1' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            'single_image_2' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            'single_image_3' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            'single_image_4' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            ...$this->rateRules(),
            'description' => 'nullable|string|max:1000',
            'warranty_info' => 'nullable|string|max:500',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
            'is_active' => 'required|boolean',
        ], [
            'product_image.max' => 'The product image must not be larger than 600 KB.',
            'sub_category_id.exists' => 'Select a subcategory that belongs to the selected category.',
            'rate_rows.*.stock_in_count.prohibited_unless' => 'Set Stock Dependent to Yes before adding stock for a unit.',
        ]);

        $validatedData['brand_id'] = $this->productService->findBrandIdByName($validatedData['brand_name'] ?? null);

        if (!empty($validatedData['brand_name']) && !$validatedData['brand_id']) {
            return back()
                ->withErrors(['brand_name' => 'Please select a valid brand from the suggestion list.'])
                ->withInput();
        }

        $adminId = session('admin_id');
        if (!$adminId) {
            return redirect()->route('admin.login')
                ->with('error', 'Please login to continue.');
        }

        $savedPaths = [];
        try {
            DB::transaction(function () use ($validatedData, $adminId, $imageService, $rateMasterService, $stockInfoService, &$savedPaths) {
                $product = $this->productService->create($validatedData, $adminId);
                if ($product->product_image) {
                    $savedPaths[] = 'product/' . $product->product_image;
                }

                $rateRows = $validatedData['rate_rows'] ?? [];
                $createdRates = $rateMasterService->createMultiple($product->id, $rateRows, $adminId);

                foreach (array_values($rateRows) as $index => $row) {
                    if (isset($row['stock_in_count'])) {
                        $stockInfoService->createStockIn($createdRates[$index]->id, (int) $row['stock_in_count'], $adminId);
                    }
                }

                foreach (['single_image_1', 'single_image_2', 'single_image_3', 'single_image_4'] as $field) {
                    if (empty($validatedData[$field])) {
                        continue;
                    }

                    $product = $imageService->storeForProduct([
                        'product_id' => $product->id,
                        $field => $validatedData[$field],
                    ], (int) $adminId);
                    $savedPaths[] = 'product/single/' . $product->{$field};
                }

                foreach ($savedPaths as $path) {
                    if (!Storage::disk('public')->exists($path)) {
                        throw new RuntimeException('A product image was not saved.');
                    }
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($savedPaths);
            report($exception);

            return back()
                ->withErrors(['product' => 'The product could not be saved. Reattach any images before trying again.'])
                ->withInput();
        }

        return redirect()->route('admin.products.index')
            ->with('success', 'Product created successfully');
    }

    public function show($id)
    {
        $product = $this->productService->findForShow($id);
        $rates = $product->rates()
            ->with(['uom', 'latestStockInfo'])
            ->withSum('stockInfos', 'stock_in_count')
            ->get()
            ->sortBy([
                ['uom.primary_uom', 'asc'],
                ['uom.secondary_uom', 'asc'],
            ]);

        return view('admin.products.show', compact('product', 'rates'));
    }

    public function edit($id, RateMasterService $rateMasterService)
    {
        $product = $this->productService->findForEdit($id);
        $categories = Category::orderBy('category_name')->get(['id', 'category_name']);
        $subCategories = $this->productService->getSubCategoriesForDropdown();
        $brands = $this->productService->getBrandsForDropdown();
        if ($product->brand && !$brands->contains('id', $product->brand_id)) {
            $brands->push($product->brand);
        }
        $units = $rateMasterService->getUomsForDropdown();
        $savedRates = $product->rates()->get()->keyBy('uom_id')->map(fn ($rate) => [
            'uom_id' => (int) $rate->uom_id,
            'cost_price' => $rate->cost_price,
            'selling_price' => $rate->selling_price,
            'offer_percentage' => $rate->offer_percentage,
            'offer_price' => $rate->offer_price,
            'soldout_status' => $rate->soldout_status,
            'stock_dependent' => $rate->stock_dependent,
            'is_active' => (int) $rate->is_active,
            'stock_revalue_count' => $rate->stock_revalue_count,
        ]);

        return view('admin.products.edit', compact('product', 'categories', 'subCategories', 'brands', 'units', 'savedRates'));
    }

    public function update(
        Request $request,
        $id,
        ProductImageService $imageService,
        RateMasterService $rateMasterService,
        StockInfoService $stockInfoService
    )
    {
        $request->merge([
            'sub_category_name' => trim((string) $request->input('sub_category_name')),
            'brand_name' => trim((string) $request->input('brand_name')),
            'product_name' => $this->normalizeProductName($request->input('product_name')),
        ]);

        $validatedData = $request->validate([
            'category_id' => 'sometimes|required|integer|exists:category,id',
            'sub_category_id' => [
                'nullable', 'integer', Rule::exists('sub_category', 'id')->when(
                    $request->has('category_id'),
                    fn ($rule) => $rule->where('category_id', (int) $request->input('category_id'))
                ),
            ],
            'brand_id' => 'nullable|integer|exists:brands,id',
            'sub_category_name' => 'nullable|string|max:100',
            'brand_name' => 'nullable|string|max:120',
            'product_name' => 'required|string|max:150|unique:products,product_name,' . $id,
            'product_image' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            'single_image_1' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            'single_image_2' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            'single_image_3' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            'single_image_4' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            ...$this->rateRules(),
            'description' => 'nullable|string|max:1000',
            'warranty_info' => 'nullable|string|max:500',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
            'is_active' => 'required|boolean',
        ], [
            'product_image.max' => 'The product image must not be larger than 600 KB.',
            'sub_category_id.exists' => 'Select a subcategory that belongs to the selected category.',
            'rate_rows.*.stock_in_count.prohibited_unless' => 'Set Stock Dependent to Yes before adding stock for a unit.',
        ]);

        if (!$request->has('category_id') && empty($validatedData['sub_category_id']) && !empty($validatedData['sub_category_name'])) {
            $validatedData['sub_category_id'] = $this->productService->findSubCategoryIdByName($validatedData['sub_category_name']);
        }

        if (array_key_exists('brand_name', $validatedData) && $validatedData['brand_name'] !== null && $validatedData['brand_name'] !== '') {
            $validatedData['brand_id'] = $this->productService->findBrandIdByName($validatedData['brand_name']);
        }

        $validator = Validator::make($validatedData, [
            'sub_category_id' => 'required|integer|exists:sub_category,id',
            'brand_id' => 'nullable|integer|exists:brands,id',
        ], [
            'sub_category_id.required' => 'Please select a valid sub category from the suggestion list.',
            'brand_id.exists' => 'Please select a valid brand from the suggestion list.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $adminId = session('admin_id');
        if (!$adminId) {
            return redirect()->route('admin.login')
                ->with('error', 'Please login to continue.');
        }

        try {
            DB::transaction(function () use ($id, $validatedData, $adminId, $rateMasterService, $stockInfoService) {
                $product = Product::query()->lockForUpdate()->findOrFail($id);
                $rows = $validatedData['rate_rows'] ?? [];
                $existingRates = $product->rates()->whereIn('uom_id', array_column($rows, 'uom_id'))->get()->keyBy('uom_id');

                foreach ($rows as $row) {
                    $existing = $existingRates->get($row['uom_id']);
                    if ($existing) {
                        $rate = $rateMasterService->update($existing->id, ['product_id' => $product->id] + $row, $adminId);
                    } else {
                        [$rate] = $rateMasterService->createMultiple($product->id, [$row], $adminId);
                    }

                    if (isset($row['stock_in_count'])) {
                        $stockInfoService->createStockIn($rate->id, (int) $row['stock_in_count'], $adminId);
                    }
                }

                $this->productService->update($id, $validatedData, $adminId);
            });
        } catch (RuntimeException $exception) {
            return back()
                ->withErrors(['product_image' => $exception->getMessage()])
                ->withInput();
        }

        foreach (['single_image_1', 'single_image_2', 'single_image_3', 'single_image_4'] as $field) {
            if (!isset($validatedData[$field])) {
                continue;
            }

            try {
                $imageService->updateForProduct((int) $id, [$field => $validatedData[$field]], (int) $adminId);
            } catch (RuntimeException $exception) {
                report($exception);

                return redirect()->route('admin.products.edit', $id)->withErrors([
                    $field => 'Product details and unit prices were saved, but a gallery image could not be saved. Check the gallery and reselect any missing uploads.',
                ]);
            }
        }

        return redirect()->route('admin.products.edit', $id)
            ->with('success', 'Product updated successfully');
    }

    public function destroy($id)
    {
        if ($this->productService->hasRateMasters($id)) {
            return redirect()->route('admin.products.index')
                ->with('error', 'This product is already added in rate master and cannot be deleted.');
        }

        $this->productService->delete($id);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product deleted successfully');
    }

    public function bulkDestroy(Request $request)
    {
        return $this->runBulkDelete($request, 'admin.products.index');
    }

    private function performBulkDelete(int $id): array
    {
        $product = Product::find($id);
        if (!$product) {
            return ['ok' => false, 'name' => '#' . $id, 'reason' => 'Record not found.'];
        }
        $name = $product->product_name ?? ('#' . $id);
        if ($this->productService->hasRateMasters($id)) {
            return ['ok' => false, 'name' => $name, 'reason' => 'This product is already added in rate master.'];
        }
        $this->productService->delete($id);
        return ['ok' => true, 'name' => $name];
    }

    private function rateRules(): array
    {
        return [
            'rate_rows' => 'sometimes|array',
            'rate_rows.*' => 'required|array:uom_id,cost_price,selling_price,offer_percentage,offer_price,soldout_status,stock_dependent,is_active,stock_in_count,stock_revalue_count',
            'rate_rows.*.uom_id' => 'required|integer|distinct|exists:uom_master,id',
            'rate_rows.*.cost_price' => 'required|numeric|min:0',
            'rate_rows.*.selling_price' => 'required|numeric|min:0|gte:rate_rows.*.cost_price',
            'rate_rows.*.offer_percentage' => 'nullable|numeric|min:0|max:100',
            'rate_rows.*.offer_price' => 'nullable|numeric|min:0',
            'rate_rows.*.soldout_status' => 'nullable|in:YES,NO',
            'rate_rows.*.stock_dependent' => 'nullable|in:YES,NO',
            'rate_rows.*.stock_in_count' => 'nullable|integer|min:1|max:2147483647|prohibited_unless:rate_rows.*.stock_dependent,YES',
            'rate_rows.*.stock_revalue_count' => 'nullable|integer|min:0|max:2147483647',
            'rate_rows.*.is_active' => 'nullable|boolean',
        ];
    }

    private function normalizeProductName($name)
    {
        $name = trim((string) $name);
        $name = preg_replace('/\s+/', ' ', $name);

        return Str::title((string) $name);
    }
}
