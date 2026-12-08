<?php

namespace Database\Seeders;

use App\Client;
use App\PaymentMethod;
use App\Product;
use App\ProductCategory;
use App\Provider;
use App\Receipt;
use App\ReceivedProduct;
use App\Sale;
use App\SoldProduct;
use App\Transaction;
use App\Transfer;
use App\User;
use Carbon\Carbon;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    private $categoryNames = [
        'Bakery & Grains',
        'Beverages',
        'Dairy & Chilled',
        'Snacks & Sweets',
        'Condiments & Spreads',
        'Meat & Poultry',
        'Seafood',
        'Prepared Foods',
        'Plant-Based Foods',
        'Other Grocery',
    ];

    public function run()
    {
        $user = User::query()->orderBy('id')->first();

        if (!$user) {
            throw new RuntimeException('Create at least one user before seeding demo data.');
        }

        $businessModels = [
            ProductCategory::class,
            Product::class,
            Client::class,
            Provider::class,
            PaymentMethod::class,
            Receipt::class,
            Sale::class,
            Transaction::class,
            Transfer::class,
        ];

        foreach ($businessModels as $model) {
            $query = in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($model), true)
                ? $model::withTrashed()
                : $model::query();

            if ($query->exists()) {
                throw new RuntimeException('Demo data was not added because business records already exist.');
            }
        }

        $sourcePath = database_path('seeds/data/openfoodfacts-products.json');
        $source = json_decode(file_get_contents($sourcePath), true, 512, JSON_THROW_ON_ERROR);

        if (count($source) !== 100) {
            throw new RuntimeException('The Open Food Facts sample must contain exactly 100 products.');
        }

        mt_srand(20261208);
        $faker = Faker::create('en_US');
        $faker->seed(20261208);

        DB::transaction(function () use ($user, $source, $faker) {
            $categories = collect($this->categoryNames)->mapWithKeys(function ($name) {
                $category = ProductCategory::create(['name' => $name]);

                return [$name => $category];
            });

            $products = collect($source)->map(function ($item, $index) use ($categories) {
                $name = trim(strip_tags($item['name']));
                $category = $categories[$this->categoryFor($item)];
                $brand = trim($item['brand'] ?? '');
                $description = 'Demo product. Public name data sourced from Open Food Facts; price and stock are illustrative.';
                if ($brand !== '') {
                    $description .= ' Listed brand: '.$brand.'.';
                }

                return Product::create([
                    'name' => mb_substr($name, 0, 255),
                    'description' => $description,
                    'product_category_id' => $category->id,
                    'price' => mt_rand(399, 4999) / 100,
                    'stock' => 0,
                    'stock_defective' => 0,
                ]);
            })->values();

            $clients = collect(range(1, 20))->map(function ($number) use ($faker) {
                return Client::create([
                    'document_type' => 'V',
                    'document_id' => 70000000 + $number,
                    'name' => $faker->name(),
                    'email' => 'demo.client.'.$number.'@example.invalid',
                    'phone' => $faker->phoneNumber(),
                ]);
            });

            $providers = collect(range(1, 10))->map(function ($number) use ($faker) {
                return Provider::create([
                    'name' => $faker->company().' Supply',
                    'description' => 'Fictional demo supplier.',
                    'paymentinfo' => 'Demo account '.$faker->bothify('??##-####'),
                    'email' => 'demo.provider.'.$number.'@example.invalid',
                    'phone' => $faker->phoneNumber(),
                ]);
            });

            $paymentMethods = collect([
                ['name' => 'Cash', 'description' => 'Demo cash account'],
                ['name' => 'Bank Account', 'description' => 'Demo bank account'],
                ['name' => 'Credit Card', 'description' => 'Demo card account'],
                ['name' => 'Mobile Wallet', 'description' => 'Demo mobile wallet'],
                ['name' => 'Cheque', 'description' => 'Demo cheque account'],
            ])->map(function ($method) {
                return PaymentMethod::create($method);
            })->values();

            foreach (range(1, 100) as $number) {
                $date = $this->randomDate($faker);
                $receipt = Receipt::create([
                    'title' => 'Demo stock receipt '.$number,
                    'provider_id' => $providers->random()->id,
                    'user_id' => $user->id,
                ]);
                $receipt->forceFill([
                    'finalized_at' => $date,
                    'created_at' => $date,
                    'updated_at' => $date,
                ])->save();

                $receiptTotal = 0;
                $receiptProducts = $products->shuffle()->take(mt_rand(1, 3));

                foreach ($receiptProducts as $product) {
                    $goodStock = mt_rand(5, 25);
                    $defectiveStock = mt_rand(0, 2);

                    ReceivedProduct::create([
                        'receipt_id' => $receipt->id,
                        'product_id' => $product->id,
                        'stock' => $goodStock,
                        'stock_defective' => $defectiveStock,
                    ]);

                    $product->stock += $goodStock;
                    $product->stock_defective += $defectiveStock;
                    $receiptTotal += $goodStock * (float) $product->price;
                }

                $this->createTransaction(
                    $user->id,
                    $paymentMethods->random()->id,
                    'payment',
                    'Demo supplier payment for receipt '.$receipt->id,
                    -round($receiptTotal, 2),
                    $date,
                    ['provider_id' => $receipt->provider_id, 'reference' => 'DEMO-REC-'.$receipt->id]
                );
            }

            $clientTotals = [];

            foreach (range(1, 100) as $number) {
                $date = $this->randomDate($faker);
                $client = $clients->random();
                $sale = Sale::create([
                    'client_id' => $client->id,
                    'user_id' => $user->id,
                ]);
                $saleProducts = $products->filter(function ($product) {
                    return $product->stock > 0;
                })->shuffle()->take(mt_rand(1, 3));
                $saleTotal = 0;

                foreach ($saleProducts as $product) {
                    $quantity = mt_rand(1, min(4, (int) $product->stock));
                    $unitPrice = round((float) $product->price * mt_rand(100, 135) / 100, 2);
                    $lineTotal = round($quantity * $unitPrice, 2);

                    SoldProduct::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'qty' => $quantity,
                        'price' => $unitPrice,
                        'total_amount' => $lineTotal,
                    ]);

                    $product->stock -= $quantity;
                    $saleTotal += $lineTotal;
                }

                $sale->forceFill([
                    'total_amount' => round($saleTotal, 2),
                    'finalized_at' => $date,
                    'created_at' => $date,
                    'updated_at' => $date,
                ])->save();

                $paymentAmount = round($saleTotal * mt_rand(35, 100) / 100, 2);
                $this->createTransaction(
                    $user->id,
                    $paymentMethods->random()->id,
                    'income',
                    'Demo customer payment for sale '.$sale->id,
                    $paymentAmount,
                    $date,
                    [
                        'client_id' => $client->id,
                        'sale_id' => $sale->id,
                        'reference' => 'DEMO-SALE-'.$sale->id,
                    ]
                );

                if (!isset($clientTotals[$client->id])) {
                    $clientTotals[$client->id] = [
                        'client' => $client,
                        'purchases' => 0,
                        'sales_total' => 0,
                        'paid' => 0,
                        'last_purchase' => $date,
                    ];
                }

                $clientTotals[$client->id]['purchases']++;
                $clientTotals[$client->id]['sales_total'] += $saleTotal;
                $clientTotals[$client->id]['paid'] += $paymentAmount;
                if ($date > $clientTotals[$client->id]['last_purchase']) {
                    $clientTotals[$client->id]['last_purchase'] = $date;
                }
            }

            foreach ($products as $product) {
                $product->save();
            }

            foreach ($clientTotals as $totals) {
                $client = $totals['client'];
                $client->forceFill([
                    'total_purchases' => $totals['purchases'],
                    'total_paid' => round($totals['paid'], 2),
                    'last_purchase' => $totals['last_purchase'],
                    'balance' => round($totals['paid'] - $totals['sales_total'], 2),
                ])->save();
            }

            foreach (range(1, 10) as $number) {
                $date = $this->randomDate($faker);
                $this->createTransaction(
                    $user->id,
                    $paymentMethods->random()->id,
                    'expense',
                    $faker->words(3, true).' - demo operating expense',
                    -mt_rand(2500, 75000) / 100,
                    $date,
                    ['reference' => 'DEMO-EXP-'.$number]
                );
                $this->createTransaction(
                    $user->id,
                    $paymentMethods->random()->id,
                    'income',
                    $faker->words(3, true).' - demo other income',
                    mt_rand(5000, 100000) / 100,
                    $date,
                    ['reference' => 'DEMO-INC-'.$number]
                );
            }

            foreach (range(1, 10) as $number) {
                $date = $this->randomDate($faker);
                $senderIndex = mt_rand(0, $paymentMethods->count() - 1);
                $receiverIndex = ($senderIndex + mt_rand(1, $paymentMethods->count() - 1)) % $paymentMethods->count();
                $amount = mt_rand(10000, 150000) / 100;
                $reference = 'DEMO-TRANSFER-'.$number;
                $transfer = Transfer::create([
                    'title' => 'Demo account transfer '.$number,
                    'sender_method_id' => $paymentMethods[$senderIndex]->id,
                    'receiver_method_id' => $paymentMethods[$receiverIndex]->id,
                    'sended_amount' => $amount,
                    'received_amount' => $amount,
                    'reference' => $reference,
                ]);
                $transfer->forceFill(['created_at' => $date, 'updated_at' => $date])->save();

                $this->createTransaction(
                    $user->id,
                    $paymentMethods[$senderIndex]->id,
                    'expense',
                    'Transfer '.$transfer->id,
                    -$amount,
                    $date,
                    ['transfer_id' => $transfer->id, 'reference' => $reference]
                );
                $this->createTransaction(
                    $user->id,
                    $paymentMethods[$receiverIndex]->id,
                    'income',
                    'Transfer '.$transfer->id,
                    $amount,
                    $date,
                    ['transfer_id' => $transfer->id, 'reference' => $reference]
                );
            }
        });

        $this->command->info('Demo data added: 10 categories, 100 products, 20 clients, 10 providers, 5 payment methods, 100 receipts, 100 sales, and linked financial activity.');
    }

    private function categoryFor(array $item)
    {
        $text = strtolower(implode(' ', $item['categories'] ?? []).' '.($item['name'] ?? ''));

        $rules = [
            'Seafood' => ['seafood', 'fish', 'sardine', 'tuna'],
            'Meat & Poultry' => ['meat', 'chicken', 'poultry', 'ham', 'sausage'],
            'Beverages' => ['beverages', 'water', 'juice', 'cola', 'drink', 'coffee', 'tea'],
            'Dairy & Chilled' => ['dairies', 'milk', 'cheese', 'yogurt', 'yoghurt', 'butter'],
            'Snacks & Sweets' => ['snacks', 'chocolate', 'biscuits', 'candy', 'crisps'],
            'Condiments & Spreads' => ['condiments', 'pesto', 'sauce', 'spread', 'peanut-butter'],
            'Bakery & Grains' => ['bread', 'bakery', 'cereal', 'grains', 'breakfast'],
            'Prepared Foods' => ['meals', 'prepared', 'soup', 'ready-to-eat'],
            'Plant-Based Foods' => ['plant-based', 'vegan', 'vegetarian'],
        ];

        foreach ($rules as $category => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($text, $keyword)) {
                    return $category;
                }
            }
        }

        return 'Other Grocery';
    }

    private function createTransaction($userId, $paymentMethodId, $type, $title, $amount, $date, array $relations = [])
    {
        $transaction = Transaction::create(array_merge([
            'user_id' => $userId,
            'payment_method_id' => $paymentMethodId,
            'type' => $type,
            'title' => $title,
            'amount' => round($amount, 2),
        ], $relations));

        $transaction->forceFill(['created_at' => $date, 'updated_at' => $date])->save();
    }

    private function randomDate($faker)
    {
        return Carbon::instance($faker->dateTimeBetween('-11 months', 'now'));
    }
}
