@php
    $firstError = array_key_first($errors->getMessages()) ?? '';
    $initialPanel = match (true) {
        str_starts_with($firstError, 'rate_rows') => 'pricing',
        $firstError === 'product_image', str_starts_with($firstError, 'single_image_') => 'images',
        default => 'details',
    };
@endphp
<div class="nav nav-tabs mb-3" data-product-tabs data-initial-panel="{{ $initialPanel }}" role="tablist" aria-label="Product form sections" hidden>
    @foreach (['details' => 'Product details', 'images' => 'Images', 'pricing' => 'Unit pricing'] as $panel => $label)
        <button type="button" id="product-tab-{{ $panel }}" class="nav-link" role="tab"
            aria-controls="product-panel-{{ $panel }}">{{ $label }}</button>
    @endforeach
</div>
