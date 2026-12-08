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
            ->assertSee('Trade Availability &amp; Pricing', false)
            ->assertSee('In Stock')
            ->assertSee('142 available')
            ->assertSee('2-3 business days')
            ->assertSee('15 Jan 2027')
            ->assertSee('$34.00')
            ->assertDontSee('&amp;quot;', false);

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

    public function test_header_shows_welcome_dropdown_for_trader_and_profile_page_works(): void
    {
        $trader = User::factory()->create([
            'name' => 'Sam Sparks',
            'user_type' => UserType::Trader,
            'status' => Status::Active,
        ]);

        $trader->tradeProfile()->create([
            'company_name' => 'Sparks Electrical',
            'phone' => '0412000111',
            'trade_type' => 'electrician_builder',
        ]);

        $this->get('/products')
            ->assertOk()
            ->assertSee('Trade Login')
            ->assertDontSee('data-trade-account-menu')
            ->assertDontSee('Welcome Sam Sparks');

        $this->actingAs($trader)
            ->get('/products')
            ->assertOk()
            ->assertSee('data-trade-account-menu')
            ->assertSee('Welcome Sam Sparks')
            ->assertSee('View Profile')
            ->assertSee('Log out');

        $this->actingAs($trader)
            ->get(route('trade.profile'))
            ->assertOk()
            ->assertSee('Sparks Electrical');

        $this->actingAs($trader)
            ->put(route('trade.profile.update'), [
                'name' => 'Sam Sparks Jr',
                'phone' => '0499888777',
                'billing_address' => '55 Pitt St, Sydney NSW',
            ])
            ->assertRedirect();

        $this->assertSame('Sam Sparks Jr', $trader->fresh()->name);
        $this->assertSame('0499888777', $trader->fresh()->tradeProfile->phone);
    }

    public function test_dashboard_products_table_displays_stock_and_pricing_columns(): void
    {
        $admin = User::factory()->create([
            'user_type' => UserType::Admin,
            'status' => Status::Active,
        ]);

        Product::query()->create([
            'airtable_id' => 'recDash01',
            'product_name' => 'Dashboard Trade Product',
            'slug' => 'dashboard-trade-product',
            'status' => 'Publish',
            'product_code' => 'DT-100',
            'stock_qty' => 250,
            'stock_status' => 'In Stock',
            'lead_time' => '2-3 days',
            'backorder_eta' => '2027-01-10',
            'pricing_tiers' => [
                'default' => [[1, 50.00], [100, 38.00]],
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.products.index'))
            ->assertOk()
            ->assertSee('Stock Qty')
            ->assertSee('Stock Status')
            ->assertSee('Lead Time')
            ->assertSee('Backorder ETA')
            ->assertSee('Pricing Tiers')
            ->assertSee('250')
            ->assertSee('2-3 days')
            ->assertSee('2027-01-10')
            ->assertSee('$38.00');
    }
}
