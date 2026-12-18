@extends('admin.dashboard.headerfooter')

@section('content')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-12 box-margin height-card">
                    <div class="card card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="card-title">Offer Products</h4>
                            <a href="{{ route('admin.offer-products.create') }}" class="btn btn-primary">
                                <i class="fa fa-plus"></i> Add Offer Product
                            </a>
                        </div>
                        <form id="bulk-delete-form" action="{{ route('admin.offer-products.bulk-destroy') }}" method="POST" class="js-bulk-delete-form mb-2">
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

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ session('error') }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        <form method="GET" action="{{ route('admin.offer-products.index') }}" class="mb-3 js-auto-search-form">
                            <div class="form-group row align-items-end mb-0">
                                <div class="col-md-6">
                                    <label>Filter Offer Product</label>
                                    <input type="text" name="search" class="form-control js-auto-search-input" value="{{ $search ?? '' }}" placeholder="Search offer or product name" autocomplete="off">
                                </div>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead class="thead-dark">
                                    <tr>
                                                <th width="40"><input type="checkbox" class="js-select-all" form="bulk-delete-form" title="Select all"></th>
                                                <th>ID</th>
                                        <th>Offer Name</th>
                                        <th>Product Name</th>
                                        <th>Status</th>
                                        <th>Created Date</th>
                                        <th width="170">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($offerProducts as $row)
                                        <tr>
										    <td><input type="checkbox" class="js-row-check" name="ids[]" value="{{ $row->id }}" form="bulk-delete-form"></td>
                                                    <td>{{ $offerProducts->firstItem() + $loop->index }}</td>
                                            <td>{{ $row->offer ? $row->offer->offer_name : '-' }}</td>
                                            <td>{{ $row->product ? $row->product->product_name : '-' }}</td>
                                            <td>
                                                @if($row->is_active)
                                                    <span class="badge badge-success">Active</span>
                                                @else
                                                    <span class="badge badge-secondary">Inactive</span>
                                                @endif
                                            </td>
                                            <td>{{ $row->created_date ? date('d-m-Y H:i', strtotime($row->created_date)) : '-' }}</td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('admin.offer-products.show', $row->id) }}" class="btn btn-info btn-sm" title="View">
                                                        <i class="fa fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('admin.offer-products.edit', $row->id) }}" class="btn btn-warning btn-sm" title="Edit">
                                                        <i class="fa fa-edit"></i>
                                                    </a>
                                                    <form action="{{ route('admin.offer-products.destroy', $row->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm" title="Delete"
                                                                onclick="return confirm('Are you sure you want to delete this mapping?')">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center">No offer products found</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($offerProducts->hasPages())
                            <div class="mt-3 d-flex justify-content-center">
                                {{ $offerProducts->links('pagination::bootstrap-4') }}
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

