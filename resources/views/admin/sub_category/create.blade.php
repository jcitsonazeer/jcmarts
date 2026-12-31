@extends('admin.dashboard.headerfooter')

@section('content')
<div class="main-panel">
    <div class="content-wrapper">

        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-12 box-margin height-card">
                    <div class="card card-body">

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title">Add Sub Category</h4>
                            <a href="{{ route('admin.sub-categories.index') }}" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back to Sub Categories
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

                        <div class="row">
                            <div class="col-sm-12 col-xs-12">
                                <form method="POST" action="{{ route('admin.sub-categories.store') }}" enctype="multipart/form-data">
                                    @csrf

                                    <div class="form-group row">
                                        <div class="col-md-6">
                                            <label>Category <span class="text-danger">*</span></label>
                                            <select name="category_id" class="form-control" required>
                                                <option value="">Select Category</option>
                                                @foreach($categories as $cat)
                                                    <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                                        {{ $cat->category_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label>Created By</label>
                                            <input type="text"
                                                   class="form-control"
                                                   value="{{ session('admin_username') ?? 'Unknown' }}"
                                                   disabled>
                                        </div>
                                    </div>

                                    @php
                                        $defaultImage = asset('assets/admin/images/no_image.png');
                                        $names = array_values((array) old('sub_category_name', [''])) ?: [''];
                                    @endphp
                                    <div class="row d-none d-md-flex mb-1">
                                        <div class="col-md-4">Sub Category Name <span class="text-danger">*</span></div>
                                        <div class="col-md-8">Sub Category Image</div>
                                    </div>
                                    <div id="sub-category-rows">
                                        @foreach ($names as $index => $name)
                                            <div class="row align-items-center border-top py-2">
                                                <div class="col-md-4 mb-2 mb-md-0">
                                                    <input type="text" name="sub_category_name[{{ $index }}]" class="form-control"
                                                           aria-label="Sub Category Name" placeholder="Enter Sub Category Name"
                                                           maxlength="100" value="{{ is_string($name) ? $name : '' }}" required>
                                                </div>
                                                <div class="col-md-8 d-flex align-items-center">
                                                    <input type="file" name="sub_category_image[{{ $index }}]" class="form-control p-1"
                                                           aria-label="Sub Category Image" style="min-width: 0"
                                                           accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                                                    <img class="mx-2 rounded border flex-shrink-0" src="{{ $defaultImage }}"
                                                         alt="Sub Category Preview" width="56" height="42" style="object-fit: contain">
                                                    @if ($loop->first)
                                                        <button type="button" id="add-sub-category" class="btn btn-sm btn-outline-primary text-nowrap">
                                                            <i class="fa fa-plus"></i> Add More
                                                        </button>
                                                    @endif
                                                    <button type="button" class="btn btn-sm btn-outline-danger remove-row" @if ($loop->first) hidden @endif>Remove</button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <small class="text-muted d-block mb-3">JPG, JPEG or PNG up to 600 KB per image. Upload size 180 &times; 135 px.</small>

                                    <div class="form-group row">
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary mr-2">
                                                <i class="fa fa-save"></i> Submit
                                            </button>

                                            <button type="reset" class="btn btn-warning mr-2">
                                                <i class="fa fa-refresh"></i> Reset
                                            </button>

                                            <a href="{{ route('admin.sub-categories.index') }}" class="btn btn-secondary">
                                                <i class="fa fa-times"></i> Cancel
                                            </a>
                                        </div>
                                    </div>

                                </form>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

@push('scripts')
<script>
    const rows = document.getElementById('sub-category-rows');
    const template = rows.firstElementChild.cloneNode(true);
    template.querySelector('#add-sub-category').remove();
    let nextIndex = rows.children.length;

    document.getElementById('add-sub-category').onclick = function () {
        const row = template.cloneNode(true);
        const name = row.querySelector('input[type="text"]');
        name.name = 'sub_category_name[' + nextIndex + ']';
        name.defaultValue = '';
        name.value = '';
        row.querySelector('input[type="file"]').name = 'sub_category_image[' + nextIndex + ']';
        row.querySelector('.remove-row').hidden = false;
        nextIndex++;
        rows.appendChild(row);
        name.focus();
    };

    rows.addEventListener('click', function (event) {
        if (event.target.classList.contains('remove-row')) {
            event.target.closest('.row').remove();
        }
    });

    rows.closest('form').addEventListener('reset', function () {
        while (rows.children.length > 1) {
            rows.lastElementChild.remove();
        }
        rows.querySelector('img').src = defaultPreviewImage;
    });

    const previewWidth = 180;
    const previewHeight = 135;
    const defaultPreviewImage = @json($defaultImage);

    rows.addEventListener('change', function (event) {
        if (event.target.type !== 'file') return;
        const subCategoryImageInput = event.target;
        const subCategoryPreviewImage = event.target.closest('.row').querySelector('img');
        const file = event.target.files && event.target.files[0];
        if (!file) {
            subCategoryPreviewImage.src = defaultPreviewImage;
            return;
        }

        const maxFileSize = 600 * 1024; // 600 KB

        if (file.size > maxFileSize) {
            alert('Image size must not exceed 600 KB.');
            subCategoryImageInput.value = '';
            subCategoryPreviewImage.src = defaultPreviewImage;
            return;
        }

        const allowedTypes = ['image/jpeg', 'image/png'];
        const fileName = (file.name || '').toLowerCase();
        const isAllowedExtension = fileName.endsWith('.jpg') || fileName.endsWith('.jpeg') || fileName.endsWith('.png');

        if (!allowedTypes.includes(file.type) || !isAllowedExtension) {
            alert('Please select only JPG, JPEG, or PNG image.');
            subCategoryImageInput.value = '';
            subCategoryPreviewImage.src = defaultPreviewImage;
            return;
        }

        const reader = new FileReader();

        reader.onload = function (loadEvent) {
            const image = new Image();

            image.onload = function () {
                if (subCategoryImageInput.files[0] !== file) return;
                const canvas = document.createElement('canvas');
                const context = canvas.getContext('2d');

                canvas.width = previewWidth;
                canvas.height = previewHeight;

                const sourceRatio = image.width / image.height;
                const targetRatio = previewWidth / previewHeight;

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
                    sourceX, sourceY, sourceWidth, sourceHeight,
                    0, 0, previewWidth, previewHeight
                );

                // Preserve original format instead of hardcoding jpeg
                const isPng = file.type === 'image/png';
                const outputType = isPng ? 'image/png' : 'image/jpeg';
                const outputExt = isPng ? '.png' : '.jpg';
                const quality = isPng ? undefined : 0.9; // PNG toBlob ignores quality arg anyway

                subCategoryPreviewImage.src = canvas.toDataURL(outputType, quality);

                canvas.toBlob(function (blob) {
                    if (!blob || subCategoryImageInput.files[0] !== file) return;

                    const resizedFile = new File(
                        [blob],
                        file.name.replace(/\.[^.]+$/, '') + outputExt,
                        { type: outputType }
                    );

                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(resizedFile);
                    subCategoryImageInput.files = dataTransfer.files;
                }, outputType, quality);
            };

            image.src = loadEvent.target.result;
        };

        reader.readAsDataURL(file);
    });
</script>
@endpush
@endsection
