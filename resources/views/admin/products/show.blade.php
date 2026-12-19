@extends('admin.dashboard.headerfooter')

@section('content')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-12 box-margin height-card">
                    <div class="card card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="card-title">View Product</h4>
                            <div>
                                <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">
                                    <i class="fa fa-arrow-left"></i> Back
                                </a>
                                <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-warning">
                                    <i class="fa fa-edit"></i> Edit
                                </a>
                            </div>
                        </div>

                        @php
                            $defaultImage = asset('assets/admin/images/no_image.png');
                            $productImage = $product->product_image
                                ? asset('storage/product/' . $product->product_image)
                                : $defaultImage;
                        @endphp

                        <h5>Product details</h5>
                        <table class="table table-bordered">
                            <tbody>
                                <tr><th width="220">ID</th><td>{{ $product->id }}</td></tr>
                                <tr><th>Category</th><td>{{ $product->subCategory?->category?->category_name ?? '-' }}</td></tr>
                                <tr><th>Sub Category</th><td>{{ $product->subCategory ? $product->subCategory->sub_category_name : '-' }}</td></tr>
                                <tr><th>Brand</th><td>{{ $product->brand ? $product->brand->brand_name : '-' }}</td></tr>
                                <tr><th>Product Name</th><td>{{ $product->product_name }}</td></tr>
                                <tr>
                                    <th>Main Image</th>
                                    <td>
                                        <img src="{{ $productImage }}"
                                             alt="Product Image"
                                             style="width: 90px; height: 90px; object-fit: cover; border-radius: 6px;"
                                             onerror="this.onerror=null;this.src='{{ $defaultImage }}';">
                                    </td>
                                </tr>
                                <tr><th>Description</th><td>{{ $product->description ?: '-' }}</td></tr>
                                <tr><th>Warranty Info</th><td>{{ $product->warranty_info ?: '-' }}</td></tr>
                                <tr><th>Meta Title</th><td>{{ $product->meta_title ?: '-' }}</td></tr>
                                <tr><th>Meta Description</th><td>{{ $product->meta_description ?: '-' }}</td></tr>
                                <tr><th>Meta Keywords</th><td>{{ $product->meta_keywords ?: '-' }}</td></tr>
                                <tr><th>Status</th><td>{{ $product->is_active ? 'Active' : 'Inactive' }}</td></tr>
                                <tr><th>Created By</th><td>{{ $product->createdBy ? $product->createdBy->admin_username : '-' }}</td></tr>
                                <tr><th>Created Date</th><td>{{ $product->created_date ? date('d-m-Y H:i', strtotime($product->created_date)) : '-' }}</td></tr>
                                <tr><th>Updated By</th><td>{{ $product->updatedBy ? $product->updatedBy->admin_username : '-' }}</td></tr>
                                <tr><th>Updated Date</th><td>{{ $product->updated_date ? date('d-m-Y H:i', strtotime($product->updated_date)) : '-' }}</td></tr>
                            </tbody>
                        </table>

                        <h5>Gallery images</h5>
                        <div class="row mb-3">
                            @for ($slot = 1; $slot <= 4; $slot++)
                                @php
                                    $image = $product->{'single_image_' . $slot};
                                @endphp
                                <figure class="col-6 col-sm-3">
                                    <img src="{{ $image ? asset('storage/product/single/' . $image) : $defaultImage }}"
                                         alt="{{ $image ? 'Gallery image ' . $slot : '' }}"
                                         style="width: 90px; height: 90px; object-fit: cover; border-radius: 6px;"
                                         onerror="this.onerror=null;this.src='{{ $defaultImage }}';">
                                    <figcaption>Gallery image {{ $slot }}</figcaption>
                                </figure>
                            @endfor
                        </div>

                        <h5>Unit pricing</h5>
                        @if ($rates->isEmpty())
                            <p class="text-muted">No unit prices have been added.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="thead-light">
                                        <tr>
                                            <th scope="col">Primary UOM</th>
                                            <th scope="col">Secondary UOM</th>
                                            <th scope="col">Cost Price</th>
                                            <th scope="col">Selling Price</th>
                                            <th scope="col">Offer Percentage</th>
                                            <th scope="col">Offer Price</th>
                                            <th scope="col">Final Price</th>
                                            <th scope="col">Sold Out</th>
                                            <th scope="col">Stock Dependent</th>
                                            <th scope="col">Status</th>
                                            <th scope="col">Total Stock Added</th>
                                            <th scope="col">Current Stock</th>
                                            <th scope="col">Stock Revalue Count</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rates as $rate)
                                            <tr>
                                                <td>{{ $rate->uom?->primary_uom ?? '-' }}</td>
                                                <th scope="row">{{ ($rate->uom?->secondary_uom ?: $rate->uom?->primary_uom) ?? '-' }}</th>
                                                <td>{{ $rate->cost_price }}</td>
                                                <td>{{ $rate->selling_price }}</td>
                                                <td>{{ $rate->offer_percentage === null ? '-' : $rate->offer_percentage . '%' }}</td>
                                                <td>{{ $rate->offer_price ?? '-' }}</td>
                                                <td>{{ $rate->final_price }}</td>
                                                <td>{{ $rate->soldout_status ?? 'NO' }}</td>
                                                <td>{{ $rate->stock_dependent ?? 'NO' }}</td>
                                                <td>{{ $rate->is_active ? 'Active' : 'Inactive' }}</td>
                                                <td>{{ $rate->stock_infos_sum_stock_in_count ?? 0 }}</td>
                                                <td>{{ $rate->available_stock ?? $rate->latestStockInfo?->current_stock ?? 0 }}</td>
                                                <td>{{ $rate->stock_revalue_count ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
