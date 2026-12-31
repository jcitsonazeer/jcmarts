<?php

namespace App\Http\Controllers;

use App\Services\ProductBulkUpdateService;
use App\Services\ProductRateWorkbook;
use App\Services\ProductBulkUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductBulkUpdateController extends Controller
{
    public function __construct(private ProductBulkUpdateService $service)
    {
    }

    public function index()
    {
        return view('admin.products.bulk_update', [
            'rates' => $this->service->catalogue(),
        ]);
    }

    public function export(Request $request, ProductRateWorkbook $workbook)
    {
        $request->validate(['ids' => 'required|string|regex:/^[0-9]+(,[0-9]+)*$/']);
        $ids = explode(',', $request->ids);
        $rates = $this->service->catalogue()->whereIn('rate_id', $ids);
        if ($rates->count() !== count($ids)) {
            return back()->withErrors('Some selected units changed. Refresh your selection.');
        }

        return response()->download($workbook->create($rates), 'product-rates.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function preview(Request $request, ProductBulkUploadService $reader)
    {
        $request->validate([
            'sheet' => 'nullable|file|extensions:csv,xlsx|max:2048',
            'edits' => 'required_without:sheet|nullable|json',
        ]);
        $file = $request->file('sheet');
        if ($file) {
            try {
                $data = $reader->parseFile($file->getRealPath(), $file->getClientOriginalExtension());
            } catch (\Throwable $error) {
                return back()->withErrors('Cannot read this spreadsheet. Use the exported Excel workbook.');
            }
            // Support CSV files downloaded before offer amounts were added.
            $legacy = array_values(array_diff(ProductBulkUpdateService::HEADERS, ['offer_amount', 'new_offer_amount']));
            if ($data['header'] !== $legacy && $data['header'] !== ProductBulkUpdateService::HEADERS) {
                return back()->withErrors('Keep the original column headings and order.');
            }
            $rows = $data['rows'];
        } else {
            $rows = json_decode($request->edits, true);
        }
        if (!is_array($rows) || !array_is_list($rows)) {
            return back()->withErrors('Invalid edit list.');
        }
        foreach ($rows as $row) {
            if (!is_array($row) || array_filter($row, 'is_array')) {
                return back()->withErrors('Invalid edit row.');
            }
        }

        $changes = $this->service->review($rows);
        $token = (string) Str::uuid();
        Cache::store('file')->put($this->key($token), array_column($changes, 'row'), now()->addMinutes(15));

        return view('admin.products.bulk_update_preview', compact('changes', 'token'));
    }

    private function key(string $token): string
    {
        return 'rate-update:'.session('admin_id').':'.session()->token().':'.$token;
    }

    public function commit(Request $request)
    {
        $request->validate(['token' => 'required|uuid', 'confirm' => 'accepted']);
        $cache = Cache::store('file');
        $key = $this->key($request->token);
        $rows = $cache->pull($key);
        $page = redirect()->route('admin.products.bulk-update.index');
        if (!$rows) {
            return $page->withErrors('Preview expired or already submitted. Review the current rates again.');
        }

        try {
            $count = $this->service->save($rows, session('admin_id'));
        } catch (ValidationException $error) {
            return $page->withErrors($error->errors());
        } catch (\Throwable $error) {
            report($error);
            return $page->withErrors('The batch could not be saved. All changes were rolled back.');
        }

        return $page->with('success', "Updated $count product unit(s).");
    }
}
