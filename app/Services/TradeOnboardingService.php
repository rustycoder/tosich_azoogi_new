<?php

namespace App\Services;

use App\Enums\Status;
use App\Enums\TradeApplicationSource;
use App\Enums\TradeApplicationStatus;
use App\Enums\UserType;
use App\Models\TradeApplication;
use App\Models\TradeInvitation;
use App\Models\TradeProfile;
use App\Models\User;
use App\Services\Contracts\IEmailTemplateService;
use App\Services\Contracts\ITradeOnboardingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TradeOnboardingService implements ITradeOnboardingService
{
    public const INVITATION_TTL_DAYS = 7;

    public const SETUP_TOKEN_TTL_DAYS = 7;

    public const PASSWORD_RESET_TTL_MINUTES = 60;

    public function __construct(
        private IEmailTemplateService $emailTemplates,
    ) {}

    public function sendInvitation(array $data, User $admin): TradeInvitation
    {
        $rawToken = Str::random(64);
        $email = strtolower(trim($data['email']));

        $invitation = TradeInvitation::query()->create([
            'email' => $email,
            'name' => $data['name'] ?? null,
            'company_name' => $data['company_name'] ?? null,
            'token_hash' => hash('sha256', $rawToken),
            'invited_by' => $admin->id,
            'expires_at' => now()->addDays(self::INVITATION_TTL_DAYS),
        ]);

        $this->dispatchInvitationEmail($invitation, $rawToken);

        return $invitation;
    }

    public function sendBulkInvitations(array $rows, User $admin): array
    {
        $sent = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $email = strtolower(trim((string) ($row['email'] ?? '')));

            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;

                continue;
            }

            if ($this->hasExistingTradeUserOrPendingApplication($email)) {
                $skipped++;

                continue;
            }

            $this->sendInvitation([
                'email' => $email,
                'name' => isset($row['name']) ? trim((string) $row['name']) : null,
                'company_name' => isset($row['company_name']) ? trim((string) $row['company_name']) : null,
            ], $admin);

            $sent++;
        }

        return ['sent' => $sent, 'skipped' => $skipped];
    }

    public function resendInvitation(TradeInvitation $invitation, User $admin): TradeInvitation
    {
        $rawToken = Str::random(64);

        $invitation->update([
            'token_hash' => hash('sha256', $rawToken),
            'invited_by' => $admin->id,
            'expires_at' => now()->addDays(self::INVITATION_TTL_DAYS),
            'revoked_at' => null,
        ]);

        $this->dispatchInvitationEmail($invitation, $rawToken);

        return $invitation;
    }

    public function revokeInvitation(TradeInvitation $invitation): TradeInvitation
    {
        $invitation->update([
            'revoked_at' => now(),
        ]);

        return $invitation;
    }

    public function findValidInvitation(string $rawToken): ?TradeInvitation
    {
        if ($rawToken === '') {
            return null;
        }

        $invitation = TradeInvitation::query()
            ->where('token_hash', hash('sha256', $rawToken))
            ->first();

        if ($invitation === null || ! $invitation->isPending()) {
            return null;
        }

        return $invitation;
    }

    public function submitInvitedRegistration(TradeInvitation $invitation, array $data): TradeApplication
    {
        $application = DB::transaction(function () use ($invitation, $data): TradeApplication {
            $application = TradeApplication::query()->create([
                'trade_invitation_id' => $invitation->id,
                'source' => TradeApplicationSource::Invite,
                'name' => trim((string) $data['name']),
                'email' => $invitation->email,
                'phone' => trim((string) $data['phone']),
                'company_name' => trim((string) $data['company_name']),
                'abn' => isset($data['abn']) ? trim((string) $data['abn']) : null,
                'trade_type' => $data['trade_type'],
                'billing_address' => isset($data['billing_address']) ? trim((string) $data['billing_address']) : null,
                'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
                'status' => TradeApplicationStatus::Pending,
            ]);

            $invitation->update([
                'submitted_at' => now(),
            ]);

            return $application;
        });

        $this->dispatchSubmissionEmails($application);

        return $application;
    }

    public function submitSelfSignup(array $data): TradeApplication
    {
        $application = TradeApplication::query()->create([
            'source' => TradeApplicationSource::SelfSignup,
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'phone' => trim((string) $data['phone']),
            'company_name' => trim((string) $data['company_name']),
            'abn' => isset($data['abn']) ? trim((string) $data['abn']) : null,
            'trade_type' => $data['trade_type'],
            'billing_address' => isset($data['billing_address']) ? trim((string) $data['billing_address']) : null,
            'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
            'status' => TradeApplicationStatus::Pending,
        ]);

        $this->dispatchSubmissionEmails($application);

        return $application;
    }

    public function approveApplication(
        TradeApplication $application,
        User $admin,
        ?string $reviewNotes = null,
    ): TradeApplication {
        $rawSetupToken = Str::random(64);

        $application = DB::transaction(function () use ($application, $admin, $reviewNotes, $rawSetupToken): TradeApplication {
            $user = User::query()->where('email', $application->email)->first();

            if ($user === null) {
                $user = User::query()->create([
                    'name' => $application->name,
                    'email' => $application->email,
                    'password' => Str::random(40),
                    'user_type' => UserType::Trader,
                    'status' => Status::Active,
                    'email_verified_at' => now(),
                ]);
            } else {
                $user->update([
                    'name' => $application->name,
                    'user_type' => UserType::Trader,
                    'status' => Status::Active,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ]);
            }

            TradeProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'company_name' => $application->company_name,
                    'abn' => $application->abn,
                    'phone' => $application->phone,
                    'trade_type' => $application->trade_type,
                    'billing_address' => $application->billing_address,
                    'approved_by' => $admin->id,
                    'approved_at' => now(),
                ],
            );

            $application->update([
                'status' => TradeApplicationStatus::Approved,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_notes' => $reviewNotes !== null && trim($reviewNotes) !== '' ? trim($reviewNotes) : $application->review_notes,
                'user_id' => $user->id,
                'setup_token_hash' => hash('sha256', $rawSetupToken),
                'setup_token_expires_at' => now()->addDays(self::SETUP_TOKEN_TTL_DAYS),
                'password_set_at' => null,
            ]);

            return $application->fresh();
        });

        $this->emailTemplates->sendTemplateTo(
            EmailTemplateService::KEY_TRADE_APPROVED,
            $application->email,
            [
                'name' => $application->name,
                'company_name' => $application->company_name,
                'email' => $application->email,
                'setup_url' => route('trade.setup.show', ['token' => $rawSetupToken]),
                'expires_in_days' => self::SETUP_TOKEN_TTL_DAYS,
            ],
        );

        return $application;
    }

    public function rejectApplication(
        TradeApplication $application,
        User $admin,
        ?string $reviewNotes = null,
        bool $notifyApplicant = false,
    ): TradeApplication {
        $reason = $reviewNotes !== null ? trim($reviewNotes) : null;

        $application->update([
            'status' => TradeApplicationStatus::Rejected,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'review_notes' => $reason,
        ]);

        if ($notifyApplicant) {
            $this->emailTemplates->sendTemplateTo(
                EmailTemplateService::KEY_TRADE_REJECTED,
                $application->email,
                [
                    'name' => $application->name,
                    'company_name' => $application->company_name,
                    'email' => $application->email,
                    'reason' => $reason ?? '',
                ],
            );
        }

        return $application;
    }

    public function findValidSetupApplication(string $rawToken): ?TradeApplication
    {
        if ($rawToken === '') {
            return null;
        }

        $application = TradeApplication::query()
            ->with('user')
            ->where('setup_token_hash', hash('sha256', $rawToken))
            ->first();

        if ($application === null || ! $application->hasValidSetupToken()) {
            return null;
        }

        return $application;
    }

    public function completePasswordSetup(TradeApplication $application, string $password): User
    {
        $user = DB::transaction(function () use ($application, $password): User {
            $user = $application->user;

            $user->update([
                'password' => $password,
                'status' => Status::Active,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);

            $application->update([
                'setup_token_hash' => null,
                'setup_token_expires_at' => null,
                'password_set_at' => now(),
            ]);

            return $user;
        });

        $this->emailTemplates->sendTemplateTo(
            EmailTemplateService::KEY_TRADE_SUCCESSFUL,
            $user->email,
            [
                'name' => $user->name,
                'company_name' => $application->company_name,
                'email' => $user->email,
                'login_url' => route('trade-login'),
            ],
        );

        return $user;
    }

    public function sendPasswordResetLink(string $email): void
    {
        $normalizedEmail = strtolower(trim($email));

        $user = User::query()
            ->where('email', $normalizedEmail)
            ->where('user_type', UserType::Trader->value)
            ->where('status', Status::Active->value)
            ->first();

        if ($user === null) {
            return;
        }

        $rawToken = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($rawToken),
                'created_at' => now(),
            ],
        );

        $resetUrl = route('trade.password.reset', [
            'token' => $rawToken,
            'email' => $user->email,
        ]);

        $this->emailTemplates->sendTemplateTo(
            EmailTemplateService::KEY_TRADE_PASSWORD_RESET_LINK,
            $user->email,
            [
                'name' => $user->name,
                'email' => $user->email,
                'reset_url' => $resetUrl,
                'expires_in_minutes' => self::PASSWORD_RESET_TTL_MINUTES,
            ],
        );
    }

    public function findValidPasswordResetUser(string $email, string $rawToken): ?User
    {
        $normalizedEmail = strtolower(trim($email));

        if ($normalizedEmail === '' || $rawToken === '') {
            return null;
        }

        $record = DB::table('password_reset_tokens')
            ->where('email', $normalizedEmail)
            ->first();

        if ($record === null || ! Hash::check($rawToken, $record->token)) {
            return null;
        }

        $createdAt = Carbon::parse($record->created_at);

        if ($createdAt->addMinutes(self::PASSWORD_RESET_TTL_MINUTES)->isPast()) {
            return null;
        }

        return User::query()
            ->where('email', $normalizedEmail)
            ->where('user_type', UserType::Trader->value)
            ->where('status', Status::Active->value)
            ->first();
    }

    public function completePasswordReset(User $user, string $rawToken, string $password): void
    {
        DB::transaction(function () use ($user, $password): void {
            $user->update([
                'password' => $password,
            ]);

            DB::table('password_reset_tokens')
                ->where('email', $user->email)
                ->delete();
        });

        $this->emailTemplates->sendTemplateTo(
            EmailTemplateService::KEY_TRADE_PASSWORD_RESET_SUCCESSFUL,
            $user->email,
            [
                'name' => $user->name,
                'email' => $user->email,
                'login_url' => route('trade-login'),
            ],
        );
    }

    public function togglePartnerStatus(User $partner): User
    {
        $partner->status = $partner->status->toggle();
        $partner->save();

        return $partner;
    }

    public function pendingApplicationsCount(): int
    {
        return TradeApplication::query()
            ->where('status', TradeApplicationStatus::Pending->value)
            ->count();
    }

    private function hasExistingTradeUserOrPendingApplication(string $email): bool
    {
        $hasUser = User::query()
            ->where('email', $email)
            ->where('user_type', UserType::Trader->value)
            ->exists();

        if ($hasUser) {
            return true;
        }

        return TradeApplication::query()
            ->where('email', $email)
            ->where('status', TradeApplicationStatus::Pending->value)
            ->exists();
    }

    private function dispatchInvitationEmail(TradeInvitation $invitation, string $rawToken): void
    {
        $this->emailTemplates->sendTemplateTo(
            EmailTemplateService::KEY_TRADE_INVITATION,
            $invitation->email,
            [
                'name' => $invitation->name ?: 'Partner',
                'company_name' => $invitation->company_name ?: 'your business',
                'email' => $invitation->email,
                'invite_url' => route('trade.invite.show', ['token' => $rawToken]),
                'expires_in_days' => self::INVITATION_TTL_DAYS,
            ],
        );
    }

    private function dispatchSubmissionEmails(TradeApplication $application): void
    {
        $this->emailTemplates->sendTemplateTo(
            EmailTemplateService::KEY_TRADE_UNDER_REVIEW,
            $application->email,
            [
                'name' => $application->name,
                'company_name' => $application->company_name,
                'email' => $application->email,
            ],
        );

        $this->emailTemplates->sendTemplateToConfiguredRecipients(
            EmailTemplateService::KEY_TRADE_ADMIN_ALERT,
            [
                'name' => $application->name,
                'company_name' => $application->company_name,
                'email' => $application->email,
                'source' => $application->source->label(),
                'review_url' => route('dashboard.trade.applications.show', $application),
            ],
            replyToEmail: $application->email,
            replyToName: $application->name,
        );
    }
}
