<?php

namespace App\Services\Contracts;

use App\Models\TradeApplication;
use App\Models\TradeInvitation;
use App\Models\User;

interface ITradeOnboardingService
{
    /**
     * @param  array{email: string, name?: ?string, company_name?: ?string}  $data
     */
    public function sendInvitation(array $data, User $admin): TradeInvitation;

    /**
     * @param  list<array{email: string, name?: ?string, company_name?: ?string}>  $rows
     * @return array{sent: int, skipped: int}
     */
    public function sendBulkInvitations(array $rows, User $admin): array;

    public function resendInvitation(TradeInvitation $invitation, User $admin): TradeInvitation;

    public function revokeInvitation(TradeInvitation $invitation): TradeInvitation;

    public function findValidInvitation(string $rawToken): ?TradeInvitation;

    /**
     * @param  array<string, mixed>  $data
     */
    public function submitInvitedRegistration(TradeInvitation $invitation, array $data): TradeApplication;

    /**
     * @param  array<string, mixed>  $data
     */
    public function submitSelfSignup(array $data): TradeApplication;

    public function approveApplication(
        TradeApplication $application,
        User $admin,
        ?string $reviewNotes = null,
    ): TradeApplication;

    public function rejectApplication(
        TradeApplication $application,
        User $admin,
        ?string $reviewNotes = null,
        bool $notifyApplicant = false,
    ): TradeApplication;

    public function findValidSetupApplication(string $rawToken): ?TradeApplication;

    public function completePasswordSetup(TradeApplication $application, string $password): User;

    public function sendPasswordResetLink(string $email): void;

    public function findValidPasswordResetUser(string $email, string $rawToken): ?User;

    public function completePasswordReset(User $user, string $rawToken, string $password): void;

    public function togglePartnerStatus(User $partner): User;

    public function pendingApplicationsCount(): int;
}
