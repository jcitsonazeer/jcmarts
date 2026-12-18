@extends('admin.dashboard.headerfooter')

@section('content')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-12 box-margin height-card">
                    <div class="card card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="card-title">UOM Master</h4>
                            <a href="{{ route('admin.uom-masters.create') }}" class="btn btn-primary">
                                <i class="fa fa-plus"></i> Add UOM
                            </a>
                        </div>
                        <form id="bulk-delete-form" action="{{ route('admin.uom-masters.bulk-destroy') }}" method="POST" class="js-bulk-delete-form mb-2">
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

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead class="thead-dark">
                                    <tr>
                                                <th width="40"><input type="checkbox" class="js-select-all" form="bulk-delete-form" title="Select all"></th>
                                                <th>ID</th>
                                        <th>Primary UOM</th>
                                        <th>Secondary UOM</th>
                                        <th>Created By</th>
                                        <th>Created Date</th>
                                        <th width="160">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($uoms as $uom)
                                        <tr>
                                            <td><input type="checkbox" class="js-row-check" name="ids[]" value="{{ $uom->id }}" form="bulk-delete-form"></td>
                                                    <td>{{ $uoms->firstItem() + $loop->index }}</td>
                                            <td>{{ $uom->primary_uom }}</td>
                                            <td>{{ $uom->secondary_uom ?: '-' }}</td>
                                            <td>{{ $uom->createdBy ? $uom->createdBy->admin_username : '-' }}</td>
                                            <td>{{ $uom->created_date ? date('d-m-Y H:i', strtotime($uom->created_date)) : '-' }}</td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('admin.uom-masters.show', $uom->id) }}" class="btn btn-info btn-sm" title="View">
                                                        <i class="fa fa-eye"></i>
                                                    </a>
                                                    <a href="{{ route('admin.uom-masters.edit', $uom->id) }}" class="btn btn-warning btn-sm" title="Edit">
                                                        <i class="fa fa-edit"></i>
                                                    </a>
                                                    <form action="{{ route('admin.uom-masters.destroy', $uom->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm" title="Delete"
                                                                onclick="return confirm('Are you sure you want to delete this UOM?')">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center">No UOM records found</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($uoms->hasPages())
                            <div class="mt-3 d-flex justify-content-center">
                                {{ $uoms->links('pagination::bootstrap-4') }}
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

