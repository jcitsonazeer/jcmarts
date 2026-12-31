@extends('admin.dashboard.headerfooter')

@section('content')
<div class="main-panel">
<div class="content-wrapper">
<div class="card card-body" id="bulk-edit">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="card-title mb-0">Bulk Price &amp; Stock Update</h4>
        <a href="{{ route('admin.products.index') }}">Back to Products</a>
    </div>
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $message)
                <div>{{ $message }}</div>
            @endforeach
            <button type="button" class="btn btn-outline-danger btn-sm mt-2" id="error-report">Download errors</button>
        </div>
    @endif
    <label for="search-rate"><strong>1. Find products</strong></label>
    <input class="form-control" type="search" id="search-rate" placeholder="Search by product name or rate ID" autocomplete="off">
    <div id="matches" class="list-group mb-3" style="max-height:260px; overflow:auto" aria-live="polite"></div>

    <form action="{{ route('admin.products.bulk-update.export') }}" method="post" id="export-form" class="d-flex align-items-center flex-wrap mb-2">
        @csrf
        <input type="hidden" name="ids" id="export-ids">
        <strong class="mr-auto">2. Selected products</strong>
        <button class="btn btn-outline-secondary mr-2" type="button" id="clear-selection">Clear list</button>
        <button class="btn btn-success" id="export-rates" disabled>Export Excel</button>
    </form>
    <p>Add a product to include all its units. Remove any units you do not need. Excel exports saved values only.</p>
    <div class="table-responsive" style="max-height:60vh">
        <table class="table table-sm table-bordered" id="rate-grid">
            <thead style="position:sticky;top:0;background:#f1f5fa;z-index:1">
                <tr>
                    <th>Product / ID</th><th>Unit</th><th>Cost (Rs)</th><th>Selling (Rs)</th>
                    <th>Discount %</th><th>Final (Rs)</th><th>Current stock</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($rates as $rate)
                <tr hidden data-rate="{{ json_encode($rate) }}">
                    <td>{{ $rate['product'] }}<br><small>#{{ $rate['rate_id'] }}</small></td>
                    <td>{{ $rate['unit'] }}</td>
                    <td>{{ $rate['cost'] }}</td>
                    <td>{{ $rate['selling'] }}</td>
                    <td>{{ $rate['discount'] }}</td>
                    <td>{{ $rate['final'] }}</td>
                    <td>{{ $rate['stock'] === '-' ? 'Untracked' : $rate['stock'] }}</td>
                    <td>
                        <button type="button" class="btn btn-outline-danger btn-sm remove-unit">Remove</button>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p id="rate-count" class="mt-3" aria-live="polite"></p>
    <hr>
    <h5>3. Import edited Excel file</h5>
    <p>Fill only the last five columns. Discount is a percentage (enter 10 for 10%). Offer amount is the discount in rupees. Enter either one or matching values for both. Stock In adds units to tracked stock. Leave other cells blank to keep their values.</p>
    <form action="{{ route('admin.products.bulk-update.preview') }}" method="post" enctype="multipart/form-data" id="sheet-form">
        @csrf
        <input type="file" name="sheet" accept=".csv,.xlsx" required aria-label="Rate spreadsheet">
        <button class="btn btn-primary">Import &amp; preview</button>
        <small>First sheet only, plain values, up to 2 MB. You can import a saved file without selecting products again.</small>
    </form>
</div>
</div>
</div>
<script>
(function () {
    const find = id => document.getElementById(id);
    const rows = Array.from(document.querySelectorAll('#rate-grid tbody tr'));
    const selected = new Set();
    const products = new Map();
    const selectionKey = 'bulk-rates-' + @json(session('admin_id'));

    @if (session('success'))
        sessionStorage.removeItem(selectionKey);
    @endif

    function download(name, text) {
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob(['\uFEFF', text], {type: 'text/plain;charset=utf-8'}));
        link.download = name;
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    }

    if (find('error-report')) {
        find('error-report').onclick = () => download('rate-errors.txt', @json($errors->all()).join('\r\n'));
    }

    function showMatches() {
        const term = find('search-rate').value.trim().toLowerCase();
        const results = find('matches');
        results.replaceChildren();
        if (!term) return;
        products.forEach(units => {
            const name = units[0].product;
            if (!name.toLowerCase().includes(term) && !units.some(unit => String(unit.rate_id) === term)) return;
            const item = document.createElement('div');
            item.className = 'list-group-item d-flex justify-content-between align-items-center';
            const label = document.createElement('span');
            label.textContent = name + ' - ' + units.map(unit => unit.unit).join(', ');
            const button = document.createElement('button');
            button.className = 'btn btn-primary btn-sm';
            button.disabled = units.every(unit => selected.has(unit.rate_id));
            button.textContent = button.disabled ? 'Added' : 'Add';
            button.onclick = () => {
                units.forEach(unit => selected.add(unit.rate_id));
                refresh();
                showMatches();
                find('search-rate').select();
            };
            item.append(label, button);
            results.append(item);
        });
        if (!results.children.length) results.textContent = 'No matching products.';
    }

    function refresh() {
        rows.forEach(row => {
            row.hidden = !selected.has(row.rate.rate_id);
        });
        find('rate-count').textContent = selected.size + (selected.size === 1 ? ' unit selected.' : ' units selected.');
        find('export-rates').disabled = !selected.size;
        find('clear-selection').disabled = !selected.size;
        find('export-ids').value = Array.from(selected).join(',');
        if (selected.size) {
            sessionStorage.setItem(selectionKey, JSON.stringify(Array.from(selected)));
        } else {
            sessionStorage.removeItem(selectionKey);
        }
    }

    rows.forEach(row => {
        row.rate = JSON.parse(row.dataset.rate);
        const rate = row.rate;
        if (!products.has(rate.product_id)) products.set(rate.product_id, []);
        products.get(rate.product_id).push(rate);
        row.querySelector('.remove-unit').onclick = () => {
            selected.delete(rate.rate_id);
            refresh();
            showMatches();
        };
    });
    find('clear-selection').onclick = () => {
        selected.clear();
        refresh();
        showMatches();
    };
    find('search-rate').oninput = showMatches;

    function restoreSelection() {
        const stored = JSON.parse(sessionStorage.getItem(selectionKey) || '[]');
        selected.clear();
        rows.forEach(row => {
            if (stored.includes(row.rate.rate_id)) selected.add(row.rate.rate_id);
        });
        refresh();
        showMatches();
    }

    restoreSelection();
    window.addEventListener('pageshow', event => {
        if (event.persisted) restoreSelection();
    });
})();
</script>
@endsection
