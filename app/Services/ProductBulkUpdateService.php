<?php

namespace App\Services;

use App\Models\RateMaster;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ProductBulkUpdateService
{
    public const HEADERS = [
        'rate_id', 'product', 'unit', 'cost', 'selling', 'discount', 'offer_amount', 'final', 'stock',
        'version', 'new_cost', 'new_selling', 'new_discount', 'new_offer_amount', 'stock_in',
    ];

    public function catalogue()
    {
        return RateMaster::with(['product.subCategory.category', 'product.brand', 'uom', 'latestStockInfo'])
            ->orderBy('product_id')->orderBy('id')->get()
            ->filter(fn ($rate) => $rate->product && $rate->uom)
            ->map(fn ($rate) => $this->details($rate) + [
                'product_id' => $rate->product_id,
                'category' => $rate->product->subCategory?->category?->category_name,
                'subcategory' => $rate->product->subCategory?->sub_category_name,
                'brand' => $rate->product->brand?->brand_name,
            ]);
    }

    private function details(RateMaster $rate): array
    {
        $stock = $rate->available_stock ?? $rate->latestStockInfo?->current_stock ?? 0;
        $row = [
            'rate_id' => $rate->id,
            'product' => trim($rate->product->product_name),
            'unit' => trim($rate->uom->secondary_uom.' '.$rate->uom->primary_uom),
            'cost' => $rate->cost_price,
            'selling' => $rate->selling_price,
            'discount' => $rate->offer_percentage ?? '0.00',
            'offer_amount' => $rate->offer_price ?? '0.00',
            'final' => $rate->final_price,
            'stock' => $rate->stock_dependent === 'YES' ? (int) $stock : '-',
        ];
        // Include the last movement even if stock has returned to the same balance.
        $row['version'] = hash('sha256', serialize([
            $row, $rate->product_id, $rate->uom_id, $rate->offer_price,
            $rate->latestStockInfo?->id, $rate->is_active,
        ]));

        return $row;
    }

    public function review(array $rows, bool $lock = false): array
    {
        $errors = [];
        $pending = [];
        $seen = [];
        foreach ($rows as $index => $row) {
            $line = $row['_row_number'] ?? $index + 1;
            $values = [];
            foreach (['new_cost', 'new_selling', 'new_discount', 'new_offer_amount', 'stock_in'] as $field) {
                if (!blank($row[$field] ?? null)) {
                    $values[$field] = $row[$field];
                }
            }
            $id = $row['rate_id'] ?? '';
            if (!is_numeric($id) || !ctype_digit((string) $id) || isset($seen[(int) $id])) {
                $errors[] = "Row $line has a missing, invalid or duplicate rate ID.";
                continue;
            }
            $seen[(int) $id] = true;
            if (!$values) {
                continue;
            }

            $priceRules = ['numeric', 'decimal:0,2', 'min:0'];
            $validator = Validator::make($values, [
                'new_cost' => $priceRules,
                'new_selling' => $priceRules,
                'new_discount' => [...$priceRules, 'max:100'],
                'new_offer_amount' => $priceRules,
                'stock_in' => 'integer|min:1|max:2147483647',
            ]);
            if ($validator->fails()) {
                $errors[] = "Row $line (rate $id) ".implode(' ', $validator->errors()->all());
                continue;
            }
            $pending[(int) $id] = $row;
        }

        $query = RateMaster::with(['product', 'uom', 'latestStockInfo'])
            ->whereIn('id', array_keys($pending))->orderBy('id');
        if ($lock) {
            $query->lockForUpdate();
        }
        $rates = $query->get()->keyBy('id');
        $changes = [];
        foreach ($pending as $id => $row) {
            $rate = $rates->get($id);
            if (!$rate?->product || !$rate->uom) {
                $errors[] = "Rate $id or its product or unit is missing.";
                continue;
            }
            $old = $this->details($rate);
            $matches = ($row['version'] ?? '') === $old['version'];
            foreach (['product', 'unit'] as $field) {
                $label = $old[$field];
                // CSV exports prefix formula-like labels with an apostrophe.
                $escaped = preg_match('/^[=+@-]/', $label) ? "'".$label : $label;
                if (!in_array($row[$field] ?? null, [$label, $escaped], true)) {
                    $matches = false;
                }
            }
            foreach (['cost', 'selling', 'discount', 'final', 'stock'] as $field) {
                $reference = $row[$field] ?? '';
                if ($field === 'stock' && $reference === "'-") {
                    $reference = '-';
                }
                if ((string) $reference != (string) $old[$field]) {
                    $matches = false;
                }
            }
            if (isset($row['offer_amount']) && $row['offer_amount'] != $old['offer_amount']) {
                $matches = false;
            }
            if (!$matches) {
                $errors[] = "Rate $id has changed or does not match. Reload or download a fresh file.";
                continue;
            }
            $new = $old;
            foreach (['cost', 'selling', 'discount'] as $field) {
                if (!blank($row['new_'.$field] ?? null)) {
                    $new[$field] = number_format((float) $row['new_'.$field], 2, '.', '');
                }
            }
            $hasAmount = !blank($row['new_offer_amount'] ?? null);
            if ($hasAmount) {
                $amount = (float) $row['new_offer_amount'];
                if ($amount > $new['selling']) {
                    $errors[] = "Rate $id offer amount exceeds selling price.";
                    continue;
                }
                if (!blank($row['new_discount'] ?? null)) {
                    if (round($new['selling'] * $new['discount'] / 100, 2) != $amount) {
                        $errors[] = "Rate $id offer percentage and amount disagree. Fill just one or correct both.";
                        continue;
                    }
                } elseif ($amount != $old['offer_amount'] || $new['selling'] != $old['selling']) {
                    $percentage = $new['selling'] > 0 ? $amount * 100 / $new['selling'] : 0;
                    $new['discount'] = number_format($percentage, 2, '.', '');
                }
                $new['offer_amount'] = number_format($amount, 2, '.', '');
            }
            $add = (int) ($row['stock_in'] ?? 0);
            $priceChanged = $old != $new;
            if (!$priceChanged && !$add) {
                continue;
            }
            if ($priceChanged && $new['cost'] > $new['selling']) {
                $errors[] = "Rate $id selling price must cover cost.";
                continue;
            }
            if ($add && ($old['stock'] === '-' || $old['stock'] + $add > 2147483647)) {
                $errors[] = "Rate $id cannot accept this stock addition.";
                continue;
            }
            if ($add) {
                $new['stock'] += $add;
            }
            $offer = $rate->offer_price;
            if ($priceChanged) {
                if ($hasAmount) {
                    $offer = $new['offer_amount'];
                } elseif ($new['selling'] != $old['selling'] || $new['discount'] != $old['discount']) {
                    $offer = null;
                }
                $amount = $offer ?? round($new['selling'] * $new['discount'] / 100, 2);
                $new['offer_amount'] = number_format($amount, 2, '.', '');
                $new['final'] = number_format(max(0, $new['selling'] - $amount), 2, '.', '');
            }
            $changes[] = compact('rate', 'old', 'new', 'offer', 'priceChanged', 'add', 'row');
        }
        if ($errors || !$changes) {
            throw ValidationException::withMessages(['rows' => $errors ?: ['Enter at least one change.']]);
        }

        return $changes;
    }

    public function save(array $rows, int $adminId): int
    {
        return DB::transaction(function () use ($rows, $adminId) {
            $changes = $this->review($rows, true);
            foreach ($changes as $change) {
                $rate = $change['rate'];
                $new = $change['new'];
                if ($change['priceChanged']) {
                    app(RateMasterService::class)->update($rate->id, [
                        'product_id' => $rate->product_id,
                        'uom_id' => $rate->uom_id,
                        'is_active' => $rate->is_active,
                        'cost_price' => $new['cost'],
                        'selling_price' => $new['selling'],
                        'offer_percentage' => $new['discount'],
                        'offer_price' => $change['offer'],
                    ], $adminId);
                }
                if ($change['add']) {
                    app(StockInfoService::class)->createStockIn($rate->id, $change['add'], $adminId);
                }
            }

            return count($changes);
        });
    }
}
