@extends('admin.dashboard.headerfooter')

@section('content')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-12 box-margin height-card">
                    <div class="card card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="card-title">Rate Master</h4>
                            <a href="{{ route('admin.rate-masters.create') }}" class="btn btn-primary">
                                <i class="fa fa-plus"></i> Add Rate
                            </a>
                        </div>
                        <form id="bulk-delete-form" action="{{ route('admin.rate-masters.bulk-destroy') }}" method="POST" class="js-bulk-delete-form mb-2">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-sm js-bulk-delete-btn" disabled>
                                <i class="fa fa-trash"></i> Delete Selected (<span class="js-selected-count">0</span>)
                            </button>
                        </form>

                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        <form method="GET" action="{{ route('admin.rate-masters.index') }}" class="mb-3 js-auto-search-form">
                            <div class="form-group row align-items-end mb-0">
                                <div class="col-md-6">
                                    <label>Filter Rate</label>
                                    <input type="text" name="search" class="form-control js-auto-search-input" value="{{ $search ?? '' }}" placeholder="Search product or UOM" autocomplete="off">
                                </div>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead class="thead-dark">
                                    <tr>
                                                <th width="40"><input type="checkbox" class="js-select-all" form="bulk-delete-form" title="Select all"></th>
                                                <th>ID</th>
                                        <th>Product</th>
                                        <th>UOM</th>
                                        <th>Cost Price</th>
                                        <th>Selling Price</th>
                                        <th>Offer %</th>
                                        <th>Final Price</th>
                                        <th>Stock Revalue Count</th>
                                        <th>Stock</th>
                                        <th>Sold Out</th>
                                        <th>Stock Dependent</th>
                                        <th>Status</th>
                                        <th width="160">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($rates as $rate)
                                        <tr>
											   <td><input type="checkbox" class="js-row-check" name="ids[]" value="{{ $rate->id }}" form="bulk-delete-form"></td>
                                                    <td>{{ $rates->firstItem() + $loop->index }}</td>
                                            <td>{{ $rate->product ? $rate->product->product_name : '-' }}</td>
                                            <td>
                                                @if($rate->uom)
                                                    {{ $rate->uom->primary_uom }} - {{ $rate->uom->secondary_uom }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>{{ $rate->cost_price }}</td>
                                            <td>{{ $rate->selling_price }}</td>
                                            <td>{{ $rate->offer_percentage }}</td>
                                            <td>{{ $rate->final_price }}</td>
                                            <td>{{ $rate->stock_revalue_count ?? 'â€”' }}</td>
                                            <td>{{ $rate->latestStockInfo ? $rate->latestStockInfo->current_stock : 0 }}</td>
                                            <td>{{ $rate->soldout_status ?? 'NO' }}</td>
                                            <td>{{ $rate->stock_dependent ?? 'NO' }}</td>
                                            <td>
                                                @if($rate->is_active)
                                                    <span class="badge badge-success">Active</span>
                                                @else
                                                    <span class="badge badge-danger">Inactive</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('admin.rate-masters.show', $rate->id) }}" class="btn btn-info btn-sm" title="View">
                                                        <i class="fa fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('admin.rate-masters.edit', $rate->id) }}" class="btn btn-warning btn-sm" title="Edit">
                                                        <i class="fa fa-edit"></i>
                                                    </a>
                                                    <form action="{{ route('admin.rate-masters.destroy', $rate->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm" title="Delete"
                                                                onclick="return confirm('Are you sure you want to delete this rate?')">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="14" class="text-center">No rates found</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($rates->hasPages())
                            <div class="mt-3 d-flex justify-content-center">
                                {{ $rates->links('pagination::bootstrap-4') }}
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

