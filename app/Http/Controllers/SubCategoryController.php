<?php

namespace App\Http\Controllers;

use App\Services\SubCategoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

class SubCategoryController extends Controller
{
    use BulkDeletes;
    protected $subCategoryService;

    public function __construct(SubCategoryService $subCategoryService)
    {
        $this->subCategoryService = $subCategoryService;
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));
        $subCategories = $this->subCategoryService->getAll($search);

        return view('admin.sub_category.index', compact('subCategories', 'search'));
    }

    public function create()
    {
        $categories = $this->subCategoryService->getCategoriesForDropdown();

        return view('admin.sub_category.create', compact('categories'));
    }

    public function store(Request $request)
    {
        // Also accept the original single-name form.
        $names = $request->input('sub_category_name');
        $images = $request->file('sub_category_image', []);
        if (!is_array($names)) {
            $names = [$names];
        }
        if (!is_array($images)) {
            $images = [$images];
        }

        foreach ($names as $index => $name) {
            $names[$index] = is_string($name) ? Str::title(trim($name)) : '';
        }

        $validatedData = Validator::make([
            'category_id' => $request->input('category_id'),
            'sub_category_name' => $names,
            'sub_category_image' => $images,
        ], [
            'category_id' => 'required|integer|exists:category,id',
            'sub_category_name' => 'required|array|min:1',
            'sub_category_name.*' => 'required|string|max:100|distinct:ignore_case|unique:sub_category,sub_category_name',
            'sub_category_image.*' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
        ], [
            'sub_category_name.*.distinct' => 'Enter each sub category name only once.',
            'sub_category_image.*.max' => 'The sub category image must not be larger than 600 KB.',
        ], [
            'sub_category_name.*' => 'sub category name',
            'sub_category_image.*' => 'sub category image',
        ])->validate();

        $adminId = session('admin_id');
        if (!$adminId) {
            return redirect()->route('admin.login')
                ->with('error', 'Please login to continue.');
        }

        try {
            DB::transaction(function () use ($validatedData, $adminId) {
                foreach ($validatedData['sub_category_name'] as $index => $name) {
                    $this->subCategoryService->create([
                        'category_id' => $validatedData['category_id'],
                        'sub_category_name' => $name,
                        'sub_category_image' => $validatedData['sub_category_image'][$index] ?? null,
                    ], $adminId);
                }
            });
        } catch (RuntimeException $exception) {
            return back()
                ->withErrors(['sub_category_image' => $exception->getMessage()])
                ->withInput();
        }

        return redirect()->route('admin.sub-categories.index')
            ->with('success', count($names) === 1 ? 'Sub category created successfully' : 'Sub categories created successfully');
    }

    public function show($id)
    {
        $subCategory = $this->subCategoryService->findForShow($id);

        return view('admin.sub_category.show', compact('subCategory'));
    }

    public function edit($id)
    {
        $subCategory = $this->subCategoryService->findForEdit($id);
        $categories = $this->subCategoryService->getCategoriesForDropdown();

        return view('admin.sub_category.edit', compact('subCategory', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $request->merge([
            'sub_category_name' => Str::title(trim((string) $request->sub_category_name)),
        ]);

        $validatedData = $request->validate([
            'category_id' => 'required|integer|exists:category,id',
            'sub_category_name' => 'required|string|max:100|unique:sub_category,sub_category_name,' . $id,
            'sub_category_image' => 'nullable|image|mimes:jpg,jpeg,png|max:600',
        ], [
            'sub_category_image.max' => 'The sub category image must not be larger than 600 KB.',
        ]);

        $adminId = session('admin_id');
        if (!$adminId) {
            return redirect()->route('admin.login')
                ->with('error', 'Please login to continue.');
        }

        try {
            $this->subCategoryService->update($id, $validatedData, $adminId);
        } catch (RuntimeException $exception) {
            return back()
                ->withErrors(['sub_category_image' => $exception->getMessage()])
                ->withInput();
        }

        return redirect()->route('admin.sub-categories.edit', $id)
            ->with('success', 'Sub category updated successfully');
    }

    public function destroy($id)
    {
        if ($this->subCategoryService->hasProducts($id)) {
            return redirect()->route('admin.sub-categories.index')
                ->with('error', 'this sub category is added in products');
        }

        $this->subCategoryService->delete($id);

        return redirect()->route('admin.sub-categories.index')
            ->with('success', 'Sub category deleted successfully');
    }

    public function bulkDestroy(Request $request)
    {
        return $this->runBulkDelete($request, 'admin.sub-categories.index');
    }

    private function performBulkDelete(int $id): array
    {
        $sub = \App\Models\SubCategory::find($id);
        if (!$sub) {
            return ['ok' => false, 'name' => '#' . $id, 'reason' => 'Record not found.'];
        }

        $name = $sub->sub_category_name ?? ('#' . $id);
        if ($this->subCategoryService->hasProducts($id)) {
            return ['ok' => false, 'name' => $name, 'reason' => 'This sub category is added in products.'];
        }

        $this->subCategoryService->delete($id);
        return ['ok' => true, 'name' => $name];
    }
}
