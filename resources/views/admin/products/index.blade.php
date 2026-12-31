@extends('admin.dashboard.headerfooter')

@section('content')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-12 box-margin height-card">
                    <div class="card card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="card-title">Product Management</h4>
                            <div>
                                <a href="{{ route('admin.products.bulk-update.index') }}" class="btn btn-primary mr-2">Bulk Price &amp; Stock Update</a>
                                <a href="{{ route('admin.products.bulk-upload.index') }}" class="btn btn-success mr-2">
                                    <i class="fa fa-upload"></i> Bulk Upload
                                </a>
                                <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
                                    <i class="fa fa-plus"></i> Add Product
                                </a>
                            </div>
                        <form id="bulk-delete-form" action="{{ route('admin.products.bulk-destroy') }}" method="POST" class="js-bulk-delete-form mb-2">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-sm js-bulk-delete-btn" disabled>
                                <i class="fa fa-trash"></i> Delete Selected (<span class="js-selected-count">0</span>)
                            </button>
                        </form>
                        </div>

                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ session('error') }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        <form method="GET" action="{{ route('admin.products.index') }}" class="mb-3 js-auto-search-form">
                            <div class="form-group row align-items-end mb-0">
                                <div class="col-md-6">
                                    <label>Filter Product</label>
                                    <input type="text" name="search" class="form-control js-auto-search-input" value="{{ $search ?? '' }}" placeholder="Search product, brand, or sub category" autocomplete="off">
                                </div>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead class="thead-dark">
                                    <tr>
                                                <th width="40"><input type="checkbox" class="js-select-all" form="bulk-delete-form" title="Select all"></th>
                                                <th>ID</th>
                                        <th>Sub Category</th>
                                        <th>Brand</th>
                                        <th>Product Name</th>
                                        <th>Image</th>
                                        <th>Status</th>
                                        <th>Created By</th>
                                        <th>Created Date</th>
                                        <th width="160">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($products as $product)
                                        @php
                                            $defaultImage = asset('assets/admin/images/no_image.png');
                                            $productImage = $product->product_image
                                                ? asset('storage/product/' . $product->product_image)
                                                : $defaultImage;
                                        @endphp
                                        <tr>
                                            <td><input type="checkbox" class="js-row-check" name="ids[]" value="{{ $product->id }}" form="bulk-delete-form"></td>
                                            <td>{{ $products->firstItem() + $loop->index }}</td>
                                            <td>{{ $product->subCategory ? $product->subCategory->sub_category_name : '-' }}</td>
                                            <td>{{ $product->brand ? $product->brand->brand_name : '-' }}</td>
                                            <td>{{ $product->product_name }}</td>
                                            <td>
                                                <img src="{{ $productImage }}"
                                                     alt="Product Image"
                                                     style="width: 60px; height: 60px; object-fit: cover; border-radius: 6px;"
                                                     onerror="this.onerror=null;this.src='{{ $defaultImage }}';">
                                            </td>
                                            <td>
                                                @if($product->is_active)
                                                    <span class="badge badge-success">Active</span>
                                                @else
                                                    <span class="badge badge-secondary">Inactive</span>
                                                @endif
                                            </td>
                                            <td>{{ $product->createdBy ? $product->createdBy->admin_username : '-' }}</td>
                                            <td>{{ $product->created_date ? date('d-m-Y H:i', strtotime($product->created_date)) : '-' }}</td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('admin.products.show', $product->id) }}" class="btn btn-info btn-sm" title="View">
                                                        <i class="fa fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-warning btn-sm" title="Edit">
                                                        <i class="fa fa-edit"></i>
                                                    </a>
                                                    <form action="{{ route('admin.products.destroy', $product->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm" title="Delete"
                                                                onclick="return confirm('Are you sure you want to delete this product?')">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="10" class="text-center">No products found</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($products->hasPages())
                            <div class="mt-3 d-flex justify-content-center">
                                {{ $products->links('pagination::bootstrap-4') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@include('admin.partials.bulk_delete')
@endsection



