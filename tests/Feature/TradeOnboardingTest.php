<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Enums\TradeApplicationSource;
use App\Enums\TradeApplicationStatus;
use App\Enums\TradeType;
use App\Enums\UserType;
use App\Mail\DynamicNotificationMail;
use App\Models\TradeApplication;
use App\Models\TradeInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TradeOnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.turnstile.enabled', false);
    }

    public function test_admin_can_invite_client_and_invited_client_can_submit_registration_for_approval(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'user_type' => UserType::Admin,
            'status' => Status::Active,
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.trade.invites.store'), [
                'email' => 'partner@example.com',
                'name' => 'Sam Sparks',
                'company_name' => 'Sparks Electrical',
            ])
            ->assertRedirect(route('dashboard.trade.invites.index'));

        $invitation = TradeInvitation::query()->where('email', 'partner@example.com')->first();
        $this->assertNotNull($invitation);

        $rawInviteToken = null;
        Mail::assertSent(DynamicNotificationMail::class, function (DynamicNotificationMail $mail) use (&$rawInviteToken): bool {
            if (! $mail->hasTo('partner@example.com')) {
                return false;
            }

            if (preg_match('/\/trade\/invite\/([A-Za-z0-9]+)/', $mail->renderedHtml, $matches)) {
                $rawInviteToken = $matches[1];
            }

            return str_contains($mail->renderedHtml, 'Become a Trade Partner');
        });

        $this->assertNotNull($rawInviteToken);

        $this->get(route('trade.invite.show', ['token' => $rawInviteToken]))
            ->assertOk()
            ->assertSee('partner@example.com');

        $this->post(route('trade.invite.store', ['token' => $rawInviteToken]), [
            'name' => 'Sam Sparks',
            'phone' => '0412000111',
            'company_name' => 'Sparks Electrical Pty Ltd',
            'abn' => '12345678901',
            'trade_type' => TradeType::ElectricianBuilder->value,
            'billing_address' => '100 George St, Sydney NSW',
            'notes' => 'Existing MYOB customer',
        ])->assertRedirect(route('trade-login'));

        $application = TradeApplication::query()->where('email', 'partner@example.com')->first();
        $this->assertNotNull($application);
        $this->assertSame(TradeApplicationSource::Invite, $application->source);
        $this->assertSame(TradeApplicationStatus::Pending, $application->status);
        $this->assertNotNull($invitation->fresh()->submitted_at);

        Mail::assertSent(DynamicNotificationMail::class, function (DynamicNotificationMail $mail): bool {
            return $mail->hasTo('partner@example.com')
                && str_contains($mail->renderedSubject, 'under review');
        });
    }

    public function test_public_self_signup_creates_pending_application_and_prevents_duplicates(): void
    {
        Mail::fake();

        $payload = [
            'name' => 'Taylor Reed',
            'email' => 'taylor@studio.com.au',
            'phone' => '0400111222',
            'company_name' => 'Reed Architecture',
            'abn' => '98765432100',
            'trade_type' => TradeType::ArchitectDesigner->value,
            'billing_address' => '22 Flinders St, Melbourne VIC',
        ];

        $this->post(route('trade.apply.store'), $payload)
            ->assertRedirect(route('trade-login', ['tab' => 'apply']));

        $this->assertDatabaseHas('trade_applications', [
            'email' => 'taylor@studio.com.au',
            'source' => TradeApplicationSource::SelfSignup->value,
            'status' => TradeApplicationStatus::Pending->value,
        ]);

        Mail::assertSent(DynamicNotificationMail::class, function (DynamicNotificationMail $mail): bool {
            return $mail->hasTo('taylor@studio.com.au')
                && str_contains($mail->renderedSubject, 'under review');
        });

        $this->post(route('trade.apply.store'), $payload)
            ->assertSessionHasErrors('email');
    }

    public function test_admin_approval_password_setup_and_trader_login_flow(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'user_type' => UserType::Admin,
            'status' => Status::Active,
        ]);

        $application = TradeApplication::query()->create([
            'source' => TradeApplicationSource::SelfSignup,
            'name' => 'Jordan Lee',
            'email' => 'jordan@leewholesale.com.au',
            'phone' => '0411222333',
            'company_name' => 'Lee Wholesale',
            'abn' => '11223344556',
            'trade_type' => TradeType::Wholesaler->value,
            'status' => TradeApplicationStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->post(route('dashboard.trade.applications.approve', $application), [
                'review_notes' => 'Verified active customer card.',
            ])
            ->assertRedirect(route('dashboard.trade.applications.show', $application));

        $application->refresh();
        $this->assertSame(TradeApplicationStatus::Approved, $application->status);
        $this->assertNotNull($application->user_id);

        $trader = User::query()->find($application->user_id);
        $this->assertNotNull($trader);
        $this->assertSame(UserType::Trader, $trader->user_type);
        $this->assertSame(Status::Active, $trader->status);
        $this->assertDatabaseHas('trade_profiles', [
            'user_id' => $trader->id,
            'company_name' => 'Lee Wholesale',
        ]);

        $rawSetupToken = null;
        Mail::assertSent(DynamicNotificationMail::class, function (DynamicNotificationMail $mail) use (&$rawSetupToken): bool {
            if (! $mail->hasTo('jordan@leewholesale.com.au')) {
                return false;
            }

            if (preg_match('/\/trade\/setup\/([A-Za-z0-9]+)/', $mail->renderedHtml, $matches)) {
                $rawSetupToken = $matches[1];

                return true;
            }

            return false;
        });

        $this->assertNotNull($rawSetupToken);

        $this->get(route('trade.setup.show', ['token' => $rawSetupToken]))
            ->assertOk()
            ->assertSee('jordan@leewholesale.com.au');

        $this->post(route('trade.setup.store', ['token' => $rawSetupToken]), [
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect(route('trade-login'));

        $this->assertNotNull($application->fresh()->password_set_at);

        Mail::assertSent(DynamicNotificationMail::class, function (DynamicNotificationMail $mail): bool {
            return $mail->hasTo('jordan@leewholesale.com.au')
                && str_contains($mail->renderedSubject, 'registration complete');
        });

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => 'jordan@leewholesale.com.au',
            'password' => 'StrongPass123!',
        ])->assertRedirect('/products');

        $this->get('/dashboard')->assertForbidden();
    }

    public function test_trader_can_request_forgot_password_and_reset_password(): void
    {
        Mail::fake();

        $trader = User::factory()->create([
            'email' => 'reset@trader.com.au',
            'user_type' => UserType::Trader,
            'status' => Status::Active,
        ]);

        $this->post(route('trade.password.email'), [
            'email' => 'reset@trader.com.au',
        ])->assertSessionHas('trade_status');

        $rawResetToken = null;
        Mail::assertSent(DynamicNotificationMail::class, function (DynamicNotificationMail $mail) use (&$rawResetToken): bool {
            if (! $mail->hasTo('reset@trader.com.au')) {
                return false;
            }

            if (preg_match('/\/trade\/reset-password\/([A-Za-z0-9]+)/', $mail->renderedHtml, $matches)) {
                $rawResetToken = $matches[1];

                return true;
            }

            return false;
        });

        $this->assertNotNull($rawResetToken);

        $this->get(route('trade.password.reset', ['token' => $rawResetToken, 'email' => 'reset@trader.com.au']))
            ->assertOk();

        $this->post(route('trade.password.update'), [
            'token' => $rawResetToken,
            'email' => 'reset@trader.com.au',
            'password' => 'NewSecretPass99!',
            'password_confirmation' => 'NewSecretPass99!',
        ])->assertRedirect(route('trade-login'));

        Mail::assertSent(DynamicNotificationMail::class, function (DynamicNotificationMail $mail): bool {
            return $mail->hasTo('reset@trader.com.au')
                && str_contains($mail->renderedSubject, 'password has been reset');
        });

        $this->post(route('login.store'), [
            'email' => 'reset@trader.com.au',
            'password' => 'NewSecretPass99!',
        ])->assertRedirect('/products');
    }

    public function test_admin_can_view_trade_menu_pages_and_toggle_partner_status(): void
    {
        $admin = User::factory()->create([
            'user_type' => UserType::Admin,
            'status' => Status::Active,
        ]);

        $trader = User::factory()->create([
            'user_type' => UserType::Trader,
            'status' => Status::Active,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard.trade.applications.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('dashboard.trade.invites.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('dashboard.trade.partners.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('dashboard.trade.guide'))
            ->assertOk()
            ->assertSee('Invited Existing Customer Flow');

        $this->actingAs($admin)
            ->patchJson(route('dashboard.trade.partners.toggle-status', $trader))
            ->assertOk()
            ->assertJson(['on' => false, 'label' => 'Inactive']);

        $this->assertSame(Status::Inactive, $trader->fresh()->status);
    }
}
