<?php

namespace App\Http\Controllers;

use App\Services\ProductImageService;
use Illuminate\Http\Request;
use RuntimeException;

class ProductImageController extends Controller
{
    use BulkDeletes;
    protected $productImageService;

    public function __construct(ProductImageService $productImageService)
    {
        $this->productImageService = $productImageService;
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));
        $products = $this->productImageService->getAllProducts($search);

        return view('admin.product_images.index', compact('products', 'search'));
    }

    public function create()
    {
        $products = $this->productImageService->getProductsForDropdown();
        $selectedProductName = '';

        if (request()->filled('product_id')) {
            $selectedProductName = optional(
                $products->firstWhere('id', (int) request('product_id'))
            )->product_name ?? '';
        }

        return view('admin.product_images.create', compact('products', 'selectedProductName'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'product_name' => trim((string) $request->input('product_name')),
        ]);

        $validatedData = $request->validate([
            'product_name' => 'required|string|max:150',
            'single_image_1' => 'nullable|image|mimes:jpg,jpeg,png|max:600|required_without_all:single_image_2,single_image_3,single_image_4',
            'single_image_2' => 'nullable|image|mimes:jpg,jpeg,png|max:600|required_without_all:single_image_1,single_image_3,single_image_4',
            'single_image_3' => 'nullable|image|mimes:jpg,jpeg,png|max:600|required_without_all:single_image_1,single_image_2,single_image_4',
            'single_image_4' => 'nullable|image|mimes:jpg,jpeg,png|max:600|required_without_all:single_image_1,single_image_2,single_image_3',
        ], [
            'single_image_1.max' => 'Each product image must not be larger than 600 KB.',
            'single_image_2.max' => 'Each product image must not be larger than 600 KB.',
            'single_image_3.max' => 'Each product image must not be larger than 600 KB.',
            'single_image_4.max' => 'Each product image must not be larger than 600 KB.',
        ]);

        $validatedData['product_id'] = $this->productImageService->findProductIdByName($validatedData['product_name']);

        if (!$validatedData['product_id']) {
            return back()
                ->withErrors(['product_name' => 'Please select a valid product from the suggestion list.'])
                ->withInput();
        }

        $adminId = session('admin_id');
        if (!$adminId) {
            return redirect()->route('admin.login')
                ->with('error', 'Please login to continue.');
        }

        try {
            $this->productImageService->storeForProduct($validatedData, (int) $adminId);
        } catch (RuntimeException $exception) {
            return back()
                ->withErrors(['single_image_1' => $exception->getMessage()])
                ->withInput();
        }

        return redirect()->route('admin.product-images.index')
            ->with('success', 'Product images saved successfully');
    }

    public function edit($productId)
    {
        $product = $this->productImageService->findProduct($productId);

        return view('admin.product_images.edit', compact('product'));
    }

    public function update(Request $request, $productId)
    {
        $validatedData = $request->validate([
            'single_image_1' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            'single_image_2' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            'single_image_3' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            'single_image_4' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
            'remove_single_image_1' => 'nullable|boolean',
            'remove_single_image_2' => 'nullable|boolean',
            'remove_single_image_3' => 'nullable|boolean',
            'remove_single_image_4' => 'nullable|boolean',
        ], [
            'single_image_1.max' => 'Each product image must not be larger than 600 KB.',
            'single_image_2.max' => 'Each product image must not be larger than 600 KB.',
            'single_image_3.max' => 'Each product image must not be larger than 600 KB.',
            'single_image_4.max' => 'Each product image must not be larger than 600 KB.',
        ]);

        // Find which existing images the admin wants to remove.
        // A removal only applies when no new image was uploaded to replace it.
        $imagesToRemove = [];
        foreach (['single_image_1', 'single_image_2', 'single_image_3', 'single_image_4'] as $field) {
            if (!empty($validatedData['remove_' . $field]) && empty($validatedData[$field])) {
                $imagesToRemove[] = $field;
            }
        }

        $adminId = session('admin_id');
        if (!$adminId) {
            return redirect()->route('admin.login')
                ->with('error', 'Please login to continue.');
        }

        try {
            $this->productImageService->updateForProduct((int) $productId, $validatedData, (int) $adminId);

            if (!empty($imagesToRemove)) {
                $this->productImageService->removeSingleImages((int) $productId, $imagesToRemove, (int) $adminId);
            }
        } catch (RuntimeException $exception) {
            return back()
                ->withErrors(['single_image_1' => $exception->getMessage()])
                ->withInput();
        }

        return redirect()->route('admin.product-images.edit', $productId)
            ->with('success', 'Product images updated successfully');
    }

    public function removeImage($productId, $field)
    {
        // Only the four known image fields are allowed for safety.
        $allowedFields = ['single_image_1', 'single_image_2', 'single_image_3', 'single_image_4'];

        if (!in_array($field, $allowedFields, true)) {
            return redirect()->route('admin.product-images.edit', $productId)
                ->withErrors(['single_image_1' => 'Invalid image selection.']);
        }

        $adminId = session('admin_id');
        if (!$adminId) {
            return redirect()->route('admin.login')
                ->with('error', 'Please login to continue.');
        }

        try {
            $this->productImageService->removeSingleImages((int) $productId, [$field], (int) $adminId);
        } catch (RuntimeException $exception) {
            return back()
                ->withErrors(['single_image_1' => $exception->getMessage()]);
        }

        return redirect()->route('admin.product-images.edit', $productId)
            ->with('success', 'Image removed successfully');
    }

    public function destroy($productId)
    {
        $adminId = session('admin_id');
        if (!$adminId) {
            return redirect()->route('admin.login')
                ->with('error', 'Please login to continue.');
        }

        $this->productImageService->clearImages((int) $productId, (int) $adminId);

        return redirect()->route('admin.product-images.index')
            ->with('success', 'Product images deleted successfully');
    }

    public function bulkDestroy(Request $request)
    {
        $adminId = session('admin_id');
        if (!$adminId) {
            return redirect()->route('admin.login')->with('error', 'Please login to continue.');
        }
        $this->bulkAdminId = (int) $adminId;
        return $this->runBulkDelete($request, 'admin.product-images.index');
    }

    private int $bulkAdminId = 0;

    private function performBulkDelete(int $id): array
    {
        $product = \App\Models\Product::find($id);
        if (!$product) {
            return ['ok' => false, 'name' => '#' . $id, 'reason' => 'Record not found.'];
        }
        $name = $product->product_name ?? ('#' . $id);
        $has = $product->single_image_1 || $product->single_image_2 || $product->single_image_3 || $product->single_image_4;
        if (!$has) {
            return ['ok' => false, 'name' => $name, 'reason' => 'No single images to delete.'];
        }
        $adminId = $this->bulkAdminId ?: (int) session('admin_id');
        $this->productImageService->clearImages($id, $adminId);
        return ['ok' => true, 'name' => $name];
    }
}
