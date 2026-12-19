@extends('admin.dashboard.headerfooter')

@section('content')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-12 box-margin height-card">
                    <div class="card card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title">Add Product</h4>
                            <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back to Products
                            </a>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
                            @csrf

                            @include('admin.products.form-tabs')

                            <section id="product-panel-details" data-product-panel>
                                <div class="form-group row">
                                    <div class="col-md-4">
                                        <label for="product-category">Category</label>
                                        <input id="product-category" type="text" class="form-control" list="product-category-options"
                                            value="{{ $categories->firstWhere('id', old('category_id'))?->category_name }}"
                                            placeholder="Type or select category" autocomplete="off" required>
                                        <input id="product-category-id" type="hidden" name="category_id" value="{{ old('category_id') }}">
                                        <datalist id="product-category-options">
                                            @foreach ($categories as $category)
                                                <option value="{{ $category->category_name }}" data-category-id="{{ $category->id }}"></option>
                                            @endforeach
                                        </datalist>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="product-subcategory">Subcategory</label>
                                        <select id="product-subcategory" name="sub_category_id" class="form-control" required>
                                            <option value="">Select subcategory</option>
                                            @foreach($subCategories as $subCategory)
                                                <option value="{{ $subCategory->id }}" data-category="{{ $subCategory->category_id }}"
                                                    @selected(old('sub_category_id') == $subCategory->id)>{{ $subCategory->sub_category_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label>Brand</label>
                                        <input
                                            type="text"
                                            name="brand_name"
                                            class="form-control"
                                            list="brand-options"
                                            value="{{ old('brand_name') }}"
                                            placeholder="Type or select brand"
                                            autocomplete="off"
                                        >
                                        <datalist id="brand-options">
                                            @foreach($brands as $brand)
                                                <option value="{{ $brand->brand_name }}"></option>
                                            @endforeach
                                        </datalist>
                                        @error('brand_name')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <div class="col-md-6">
                                        <label>Product Name <span class="text-danger">*</span></label>
                                        <input type="text" name="product_name" class="form-control" value="{{ old('product_name') }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label>Status <span class="text-danger">*</span></label>
                                        <select name="is_active" class="form-control" required>
                                            <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>Active</option>
                                            <option value="0" {{ old('is_active') == '0' ? 'selected' : '' }}>Inactive</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group row">
                                    <div class="col-md-6">
                                        <label>Description</label>
                                        <textarea name="description" class="form-control" rows="2">{{ old('description') }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label>Warranty Info</label>
                                        <textarea name="warranty_info" class="form-control" rows="2">{{ old('warranty_info') }}</textarea>
                                    </div>
                                </div>
                            </section>

                            <section id="product-panel-images" data-product-panel>
                                <div class="form-group row">
                                    <div class="col-md-6">
                                        <label for="product_image_input">Main image</label>
                                        <input type="file" id="product_image_input" name="product_image" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                                        <small class="text-muted d-block">Allowed: JPG, JPEG, PNG (max 600 KB)</small>
                                        <small class="text-muted">Preview and upload size: 500 x 500 px</small>
                                        @error('product_image')
                                            <small class="text-danger d-block">{{ $message }}</small>
                                        @enderror
                                        <img id="product_image_preview" alt="Selected main image" class="mt-2 rounded border"
                                             style="width: 96px; height: 96px; object-fit: cover;" hidden>
                                    </div>

                                </div>

                                <div class="form-group">
                                    <p class="mb-2">Gallery images <span class="text-muted">(optional, up to four)</span></p>
                                    <div class="row">
                                        @for ($slot = 1; $slot <= 4; $slot++)
                                            <div class="col-md-6 col-xl-3 mb-2">
                                                <label for="single_image_{{ $slot }}">Gallery image {{ $slot }}</label>
                                                <input id="single_image_{{ $slot }}" name="single_image_{{ $slot }}" class="form-control" type="file"
                                                    accept=".jpg,.jpeg,.png" data-gallery-preview="gallery-preview-{{ $slot }}">
                                                <img id="gallery-preview-{{ $slot }}" alt="Gallery image {{ $slot }} preview" class="mt-2 rounded border"
                                                    style="width: 96px; height: 96px; object-fit: cover;" hidden>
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
                                <div id="seoSection" class="collapse {{ old('meta_title') || old('meta_description') || old('meta_keywords') ? 'show' : '' }}">
                                    <div class="card-body">
                                        <div class="form-group">
                                            <label>Meta Title</label>
                                            <input type="text" name="meta_title" class="form-control" value="{{ old('meta_title') }}" maxlength="255" placeholder="Enter meta title">
                                        </div>
                                        <div class="form-group">
                                            <label>Meta Description</label>
                                            <textarea name="meta_description" class="form-control" rows="2" placeholder="Enter meta description">{{ old('meta_description') }}</textarea>
                                        </div>
                                        <div class="form-group mb-0">
                                            <label>Meta Keywords</label>
                                            <input type="text" name="meta_keywords" class="form-control" value="{{ old('meta_keywords') }}" placeholder="keyword1, keyword2, keyword3">
                                        </div>
                                    </div>
                                </div>
                            </div>


                            <div class="border-top py-2 bg-white" style="position: sticky; bottom: 0; z-index: 2;">
                                <div>
                                    <button type="submit" class="btn btn-primary mr-2"><i class="fa fa-save"></i> Save Product</button>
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

const productImageInput = document.getElementById('product_image_input');
const productImagePreview = document.getElementById('product_image_preview');
const productPreviewWidth = 500;
const productPreviewHeight = 500;

productImageInput?.addEventListener('change', function (event) {
    const file = event.target.files && event.target.files[0];
    productImagePreview.hidden = true;
    productImagePreview.removeAttribute('src');
    if (!file) {
        return;
    }
    const maxFileSize = 600 * 1024; // 600 KB
    if (file.size > maxFileSize) {
        alert('Image size must not exceed 600 KB.');
        productImageInput.value = '';
        return;
    }
    const allowedTypes = ['image/jpeg', 'image/png'];
    const fileName = (file.name || '').toLowerCase();
    const isAllowedExtension = fileName.endsWith('.jpg') || fileName.endsWith('.jpeg') || fileName.endsWith('.png');
    if (!allowedTypes.includes(file.type) || !isAllowedExtension) {
        alert('Please select only JPG, JPEG, or PNG image.');
        productImageInput.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = function (loadEvent) {
        const image = new Image();
        image.onload = function () {
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');
            canvas.width = productPreviewWidth;
            canvas.height = productPreviewHeight;
            const sourceRatio = image.width / image.height;
            const targetRatio = productPreviewWidth / productPreviewHeight;
            let sourceX = 0;
            let sourceY = 0;
            let sourceWidth = image.width;
            let sourceHeight = image.height;
            if (sourceRatio > targetRatio) {
                sourceWidth = image.height * targetRatio;
                sourceX = (image.width - sourceWidth) / 2;
            } else {
                sourceHeight = image.width / targetRatio;
                sourceY = (image.height - sourceHeight) / 2;
            }
            context.drawImage(
                image,
                sourceX,
                sourceY,
                sourceWidth,
                sourceHeight,
                0,
                0,
                productPreviewWidth,
                productPreviewHeight
            );

            // Preserve original format instead of hardcoding jpeg
            const isPng = file.type === 'image/png';
            const outputType = isPng ? 'image/png' : 'image/jpeg';
            const outputExt = isPng ? '.png' : '.jpg';
            const quality = isPng ? undefined : 0.9;

            productImagePreview.src = canvas.toDataURL(outputType, quality);
            productImagePreview.hidden = false;
            canvas.toBlob(function (blob) {
                if (!blob) {
                    return;
                }
                const resizedFile = new File(
                    [blob],
                    file.name.replace(/\.[^.]+$/, '') + outputExt,
                    { type: outputType }
                );
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(resizedFile);
                productImageInput.files = dataTransfer.files;
            }, outputType, quality);
        };
        image.src = loadEvent.target.result;
    };
    reader.readAsDataURL(file);
});
</script>
@endpush
@endsection
