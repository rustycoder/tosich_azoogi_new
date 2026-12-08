<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Enums\UserType;
use App\Models\Product;
use App\Models\User;
use App\Repositories\Contracts\IProductRepository;
use App\ThirdParty\Airtable\ProductNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TradeVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_see_trade_stock_or_pricing_tiers_on_product_detail_or_catalog(): void
    {
        $product = Product::query()->create([
            'airtable_id' => 'recTrade001',
            'product_name' => 'Linear GL001 Profile',
            'slug' => 'linear-gl001-profile',
            'category' => 'Linear Profiles',
            'status' => 'Publish',
            'product_code' => 'GL001',
            'stock_qty' => 142,
            'stock_status' => 'In Stock',
            'lead_time' => '2-3 business days',
            'backorder_eta' => '15 Jan 2027',
            'pricing_tiers' => [
                'default' => [[1, 45.00], [100, 34.00]],
                'GL001-BLK' => [[1, 48.00], [100, 36.00]],
            ],
        ]);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Trade Partner? Sign in to view live stock, lead times &amp; volume pricing.', false)
            ->assertDontSee('Trade Availability &amp; Pricing', false)
            ->assertDontSee('142 available')
            ->assertDontSee('2-3 business days')
            ->assertDontSee('15 Jan 2027')
            ->assertDontSee('GL001-BLK');

        $compiled = app(IProductRepository::class)->compiled(false);
        $this->assertArrayNotHasKey('stock_qty', $compiled['products'][0]);
        $this->assertArrayNotHasKey('pricing_tiers', $compiled['products'][0]);
    }

    public function test_approved_active_trader_sees_stock_lead_times_and_pricing_tiers(): void
    {
        $trader = User::factory()->create([
            'user_type' => UserType::Trader,
            'status' => Status::Active,
        ]);

        $product = Product::query()->create([
            'airtable_id' => 'recTrade002',
            'product_name' => 'Linear GL001 Profile',
            'slug' => 'linear-gl001-profile',
            'category' => 'Linear Profiles',
            'status' => 'Publish',
            'product_code' => 'GL001',
            'stock_qty' => 142,
            'stock_status' => 'In Stock',
            'lead_time' => '2-3 business days',
            'backorder_eta' => '15 Jan 2027',
            'pricing_tiers' => [
                'default' => [[1, 45.00], [25, 39.50], [100, 34.00]],
                'GL001-BLK' => [[1, 48.00], [100, 36.00]],
            ],
        ]);

        $this->actingAs($trader)
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Trade Portal Active')
            ->assertSee('Trade Availability &amp; Pricing', false)
            ->assertSee('In Stock')
            ->assertSee('142 available')
            ->assertSee('2-3 business days')
            ->assertSee('15 Jan 2027')
            ->assertSee('$34.00');

        $compiled = app(IProductRepository::class)->compiled(true);
        $this->assertSame(142, $compiled['products'][0]['stock_qty']);
        $this->assertArrayHasKey('GL001-BLK', $compiled['products'][0]['pricing_tiers']);
    }

    public function test_inactive_trader_cannot_access_trade_data(): void
    {
        $inactiveTrader = User::factory()->create([
            'user_type' => UserType::Trader,
            'status' => Status::Inactive,
        ]);

        $this->assertFalse($inactiveTrader->canViewTradeData());

        $product = Product::query()->create([
            'airtable_id' => 'recTrade003',
            'product_name' => 'Linear GL002',
            'slug' => 'linear-gl002',
            'status' => 'Publish',
            'stock_qty' => 50,
            'pricing_tiers' => ['default' => [[1, 20.00]]],
        ]);

        $this->actingAs($inactiveTrader)
            ->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertDontSee('Trade Availability &amp; Pricing', false)
            ->assertDontSee('50 available');
    }

    public function test_airtable_normalizer_and_repository_persist_stock_and_sku_pricing_tiers(): void
    {
        $normalizer = app(ProductNormalizer::class);
        $compiled = $normalizer->compile([
            [
                'id' => 'recAirtable01',
                'fields' => [
                    'Product Name' => 'GL001 Neon Flex',
                    'Product Code' => 'GL001',
                    'Status' => 'Publish',
                    'Stock Qty' => 88,
                    'Stock Status' => 'In Stock',
                    'Lead Time' => '1-2 business days',
                    'Backorder ETA' => '20 Jan 2027',
                    'Pricing Tiers' => json_encode([
                        'default' => [[1, 45.00], [25, 39.50], [100, 34.00]],
                        'GL001-BLK' => [[1, 48.00], [100, 36.00]],
                    ]),
                ],
            ],
        ], [], []);

        app(IProductRepository::class)->persistProducts($compiled['products']);

        $product = Product::query()->where('airtable_id', 'recAirtable01')->first();
        $this->assertNotNull($product);
        $this->assertSame(88, $product->stock_qty);
        $this->assertSame('In Stock', $product->stock_status);
        $this->assertSame('1-2 business days', $product->lead_time);
        $this->assertSame('20 Jan 2027', $product->backorder_eta);

        $this->assertSame(34.00, $product->resolveTradeUnitPrice(100));
        $this->assertSame(39.50, $product->resolveTradeUnitPrice(50));
        $this->assertSame(36.00, $product->resolveTradeUnitPrice(100, 'GL001-BLK'));
        $this->assertSame(48.00, $product->resolveTradeUnitPrice(10, 'GL001-BLK'));
    }
}
