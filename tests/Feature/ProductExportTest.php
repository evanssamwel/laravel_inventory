<?php

namespace Tests\Feature;

use App\Product;
use App\ProductCategory;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_download_a_formula_safe_products_csv()
    {
        $user = User::create([
            'name' => 'Inventory Test User',
            'email' => uniqid('inventory-test-', true).'@example.invalid',
            'password' => Hash::make('password'),
        ]);
        $category = ProductCategory::create(['name' => 'Office supplies']);
        Product::create([
            'name' => '=HYPERLINK("https://example.invalid")',
            'description' => '@inventory',
            'product_category_id' => $category->id,
            'price' => 12.50,
            'stock' => 7,
            'stock_defective' => 1,
        ]);

        $response = $this->actingAs($user)->get(route('products.export'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename=inventory-products.csv', $response->headers->get('content-disposition'));

        ob_start();
        $response->baseResponse->sendContent();
        $csv = ob_get_clean();

        $this->assertStringContainsString('Office supplies', $csv);
        $this->assertStringContainsString('\'=HYPERLINK', $csv);
        $this->assertStringContainsString('\'@inventory', $csv);
        $this->assertStringContainsString('12.50,7,1', $csv);
    }
}
