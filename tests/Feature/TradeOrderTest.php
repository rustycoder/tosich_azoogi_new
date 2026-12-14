<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Enums\TradeOrderStatus;
use App\Enums\TradeOrderSubmissionMode;
use App\Enums\UserType;
use App\Mail\DynamicNotificationMail;
use App\Models\Product;
use App\Models\TradeOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TradeOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_trade_terms_user_cannot_access_checkout_or_orders(): void
    {
        $traderWithoutTerms = User::factory()->create([
            'user_type' => UserType::Trader,
            'status' => Status::Active,
        ]);

        $traderWithoutTerms->tradeProfile()->create([
            'company_name' => 'No Terms Co',
            'has_trade_terms' => false,
        ]);

        $this->get(route('trade.checkout'))->assertRedirect(route('login'));

        $this->actingAs($traderWithoutTerms)
            ->get(route('trade.checkout'))
            ->assertForbidden();

        $this->actingAs($traderWithoutTerms)
            ->get(route('trade.orders.index'))
            ->assertForbidden();
    }

    public function test_trade_terms_customer_can_finalize_po_order_with_document_and_tier_pricing(): void
    {
        Mail::fake();
        Storage::fake('local');

        $trader = User::factory()->create([
            'name' => 'Sam Sparks',
            'email' => 'sam@sparks.com.au',
            'user_type' => UserType::Trader,
            'status' => Status::Active,
        ]);

        $trader->tradeProfile()->create([
            'company_name' => 'Sparks Electrical',
            'phone' => '0412000111',
            'billing_address' => '100 George St, Sydney NSW',
            'has_trade_terms' => true,
            'payment_terms' => 'Net 30',
        ]);

        $product = Product::query()->create([
            'airtable_id' => 'recPO001',
            'product_name' => 'Linear GL001',
            'slug' => 'linear-gl001',
            'status' => 'Publish',
            'product_code' => 'GL001',
            'pricing_tiers' => [
                'default' => [[1, 45.00], [100, 34.00]],
            ],
        ]);

        $poFile = UploadedFile::fake()->create('PO-1042.pdf', 120, 'application/pdf');

        $response = $this->actingAs($trader)->post(route('trade.checkout.store'), [
            'submission_mode' => TradeOrderSubmissionMode::PoOrder->value,
            'contact_name' => 'Sam Sparks',
            'phone' => '0412000111',
            'delivery_address' => '22 Site Rd, Parramatta NSW',
            'po_number' => 'PO-1042',
            'po_document' => $poFile,
            'notes' => 'Deliver before noon',
            'items' => [
                [
                    'product_id' => (string) $product->id,
                    'product_name' => 'Linear GL001',
                    'sku' => 'GL001',
                    'quantity' => 100,
                ],
            ],
        ]);

        $order = TradeOrder::query()->first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('trade.orders.show', $order));

        $this->assertSame('PO-1042', $order->po_number);
        $this->assertSame(TradeOrderSubmissionMode::PoOrder, $order->submission_mode);
        $this->assertSame('3400.00', (string) $order->subtotal);
        $this->assertTrue($order->hasPoDocument());
        Storage::disk('local')->assertExists($order->po_document_path);

        Mail::assertSent(DynamicNotificationMail::class, function (DynamicNotificationMail $mail): bool {
            return $mail->hasTo('sam@sparks.com.au')
                && str_contains($mail->renderedSubject, 'Azoogi Trade Order Received');
        });

        Mail::assertSent(DynamicNotificationMail::class, function (DynamicNotificationMail $mail): bool {
            return $mail->hasTo('sales@azoogi.com')
                && count($mail->attachmentPaths) === 1;
        });

        $otherTrader = User::factory()->create([
            'user_type' => UserType::Trader,
            'status' => Status::Active,
        ]);
        $otherTrader->tradeProfile()->create([
            'company_name' => 'Other Co',
            'has_trade_terms' => true,
        ]);

        $this->actingAs($otherTrader)
            ->get(route('trade.orders.show', $order))
            ->assertForbidden();
    }

    public function test_po_order_requires_po_number_or_document_while_sales_email_fallback_does_not(): void
    {
        Mail::fake();

        $trader = User::factory()->create([
            'user_type' => UserType::Trader,
            'status' => Status::Active,
        ]);
        $trader->tradeProfile()->create([
            'company_name' => 'Sparks Electrical',
            'has_trade_terms' => true,
        ]);

        $product = Product::query()->create([
            'airtable_id' => 'recPO002',
            'product_name' => 'Linear GL002',
            'slug' => 'linear-gl002',
            'status' => 'Publish',
            'product_code' => 'GL002',
        ]);

        $basePayload = [
            'contact_name' => 'Sam Sparks',
            'phone' => '0412000111',
            'delivery_address' => '22 Site Rd, Parramatta NSW',
            'items' => [
                [
                    'product_id' => (string) $product->id,
                    'product_name' => 'Linear GL002',
                    'sku' => 'GL002',
                    'quantity' => 5,
                ],
            ],
        ];

        $this->actingAs($trader)
            ->post(route('trade.checkout.store'), [
                ...$basePayload,
                'submission_mode' => TradeOrderSubmissionMode::PoOrder->value,
            ])
            ->assertSessionHasErrors('po_number');

        $this->actingAs($trader)
            ->post(route('trade.checkout.store'), [
                ...$basePayload,
                'submission_mode' => TradeOrderSubmissionMode::SalesEmail->value,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('trade_orders', [
            'user_id' => $trader->id,
            'submission_mode' => TradeOrderSubmissionMode::SalesEmail->value,
        ]);
    }

    public function test_admin_can_toggle_trade_terms_and_manage_trade_orders(): void
    {
        $admin = User::factory()->create([
            'user_type' => UserType::Admin,
            'status' => Status::Active,
        ]);

        $trader = User::factory()->create([
            'user_type' => UserType::Trader,
            'status' => Status::Active,
        ]);
        $trader->tradeProfile()->create([
            'company_name' => 'Sparks Electrical',
            'has_trade_terms' => false,
        ]);

        $this->actingAs($admin)
            ->put(route('dashboard.trade.partners.update-terms', $trader), [
                'has_trade_terms' => '1',
                'payment_terms' => 'Net 30',
            ])
            ->assertRedirect();

        $this->assertTrue($trader->fresh()->canPlaceTradeOrder());

        $order = TradeOrder::query()->create([
            'order_number' => 'AZG-PO-202612-TEST1',
            'user_id' => $trader->id,
            'company_name' => 'Sparks Electrical',
            'contact_name' => $trader->name,
            'email' => $trader->email,
            'phone' => '0412000111',
            'delivery_address' => '100 George St',
            'po_number' => 'PO-999',
            'submission_mode' => TradeOrderSubmissionMode::PoOrder,
            'status' => TradeOrderStatus::Submitted,
            'subtotal' => 500.00,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.trade.orders.index'))
            ->assertOk()
            ->assertSee('AZG-PO-202612-TEST1');

        $this->actingAs($admin)
            ->patch(route('dashboard.trade.orders.update-status', $order), [
                'status' => TradeOrderStatus::Dispatched->value,
            ])
            ->assertRedirect();

        $this->assertSame(TradeOrderStatus::Dispatched, $order->fresh()->status);
    }
}
