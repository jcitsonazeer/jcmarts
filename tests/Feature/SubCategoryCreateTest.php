<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminAuth;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubCategoryCreateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->withoutMiddleware(AdminAuth::class)->withSession(['admin_id' => 5]);
        Storage::fake('public');
        DB::unprepared("
            CREATE TABLE category (id INTEGER PRIMARY KEY, category_name TEXT);
            INSERT INTO category VALUES (1, 'Food');
            CREATE TABLE sub_category (id INTEGER PRIMARY KEY, category_id INTEGER,
                sub_category_name TEXT, sub_category_image TEXT, created_by_id INTEGER, created_date TEXT);
        ");
    }

    public function test_multiple_names_keep_their_images_after_removing_a_row(): void
    {
        $this->get('/admin/sub-categories/create')->assertOk()->assertSee('Add More');
        $this->post('/admin/sub-categories', [
            'category_id' => 1,
            'sub_category_name' => [0 => 'rice', 2 => 'beans'],
            'sub_category_image' => [2 => UploadedFile::fake()->image('beans.png')],
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/sub-categories');

        $this->assertDatabaseHas('sub_category', [
            'category_id' => 1, 'sub_category_name' => 'Rice', 'sub_category_image' => null,
        ]);
        $beans = DB::table('sub_category')->where('sub_category_name', 'Beans')->first();
        $this->assertEquals(1, $beans->category_id);
        Storage::disk('public')->assertExists('sub_category/'.$beans->sub_category_image);
    }

    public function test_duplicate_names_prevent_the_whole_batch(): void
    {
        $this->post('/admin/sub-categories', [
            'category_id' => 1,
            'sub_category_name' => ['rice', ' Rice '],
        ])->assertSessionHasErrors('sub_category_name.1');
        $this->assertDatabaseCount('sub_category', 0);
    }

    public function test_original_single_name_form_still_works(): void
    {
        $this->post('/admin/sub-categories', [
            'category_id' => 1, 'sub_category_name' => 'rice',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sub_category', ['sub_category_name' => 'Rice']);
    }
}
