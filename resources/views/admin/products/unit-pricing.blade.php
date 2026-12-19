<section class="border-top pt-3 mb-4" aria-labelledby="unit-pricing-title">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h5 id="unit-pricing-title" class="mb-0">Unit pricing</h5>
        <button type="button" id="add-product-rate" class="btn btn-outline-primary btn-sm">Add unit price</button>
    </div>
    @php
        $unitGroups = $units->filter(fn ($unit) => filled($unit->primary_uom))->groupBy('primary_uom');
        $previousRates = collect((array) old('rate_rows', []))->filter(fn ($rate) => is_array($rate) && is_scalar($rate['uom_id'] ?? null))->keyBy('uom_id');
        $initialPrimary = $unitGroups->search(fn ($group) => $group->contains(fn ($unit) => isset($savedRates[$unit->id])));
    @endphp
    <div id="product-rate-editor" data-initial-primary="{{ $initialPrimary }}" @if ($initialPrimary === false && !old('primary_uom') && $previousRates->isEmpty()) hidden @endif>
        <div class="form-row align-items-end mb-3">
            <div class="col-md-6">
                <label for="product-primary-uom">Primary UOM <span class="text-danger">*</span></label>
                <select id="product-primary-uom" name="primary_uom" class="form-control">
                    <option value="">Select Primary UOM</option>
                    @foreach ($unitGroups->keys() as $primary)
                        <option value="{{ $primary }}" @selected((string) old('primary_uom', $initialPrimary) === (string) $primary)>{{ $primary }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto mt-2">
                <button type="button" id="remove-product-rate" class="btn btn-outline-danger">{{ isset($savedRates) ? 'Reset Unit Price Changes' : 'Remove Unit Price' }}</button>
            </div>
        </div>
        <p class="text-muted">Fill in cost and selling prices for the units you want to add. Entries are kept when you switch primary units.</p>
        <p class="text-muted">Set Stock Dependent to Yes to add stock for that unit. Leave Add Stock blank to skip adding stock.</p>
        <p id="product-rate-prompt" class="text-muted" role="status">Select Primary UOM to load secondary rows.</p>
        @foreach ($unitGroups as $primary => $secondaryUnits)
            <div data-primary-unit="{{ $primary }}" hidden>
                <h6>Secondary UOM Rates</h6>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="thead-light">
                            <tr>
                                @foreach (['Secondary UOM', 'Cost Price', 'Selling Price', 'Offer Percentage', 'Offer Price', 'Final Price', 'Sold Out', 'Stock Dependent', 'Status', 'Add Stock', 'Stock Revalue Count (optional)'] as $heading)
                                    <th scope="col">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($secondaryUnits->sortBy('secondary_uom') as $unit)
                                @php($savedRate = $savedRates[$unit->id] ?? [])
                                @include('admin.products.rate-row', ['rate' => array_replace($savedRate, $previousRates->get($unit->id, [])), 'savedRate' => $savedRate])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
</section>
