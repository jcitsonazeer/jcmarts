@php($prefix = "rate_rows[{$unit->id}]")
<tr data-secondary-rate @if (!empty($savedRate)) data-saved-rate="{{ json_encode($savedRate) }}" @endif>
    <th scope="row">
        {{ $unit->secondary_uom ?: $unit->primary_uom }}
        <input type="hidden" name="{{ $prefix }}[uom_id]" value="{{ $unit->id }}">
    </th>
    @foreach (['cost_price' => 'Cost price', 'selling_price' => 'Selling price', 'offer_percentage' => 'Offer percentage', 'offer_price' => 'Offer price'] as $field => $label)
        <td>
            <input name="{{ $prefix }}[{{ $field }}]" data-price="{{ $field }}" aria-label="{{ $label }} for {{ $unit->secondary_uom ?: $unit->primary_uom }}"
                class="form-control" style="min-width: 7rem" type="number" min="0" step="0.01" value="{{ $rate[$field] ?? '' }}"
                @if ($field === 'offer_percentage') max="100" @endif
                @if ($field === 'selling_price') aria-describedby="selling-price-error-{{ $unit->id }}" @endif>
            @if ($field === 'selling_price')
                <small id="selling-price-error-{{ $unit->id }}" class="text-danger" data-selling-price-error aria-live="polite" hidden></small>
            @endif
        </td>
    @endforeach
    <td><output class="form-control bg-light" style="min-width: 7rem" aria-label="Final price for {{ $unit->secondary_uom ?: $unit->primary_uom }}"></output></td>
    @foreach ([
        'soldout_status' => ['Sold out', ['NO' => 'No', 'YES' => 'Yes']],
        'stock_dependent' => ['Stock dependent', ['NO' => 'No', 'YES' => 'Yes']],
        'is_active' => ['Status', ['1' => 'Active', '0' => 'Inactive']],
    ] as $field => [$label, $options])
        <td>
            <select name="{{ $prefix }}[{{ $field }}]" aria-label="{{ $label }} for {{ $unit->secondary_uom ?: $unit->primary_uom }}"
                @if ($field === 'stock_dependent') data-stock-dependent @endif
                class="form-control" style="min-width: 6rem">
                @foreach ($options as $value => $text)
                    <option value="{{ $value }}" @selected((string) ($rate[$field] ?? array_key_first($options)) === (string) $value)>{{ $text }}</option>
                @endforeach
            </select>
        </td>
    @endforeach
    <td>
        <input name="{{ $prefix }}[stock_in_count]" data-stock-count class="form-control" style="min-width: 7rem"
            aria-label="Add stock for {{ $unit->secondary_uom ?: $unit->primary_uom }}"
            type="number" min="1" max="2147483647" step="1" value="{{ $rate['stock_in_count'] ?? '' }}"
            @disabled(($rate['stock_dependent'] ?? 'NO') !== 'YES')>
    </td>
    <td>
        <input name="{{ $prefix }}[stock_revalue_count]" data-stock-revalue-count class="form-control" style="min-width: 7rem"
            aria-label="Stock revalue count for {{ $unit->secondary_uom ?: $unit->primary_uom }}"
            type="number" min="0" max="2147483647" step="1" value="{{ $rate['stock_revalue_count'] ?? '' }}">
    </td>
</tr>
