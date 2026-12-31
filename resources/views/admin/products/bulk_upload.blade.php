@extends('admin.dashboard.headerfooter')

@section('content')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-12 box-margin height-card">
                    <div class="card card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="card-title mb-0">Bulk Upload Products</h4>
                            <a href="{{ route('admin.products.bulk-update.index') }}" class="btn btn-primary">Bulk Price &amp; Stock Update</a>
                            <a href="{{ route('admin.products.index', [], false) }}" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back to Products
                            </a>
                        </div>

                        @if (session('error'))
                            <div class="alert alert-danger">{{ session('error') }}</div>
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

                        <div class="alert alert-info">
                            <strong>How it works:</strong>
                            <ol class="mb-0 pl-3">
                                <li>Download the template and fill product rows (one row per product + UOM/rate). Put image file names in the image columns (e.g. <code>apple.jpg</code>).</li>
                                <li>Put all referenced images inside one ZIP file (jpg/jpeg/png, max 600 KB each) and upload it with the Excel/CSV.</li>
                                <li>Optional SEO fields (<code>meta_title</code>, <code>meta_description</code>, <code>meta_keywords</code>) can be filled in the same row.</li>
                                <li>Click <strong>Validate &amp; Preview</strong>. The system checks data + images and shows actual image previews. No data is saved yet.</li>
                                <li>If there are no errors, click <strong>Proceed to Upload</strong>. If there are errors, fix the file/ZIP and re-upload.</li>
                            </ol>
                        </div>

                        <div class="mb-4">
                            <a href="{{ route('admin.products.bulk-upload.template', [], false) }}" class="btn btn-outline-primary">
                                <i class="fa fa-download"></i> Download CSV Template
                            </a>
                        </div>

                        <form method="POST" action="{{ route('admin.products.bulk-upload.preview', [], false) }}" enctype="multipart/form-data">
                            @csrf
                            <div class="form-group row">
                                <div class="col-md-6">
                                    <label>Upload Excel/CSV File <span class="text-danger">*</span></label>
                                    <input type="file" name="upload_file" class="form-control" accept=".csv,.xlsx,.txt" required>
                                    <small class="text-muted">Max 5 MB, max 500 data rows.</small>
                                </div>
                                <div class="col-md-6">
                                    <label>Upload Images ZIP (Optional)</label>
                                    <input type="file" name="images_zip" class="form-control" accept=".zip">
                                    <small class="text-muted">ZIP containing product images. Required if image columns are filled. Max 50 MB.</small>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-eye"></i> Validate &amp; Preview
                            </button>
                        </form>

                        <hr>
                        <h6>Template columns & checks</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead><tr><th>Column</th><th>Required</th><th>Notes / Validation</th></tr></thead>
                                <tbody>
                                    <tr><td>product_name</td><td>Yes</td><td>Unique product identity (normalized). Existing product names are rejected (no existing records modified).</td></tr>
                                    <tr><td>category_name</td><td>Recommended</td><td>Used to resolve subcategory unambiguously.</td></tr>
                                    <tr><td>sub_category_name</td><td>Yes</td><td>Must exist and belong to the given category.</td></tr>
                                    <tr><td>brand_name</td><td>No</td><td>Must match an existing active brand (name-based matching).</td></tr>
                                    <tr><td>description</td><td>No</td><td>Max 1000 chars.</td></tr>
                                    <tr><td>warranty_info</td><td>No</td><td>Max 500 chars.</td></tr>
                                    <tr><td>is_active</td><td>No</td><td>1/0 (default 1).</td></tr>
                                    <tr><td>primary_uom</td><td>Yes</td><td>Must match an existing UOM (with secondary_uom).</td></tr>
                                    <tr><td>secondary_uom</td><td>Yes</td><td>Must match an existing UOM.</td></tr>
                                    <tr><td>cost_price</td><td>Yes</td><td>Number &gt;= 0.</td></tr>
                                    <tr><td>selling_price</td><td>Yes</td><td>Number &gt;= 0 and &gt;= cost_price.</td></tr>
                                    <tr><td>offer_percentage</td><td>No</td><td>0 to 100.</td></tr>
                                    <tr><td>offer_price</td><td>No</td><td>Number &gt;= 0.</td></tr>
                                    <tr><td>soldout_status</td><td>No</td><td>YES or NO (default NO).</td></tr>
                                    <tr><td>stock_dependent</td><td>No</td><td>YES or NO (default NO).</td></tr>
                                    <tr><td>is_active_rate</td><td>No</td><td>1/0 (default 1).</td></tr>
                                    <tr><td>stock_in_count</td><td>No</td><td>Positive integer. Allowed only when stock_dependent is YES.</td></tr>
                                    <tr><td>stock_revalue_count</td><td>No</td><td>Integer (optional).</td></tr>
                                    <tr><td>product_image</td><td>No</td><td>Main image filename in ZIP (jpg/jpeg/png, max 600 KB).</td></tr>
                                    <tr><td>single_image_1..4</td><td>No</td><td>Additional image filenames in ZIP (jpg/jpeg/png, max 600 KB each).</td></tr>
                                    <tr><td>meta_title</td><td>No</td><td>SEO meta title (max 255 chars).</td></tr>
                                    <tr><td>meta_description</td><td>No</td><td>SEO meta description.</td></tr>
                                    <tr><td>meta_keywords</td><td>No</td><td>SEO meta keywords.</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="text-muted mb-0"><small>Duplicate product+UOM rows, missing/invalid ZIP images, name/ambiguity conflicts, and existing-product conflicts are reported as errors. No data is written during preview.</small></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
