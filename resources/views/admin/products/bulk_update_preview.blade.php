@extends('admin.dashboard.headerfooter')

@section('content')
<div class="main-panel">
<div class="content-wrapper">
<div class="card card-body">
    <h4 class="card-title">Review price &amp; stock changes</h4>
    <p>{{ count($changes) }} product units &middot;
        {{ collect($changes)->where('priceChanged', true)->count() }} price edits &middot;
        {{ collect($changes)->sum('add') }} units received.
        Only changed rows are shown. This preview expires in 15 minutes.</p>
    <div class="table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr><th>Product / ID</th><th>Unit</th><th>Cost</th><th>Selling</th><th>Discount %</th><th>Offer amount</th><th>Final (Rs)</th><th>Stock</th></tr>
            </thead>
            <tbody>
            @foreach ($changes as $change)
                <tr>
                    <td>{{ $change['old']['product'] }} #{{ $change['old']['rate_id'] }}</td>
                    <td>{{ $change['old']['unit'] }}</td>
                    @foreach (['cost','selling','discount','offer_amount','final','stock'] as $field)
                        <td class="{{ $change['old'][$field] != $change['new'][$field] ? 'table-warning' : '' }}">
                            {{ $change['old'][$field] }}
                            @if ($change['old'][$field] != $change['new'][$field])
                                &rarr; <strong>{{ $change['new'][$field] }}</strong>
                            @endif
                            @if ($field === 'stock' && $change['add'])
                                (+{{ $change['add'] }})
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <form method="post" action="{{ route('admin.products.bulk-update.commit') }}" onsubmit="this.querySelector('button').disabled=true">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="d-block my-3"><input type="checkbox" name="confirm" value="1" required> I have reviewed these prices and stock additions.</label>
        <a href="{{ route('admin.products.bulk-update.index') }}" class="btn btn-outline-secondary">Cancel</a>
        <button class="btn btn-primary">Confirm and save</button>
    </form>
</div>
</div>
</div>
@endsection
