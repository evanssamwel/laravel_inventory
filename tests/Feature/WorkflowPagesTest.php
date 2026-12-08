<?php

namespace Tests\Feature;

use App\User;
use App\PaymentMethod;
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
}
