<?php

namespace Tests\Feature;

use App\Client;
use App\Product;
use App\ProductCategory;
use App\Receipt;
use App\ReceivedProduct;
use App\Sale;
use App\SoldProduct;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StockFinalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_adds_good_and_defective_stock_only_once()
    {
        $user = $this->createUser();
        $product = $this->createProduct(5);
        $receipt = Receipt::create([
            'title' => 'Stock delivery',
            'user_id' => $user->id,
        ]);
        ReceivedProduct::create([
            'receipt_id' => $receipt->id,
            'product_id' => $product->id,
            'stock' => 3,
            'stock_defective' => 2,
        ]);

        $this->actingAs($user)->get(route('receipts.finalize', $receipt))->assertRedirect();
        $product->refresh();
        $this->assertSame(8, $product->stock);
        $this->assertSame(2, $product->stock_defective);

        $this->get(route('receipts.finalize', $receipt))->assertRedirect();
        $product->refresh();
        $this->assertSame(8, $product->stock);
        $this->assertSame(2, $product->stock_defective);
    }

    public function test_sale_deducts_stock_and_client_balance_only_once()
    {
        $user = $this->createUser();
        $product = $this->createProduct(10);
        $client = $this->createClient(100);
        $sale = Sale::create([
            'user_id' => $user->id,
            'client_id' => $client->id,
        ]);
        SoldProduct::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'qty' => 3,
            'price' => 10,
            'total_amount' => 30,
        ]);

        $this->actingAs($user)->get(route('sales.finalize', $sale))->assertRedirect();
        $product->refresh();
        $client->refresh();
        $this->assertSame(7, $product->stock);
        $this->assertEquals(70, $client->balance);

        $this->get(route('sales.finalize', $sale))->assertRedirect();
        $product->refresh();
        $client->refresh();
        $this->assertSame(7, $product->stock);
        $this->assertEquals(70, $client->balance);
    }

    public function test_sale_rejects_duplicate_lines_that_exceed_available_stock()
    {
        $user = $this->createUser();
        $product = $this->createProduct(5);
        $client = $this->createClient(100);
        $sale = Sale::create([
            'user_id' => $user->id,
            'client_id' => $client->id,
        ]);

        foreach ([3, 3] as $quantity) {
            SoldProduct::create([
                'sale_id' => $sale->id,
                'product_id' => $product->id,
                'qty' => $quantity,
                'price' => 10,
                'total_amount' => $quantity * 10,
            ]);
        }

        $this->actingAs($user)
            ->from(route('sales.show', $sale))
            ->get(route('sales.finalize', $sale))
            ->assertRedirect(route('sales.show', $sale))
            ->assertSessionHas('error');

        $this->assertSame(5, $product->fresh()->stock);
        $this->assertEquals(100, $client->fresh()->balance);
        $this->assertNull($sale->fresh()->finalized_at);
    }

    private function createUser()
    {
        return User::create([
            'name' => 'Inventory Test User',
            'email' => uniqid('inventory-test-', true).'@example.invalid',
            'password' => Hash::make('password'),
        ]);
    }

    private function createProduct($stock)
    {
        $category = ProductCategory::create(['name' => 'Test category']);

        return Product::create([
            'name' => 'Test product',
            'description' => 'Test inventory item',
            'product_category_id' => $category->id,
            'price' => 10,
            'stock' => $stock,
            'stock_defective' => 0,
        ]);
    }

    private function createClient($balance)
    {
        $client = Client::create([
            'document_id' => random_int(100000, 999999),
            'name' => 'Test client',
        ]);
        $client->balance = $balance;
        $client->save();

        return $client;
    }
}
