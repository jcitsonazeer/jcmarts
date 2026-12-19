@extends('admin.dashboard.headerfooter')

@section('content')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-12 box-margin height-card">
                    <div class="card card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title">Edit Product</h4>
                            <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back to Products
                            </a>
                        </div>

                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('admin.products.update', $product->id) }}" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            @include('admin.products.form-tabs')

                            <section id="product-panel-details" data-product-panel>
                                <div class="form-group row">
                                    @php
                                        $categoryId = old('category_id', $product->subCategory?->category_id);
                                    @endphp
                                    <div class="col-md-4">
                                        <label for="product-category">Category <span class="text-danger">*</span></label>
                                        <input id="product-category" type="text" class="form-control" list="product-category-options"
                                            value="{{ $categories->firstWhere('id', $categoryId)?->category_name }}"
                                            placeholder="Type or select category" autocomplete="off" required>
                                        <input id="product-category-id" type="hidden" name="category_id" value="{{ $categoryId }}">
                                        <datalist id="product-category-options">
                                            @foreach ($categories as $category)
                                                <option value="{{ $category->category_name }}" data-category-id="{{ $category->id }}"></option>
                                            @endforeach
                                        </datalist>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="product-subcategory">Subcategory <span class="text-danger">*</span></label>
                                        <select id="product-subcategory" name="sub_category_id" class="form-control" required>
                                            <option value="">Select Sub Category</option>
                                            @foreach($subCategories as $subCategory)
                                                <option value="{{ $subCategory->id }}" data-category="{{ $subCategory->category_id }}" @selected(old('sub_category_id', $product->sub_category_id) == $subCategory->id)>
                                                    {{ $subCategory->sub_category_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label>Brand</label>
                                        <select name="brand_id" class="form-control">
                                            <option value="">Select Brand</option>
                                            @foreach($brands as $brand)
                                                <option value="{{ $brand->id }}" {{ (string) old('brand_id', $product->brand_id) === (string) $brand->id ? 'selected' : '' }}>
                                                    {{ $brand->brand_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <div class="col-md-6">
                                        <label>Product Name <span class="text-danger">*</span></label>
                                        <input type="text" name="product_name" class="form-control" value="{{ old('product_name', $product->product_name) }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label>Status <span class="text-danger">*</span></label>
                                        <select name="is_active" class="form-control" required>
                                            <option value="1" {{ old('is_active', $product->is_active) == 1 ? 'selected' : '' }}>Active</option>
                                            <option value="0" {{ old('is_active', $product->is_active) == 0 ? 'selected' : '' }}>Inactive</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <div class="col-md-6">
                                        <label>Description</label>
                                        <textarea name="description" class="form-control" rows="2">{{ old('description', $product->description) }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label>Warranty Info</label>
                                        <textarea name="warranty_info" class="form-control" rows="2">{{ old('warranty_info', $product->warranty_info) }}</textarea>
                                    </div>
                                </div>


                                <div class="form-group row">
                                    <div class="col-md-6">
                                        <label>Created By</label>
                                        <input type="text" class="form-control" value="{{ $product->createdBy ? $product->createdBy->admin_username : '-' }}" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label>Created Date</label>
                                        <input type="text" class="form-control" value="{{ $product->created_date ? date('d-m-Y H:i', strtotime($product->created_date)) : '-' }}" disabled>
                                    </div>
                                </div>
                            </section>

                            <section id="product-panel-images" data-product-panel>
                                <div class="form-group row">
                                    <div class="col-md-6">
                                        <label for="product_image_input">Main image</label>
                                        <input type="file" id="product_image_input" name="product_image" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                                        <small class="text-muted">Allowed: JPG, JPEG, PNG (max 600 KB)</small>
                                    </div>
                                    @php
                                        $defaultImage = asset('assets/admin/images/no_image.png');
                                        $productImage = $product->product_image
                                            ? asset('storage/product/' . $product->product_image)
                                            : $defaultImage;
                                    @endphp
                                    <div class="col-6 col-md-3">
                                        <label>Current Image</label>
                                        <div>
                                            <img id="product_current_image"
                                                 src="{{ $productImage }}"
                                                 alt="Current Product Image"
                                                 style="width: 80px; height: 80px; object-fit: cover; border-radius: 6px;"
                                                 onerror="this.onerror=null;this.src='{{ $defaultImage }}';">
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label>Selected Image</label>
                                        <div>
                                            <img id="product_selected_image"
                                                 src="{{ $defaultImage }}"
                                                 alt="Selected Product Image"
                                                 style="width: 80px; height: 80px; object-fit: cover; border-radius: 6px; display: none;"
                                                 onerror="this.onerror=null;this.src='{{ $defaultImage }}';">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <h5>Gallery images</h5>
                                    <div class="row">
                                        @for ($slot = 1; $slot <= 4; $slot++)
                                            @php
                                                $field = 'single_image_' . $slot;
                                            @endphp
                                            <div class="col-md-6 col-xl-3 mb-2">
                                                <label for="{{ $field }}">Gallery image {{ $slot }}</label>
                                                @if ($product->{$field})
                                                    <img src="{{ asset('storage/product/single/' . $product->{$field}) }}"
                                                        alt="Current gallery image {{ $slot }}" class="d-block mb-2 rounded border"
                                                        style="width: 80px; height: 80px; object-fit: cover;">
                                                @endif
                                                <input id="{{ $field }}" name="{{ $field }}" class="form-control" type="file"
                                                    accept=".jpg,.jpeg,.png" data-gallery-preview="gallery-preview-{{ $slot }}">
                                                <img id="gallery-preview-{{ $slot }}" alt="Selected gallery image {{ $slot }}" class="mt-2 rounded border"
                                                    style="width: 80px; height: 80px; object-fit: cover;" hidden>
                                            </div>
                                        @endfor
                                    </div>
                                    <small class="text-muted">JPG, JPEG or PNG. Maximum 600 KB per image.</small>
                                </div>
                            </section>

                            <section id="product-panel-pricing" data-product-panel>
                                @include('admin.products.unit-pricing')
                            </section>

                            <div class="card mt-3 mb-3">
                                <div class="card-header p-2">
                                    <a href="#seoSection" data-toggle="collapse" class="d-block" style="color: inherit; text-decoration: none;">
                                        <strong>Search Engine Listing / SEO</strong>
                                        <small class="text-muted ml-2">(optional)</small>
                                    </a>
                                </div>
                                <div id="seoSection" class="collapse {{ old('meta_title', $product->meta_title) || old('meta_description', $product->meta_description) || old('meta_keywords', $product->meta_keywords) ? 'show' : '' }}">
                                    <div class="card-body">
                                        <div class="form-group">
                                            <label>Meta Title</label>
                                            <input type="text" name="meta_title" class="form-control" value="{{ old('meta_title', $product->meta_title) }}" maxlength="255" placeholder="Enter meta title">
                                        </div>
                                        <div class="form-group">
                                            <label>Meta Description</label>
                                            <textarea name="meta_description" class="form-control" rows="2" placeholder="Enter meta description">{{ old('meta_description', $product->meta_description) }}</textarea>
                                        </div>
                                        <div class="form-group mb-0">
                                            <label>Meta Keywords</label>
                                            <input type="text" name="meta_keywords" class="form-control" value="{{ old('meta_keywords', $product->meta_keywords) }}" placeholder="keyword1, keyword2, keyword3">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="border-top py-2 bg-white" style="position: sticky; bottom: 0; z-index: 2;">
                                <div>
                                    <button type="submit" class="btn btn-primary mr-2"><i class="fa fa-save"></i> Update</button>
                                    <a href="{{ route('admin.products.index') }}" class="btn btn-secondary"><i class="fa fa-times"></i> Cancel</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
@include('admin.products.form-tabs-script')

@include('admin.products.category-script')

@include('admin.products.unit-pricing-script')

@include('admin.products.gallery-preview-script')

document.getElementById('product_image_input')?.addEventListener('change', function (event) {
    const file = event.target.files && event.target.files[0];
    if (!file) {
        return;
    }
    const maxFileSize = 600 * 1024; // 600 KB
    if (file.size > maxFileSize) {
        alert('Image size must not exceed 600 KB.');
        event.target.value = '';
        const selectedImage = document.getElementById('product_selected_image');
        selectedImage.src = @json($defaultImage);
        selectedImage.style.display = 'none';
        return;
    }
    const selectedImage = document.getElementById('product_selected_image');
    selectedImage.src = URL.createObjectURL(file);
    selectedImage.style.display = 'block';
});
</script>
@endpush
@endsection
