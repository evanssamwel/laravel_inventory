<?php

namespace Tests\Feature;

use App\Client;
use App\PaymentMethod;
use App\Receipt;
use App\Sale;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WorkflowPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_sales_and_transaction_lists_render_empty_states()
    {
        $user = User::create([
            'name' => 'Inventory Test User',
            'email' => uniqid('inventory-test-', true).'@example.invalid',
            'password' => Hash::make('password'),
        ]);

        $pages = [
            ['products.index', [], 'No products yet.'],
            ['receipts.index', [], 'No receipts yet.'],
            ['sales.index', [], 'No sales yet.'],
            ['transactions.index', [], 'No transactions yet.'],
            ['transactions.type', ['type' => 'income'], 'No income has been recorded yet.'],
            ['transactions.type', ['type' => 'expense'], 'No expenses have been recorded yet.'],
            ['transactions.type', ['type' => 'payment'], 'No payments have been recorded yet.'],
        ];

        foreach ($pages as [$route, $parameters, $emptyState]) {
            $this->actingAs($user)
                ->get(route($route, $parameters))
                ->assertOk()
                ->assertSee($emptyState);
        }

        $this->actingAs($user)
            ->get(route('transactions.stats'))
            ->assertOk()
            ->assertSee('id="theme-toggle"', false);

        $method = PaymentMethod::create(['name' => 'Cash']);

        $this->actingAs($user)
            ->get(route('methods.show', $method))
            ->assertOk();
    }

    public function test_sale_and_receipt_details_load_the_sweetalert_script()
    {
        $user = User::create([
            'name' => 'Inventory Test User',
            'email' => uniqid('inventory-test-', true).'@example.invalid',
            'password' => Hash::make('password'),
        ]);
        $client = Client::create([
            'document_id' => random_int(100000, 999999),
            'name' => 'Test client',
        ]);
        $sale = Sale::create([
            'user_id' => $user->id,
            'client_id' => $client->id,
        ]);
        $receipt = Receipt::create([
            'title' => 'Test receipt',
            'user_id' => $user->id,
        ]);

        foreach ([
            ['sales.show', $sale],
            ['receipts.show', $receipt],
        ] as [$route, $model]) {
            $this->actingAs($user)
                ->get(route($route, $model))
                ->assertOk()
                ->assertSee('assets/js/sweetalert2.js', false)
                ->assertDontSee('sweetalerts2.js', false);
        }
    }
}
