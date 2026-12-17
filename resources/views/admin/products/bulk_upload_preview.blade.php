@extends('admin.dashboard.headerfooter')

@section('content')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-12 box-margin height-card">
                    <div class="card card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="card-title mb-0">Bulk Upload Preview</h4>
                            <a href="{{ route('admin.products.bulk-upload.index', [], false) }}" class="btn btn-secondary">
                                <i class="fa fa-arrow-left"></i> Back to Upload
                            </a>
                        </div>

                        @if (!empty($commitError))
                            <div class="alert alert-danger">{{ $commitError }}</div>
                        @endif

                        <div class="mb-3">
                            <strong>File:</strong> {{ $originalName ?? '-' }}
                            @if (!empty($zipName))
                                &nbsp; | &nbsp; <strong>Images ZIP:</strong> {{ $zipName }}
                            @else
                                &nbsp; | &nbsp; <strong>Images ZIP:</strong> Not uploaded
                            @endif
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-2"><div class="border rounded p-2 text-center"><div class="text-muted">Total Rows</div><div class="h4 mb-0">{{ $summary['total_rows'] ?? 0 }}</div></div></div>
                            <div class="col-md-2"><div class="border rounded p-2 text-center"><div class="text-muted">Products</div><div class="h4 mb-0">{{ $summary['product_count'] ?? 0 }}</div></div></div>
                            <div class="col-md-2"><div class="border rounded p-2 text-center"><div class="text-muted">Valid Rows</div><div class="h4 mb-0 text-success">{{ $summary['valid_rows'] ?? 0 }}</div></div></div>
                            <div class="col-md-2"><div class="border rounded p-2 text-center"><div class="text-muted">Error Rows</div><div class="h4 mb-0 {{ ($summary['error_rows'] ?? 0) > 0 ? 'text-danger' : 'text-success' }}">{{ $summary['error_rows'] ?? 0 }}</div></div></div>
                        </div>

                        @if (($summary['error_rows'] ?? 0) > 0)
                            <div class="alert alert-danger"><strong>Cannot proceed.</strong> Fix the errors below in your file/ZIP and re-upload. No data has been saved.</div>
                        @else
                            <div class="alert alert-success"><strong>All checks passed.</strong> No blocking errors found. You can proceed to upload this data.</div>
                        @endif

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-striped">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Status</th>
                                        <th>Product</th>
                                        <th>Category / Subcategory</th>
                                        <th>Brand</th>
                                        <th>UOM</th>
                                        <th>Cost / Sell</th>
                                        <th>Stock</th>
                                        <th>Images</th>
                                        <th>Issues</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rows as $row)
                                        <tr class="{{ $row['status'] === 'error' ? 'table-danger' : '' }}">
                                            <td>{{ $row['row_number'] }}</td>
                                            <td>
                                                @if ($row['status'] === 'error')
                                                    <span class="badge badge-danger">Error</span>
                                                @else
                                                    <span class="badge badge-success">Ready</span>
                                                @endif
                                                @if (($row['product_action'] ?? '') === 'append_rate')
                                                    <div><span class="badge badge-info mt-1">Add rate</span></div>
                                                @endif
                                            </td>
                                            <td>{{ $row['product_name'] }}</td>
                                            <td>{{ $row['category_name'] }} / {{ $row['sub_category_name'] }}</td>
                                            <td>{{ $row['brand_name'] ?: '-' }}</td>
                                            <td>{{ $row['uom_label'] ?: ($row['primary_uom'] . ' / ' . $row['secondary_uom']) }}</td>
                                            <td>{{ $row['cost_price'] }} / {{ $row['selling_price'] }}</td>
                                            <td>{{ $row['stock_dependent'] }}{{ !empty($row['stock_in_count']) ? ' / +' . $row['stock_in_count'] : '' }}</td>
                                            <td style="min-width:220px;">
                                                @php
                                                    $imgFields = ['product_image' => 'Main', 'single_image_1' => '1', 'single_image_2' => '2', 'single_image_3' => '3', 'single_image_4' => '4'];
                                                @endphp
                                                @foreach ($imgFields as $field => $label)
                                                    @php
                                                        $imgName = $row[$field] ?? '';
                                                        $previewName = $row['image_preview'][$field] ?? null;
                                                        $previewUrl = $previewName ? route('admin.products.bulk-upload.preview-image', ['token' => $token, 'name' => $previewName], false) : null;
                                                        $previewSrc = $row['image_data'][$field] ?? $previewUrl;
                                                    @endphp
                                                    @if (!empty($imgName))
                                                        <div class="mb-1">
                                                            <small class="text-muted">{{ $label }}:</small>
                                                            @if (!empty($previewSrc))
                                                                <a href="{{ $previewSrc }}" target="_blank" title="{{ $imgName }}">
                                                                    <img src="{{ $previewSrc }}" alt="{{ $label }}" style="width:40px;height:40px;object-fit:cover;border:1px solid #ccc;border-radius:4px;">
                                                                </a>
                                                            @else
                                                                <span class="text-danger small">{{ $imgName }}</span>
                                                            @endif
                                                        </div>
                                                    @endif
                                                @endforeach
                                                @if (empty($row['product_image']) && empty($row['single_image_1']) && empty($row['single_image_2']) && empty($row['single_image_3']) && empty($row['single_image_4']))
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if (!empty($row['errors']))
                                                    <ul class="mb-0 pl-3 text-danger">
                                                        @foreach ($row['errors'] as $err)
                                                            <li>{{ $err }}</li>
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    <span class="text-success">No issues</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex align-items-center mt-3">
                            @if (($summary['error_rows'] ?? 0) === 0 && ($summary['total_rows'] ?? 0) > 0)
                                <form method="POST" action="{{ route('admin.products.bulk-upload.commit', [], false) }}" class="mr-2">
                                    @csrf
                                    <input type="hidden" name="token" value="{{ $token }}">
                                    <button type="submit" class="btn btn-success" onclick="return confirm('Proceed to upload {{ $summary['total_rows'] ?? 0 }} row(s)? This will create new products/rates and save matched images.');">
                                        <i class="fa fa-check"></i> Proceed to Upload
                                    </button>
                                </form>
                            @else
                                <button class="btn btn-success mr-2" disabled>
                                    <i class="fa fa-check"></i> Proceed to Upload
                                </button>
                            @endif
                            <a href="{{ route('admin.products.bulk-upload.index', [], false) }}" class="btn btn-outline-secondary">Upload Another File</a>
                            <span class="ml-3 text-muted small">Preview is read-only. Data/images are saved only when you click "Proceed to Upload".</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
