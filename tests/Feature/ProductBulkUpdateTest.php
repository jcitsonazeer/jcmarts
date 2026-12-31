<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminAuth;
use App\Services\ProductBulkUpdateService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductBulkUpdateTest extends TestCase
{
    private string $url = '/admin/products/bulk-update';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->withoutMiddleware(AdminAuth::class)->withSession(['admin_id' => 5]);
        config(['cache.stores.file' => ['driver' => 'array']]);
        DB::unprepared("
            CREATE TABLE products (id INTEGER PRIMARY KEY, product_name TEXT);
            CREATE TABLE uom_master (id INTEGER PRIMARY KEY, primary_uom TEXT, secondary_uom TEXT);
            CREATE TABLE rate_master (id INTEGER PRIMARY KEY, product_id INTEGER, uom_id INTEGER,
                cost_price REAL, selling_price REAL, offer_percentage REAL, offer_price REAL, final_price REAL,
                stock_dependent TEXT, available_stock INTEGER, is_active INTEGER, soldout_status TEXT,
                updated_date TEXT, updated_by_id INTEGER);
            CREATE TABLE stock_info (id INTEGER PRIMARY KEY, rate_master_id INTEGER, stock_in_count INTEGER,
                current_stock INTEGER, sale_quantity INTEGER, sale_order_id INTEGER, is_active INTEGER,
                created_date TEXT, created_by_id INTEGER);
            INSERT INTO products VALUES (1, 'Rice');
            INSERT INTO uom_master VALUES (1, 'kg', '1'), (2, 'kg', '2');
            INSERT INTO rate_master VALUES
                (1,1,1,50,100,10,10,90,'YES',0,0,'YES',NULL,NULL),
                (2,1,2,70,150,0,0,150,'NO',NULL,1,'NO',NULL,NULL);
        ");
    }

    public function test_grid_preview_and_single_confirmation(): void
    {
        $this->withoutExceptionHandling();
        $this->get($this->url)->assertOk()->assertSee('Rice');
        $row = app(ProductBulkUpdateService::class)->catalogue()->first();
        $row['new_selling'] = '120';
        $row['stock_in'] = '5';
        $response = $this->post($this->url.'/preview', ['edits' => json_encode([$row])]);
        $response->assertOk()->assertSee('108.00');
        $this->assertDatabaseCount('stock_info', 0);
        $form = ['token' => $response->viewData('token'), 'confirm' => 1];
        $this->post($this->url.'/commit', $form)->assertSessionHas('success');
        $this->post($this->url.'/commit', $form)->assertSessionHasErrors();
        $this->assertDatabaseCount('stock_info', 1);
        $this->assertDatabaseHas('rate_master', ['id' => 1, 'final_price' => 108, 'available_stock' => 5,
            'is_active' => 0, 'soldout_status' => 'NO']);
        $this->assertDatabaseHas('rate_master', ['id' => 2, 'selling_price' => 150, 'updated_by_id' => null]);
    }

    public function test_csv_stale_preview_is_rejected(): void
    {
        $row = app(ProductBulkUpdateService::class)->catalogue()->first();
        $csv = implode(',', ProductBulkUpdateService::HEADERS)."\n".
            "1,Rice,1 kg,50,100,10,10,90,0,{$row['version']},,110,,,3";
        $file = UploadedFile::fake()->createWithContent('rates.csv', $csv);
        $response = $this->post($this->url.'/preview', ['sheet' => $file])->assertOk();
        DB::table('rate_master')->where('id', 1)->update(['available_stock' => 2]);
        $this->post($this->url.'/commit', [
            'token' => $response->viewData('token'), 'confirm' => 1,
        ])->assertSessionHasErrors();
        $this->assertDatabaseCount('stock_info', 0);
        $this->assertDatabaseHas('rate_master', ['id' => 1, 'selling_price' => 100]);
    }

    public function test_xlsx_cost_edit_preserves_fixed_offer(): void
    {
        DB::table('rate_master')->where('id', 1)->update(['offer_price' => 8, 'final_price' => 92]);
        $row = app(ProductBulkUpdateService::class)->catalogue()->first();
        $row['new_cost'] = 58;
        $xml = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ([1, 2] as $line) {
            $xml .= '<row r="'.$line.'">';
            foreach (ProductBulkUpdateService::HEADERS as $index => $field) {
                $ref = chr(65 + $index).$line;
                $value = $line === 1 ? $field : ($row[$field] ?? '');
                $xml .= '<c r="'.$ref.'" t="inlineStr"><is><t>'.$value.'</t></is></c>';
            }
            $xml .= '</row>';
        }
        $path = tempnam(sys_get_temp_dir(), 'rates');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml.'</sheetData></worksheet>');
        $zip->close();
        $file = UploadedFile::fake()->createWithContent('rates.xlsx', file_get_contents($path));
        unlink($path);
        $response = $this->post($this->url.'/preview', ['sheet' => $file])->assertOk();
        $this->post($this->url.'/commit', [
            'token' => $response->viewData('token'), 'confirm' => 1,
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('rate_master', ['id' => 1, 'cost_price' => 58, 'offer_price' => 8, 'final_price' => 92]);
    }

    public function test_stock_failure_rolls_back_price(): void
    {
        $row = app(ProductBulkUpdateService::class)->catalogue()->first();
        $row['new_cost'] = 60;
        $row['stock_in'] = 1;
        $this->mock(\App\Services\StockInfoService::class)
            ->shouldReceive('createStockIn')->once()->andThrow(new \RuntimeException('Stock error'));
        try {
            app(ProductBulkUpdateService::class)->save([$row], 5);
            $this->fail('Expected a stock error');
        } catch (\RuntimeException $error) {
            $this->assertSame('Stock error', $error->getMessage());
        }
        $this->assertDatabaseHas('rate_master', ['id' => 1, 'cost_price' => 50]);
    }

    public function test_selected_excel_export_and_offer_amount_import(): void
    {
        $response = $this->post($this->url.'/export', ['ids' => '1']);
        $response->assertDownload('product-rates.xlsx');
        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive();
        $zip->open($path);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('Rice', $sheet);
        $this->assertStringNotContainsString('2 kg', $sheet);
        $sheet = str_replace('<c r="N2" t="inlineStr"><is><t></t></is></c>', '<c r="N2"><v>15</v></c>', $sheet);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();
        $file = UploadedFile::fake()->createWithContent('edited.xlsx', file_get_contents($path));
        unlink($path);
        $preview = $this->post($this->url.'/preview', ['sheet' => $file]);
        $preview->assertOk()->assertSee('15.00')->assertSee('85.00');
        $this->assertDatabaseHas('rate_master', ['id' => 1, 'offer_price' => 10]);
        $this->post($this->url.'/commit', [
            'token' => $preview->viewData('token'), 'confirm' => 1,
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('rate_master', [
            'id' => 1, 'offer_price' => 15, 'offer_percentage' => 15, 'final_price' => 85,
        ]);
    }

    public function test_conflicting_offer_fields_are_rejected(): void
    {
        $row = app(ProductBulkUpdateService::class)->catalogue()->first();
        $row['new_offer_amount'] = 20;
        $row['new_discount'] = 5;
        $this->post($this->url.'/preview', ['edits' => json_encode([$row])])->assertSessionHasErrors('rows');
    }

    public function test_invalid_rows_block_preview(): void
    {
        [$first, $second] = app(ProductBulkUpdateService::class)->catalogue()->values()->all();
        $first['new_selling'] = '0';
        $second['stock_in'] = 1;
        foreach ([[$first], [$second], [$first, $first]] as $rows) {
            $this->post($this->url.'/preview', ['edits' => json_encode($rows)])->assertSessionHasErrors('rows');
        }
    }
}
