@extends('layouts.dashboard')

@section('title', 'Trade Registration & Login Guide')

@section('content')
<div class="dash-head">
    <div class="dash-head-title">
        <h1>Trade Registration &amp; Login Guide</h1>
        <div class="dash-head-actions">
            <a class="btn" href="{{ route('dashboard.email-templates.index') }}">Edit Email Templates</a>
            <a class="btn primary" href="{{ route('dashboard.trade.applications.index') }}">Open Applications</a>
        </div>
    </div>
    <p class="dash-lead">Step-by-step process flow for inviting clients, approving trade registrations, and trader login.</p>
</div>

<div style="display:grid;gap:20px;">
    <div class="dash-card" style="padding:24px;">
        <h2 style="margin-top:0;font-size:17px;color:var(--dash-ink);">1. Invited Existing Customer Flow</h2>
        <ol style="margin:12px 0 0;padding-left:20px;line-height:1.8;color:var(--dash-ink);font-size:14px;">
            <li><strong>Admin sends invitation:</strong> Go to <em>Trade &rarr; Invitations</em> and send a single or bulk CSV invitation. The client receives the <code>Trade Partner Invitation</code> email containing a <strong>Become a Trade Partner</strong> link (valid for 7 days).</li>
            <li><strong>Client completes registration form:</strong> Clicking the link opens the pre-filled registration form (<code>/trade/invite/{token}</code>). Once submitted, the client receives the <code>Trade Registration Under Review</code> email and admins receive a notification.</li>
            <li><strong>Admin approves registration:</strong> Go to <em>Trade &rarr; Applications</em>, verify the client's details (e.g. MYOB/Xero record), and click <strong>Approve</strong>.</li>
            <li><strong>Client sets password:</strong> The client receives the <code>Trade Application Approved</code> email with a <strong>Set Your Password</strong> link (<code>/trade/setup/{token}</code>) for their registered email.</li>
            <li><strong>Registration complete &amp; login:</strong> Once the password is saved, the client receives the <code>Trade Registration Successful</code> email and can log in at <a href="{{ route('trade-login') }}" target="_blank" style="color:var(--accent);">/trade-login</a> using their email and new password.</li>
        </ol>
    </div>

    <div class="dash-card" style="padding:24px;">
        <h2 style="margin-top:0;font-size:17px;color:var(--dash-ink);">2. New Trade Applicant (Self-Signup) Flow</h2>
        <ol style="margin:12px 0 0;padding-left:20px;line-height:1.8;color:var(--dash-ink);font-size:14px;">
            <li><strong>Applicant submits request:</strong> On <a href="{{ route('trade-login', ['tab' => 'apply']) }}" target="_blank" style="color:var(--accent);">/trade-login</a>, the applicant selects the <strong>Request Trade Account</strong> tab and submits their business details.</li>
            <li><strong>Under review notification:</strong> The applicant immediately receives the <code>Trade Registration Under Review</code> email, and admins receive an alert email.</li>
            <li><strong>Admin approval &amp; password setup:</strong> An admin approves the application in <em>Trade &rarr; Applications</em>, triggering the <code>Trade Application Approved</code> email. Once the applicant sets their password, they receive <code>Trade Registration Successful</code> and can log in at <code>/trade-login</code>.</li>
        </ol>
    </div>

    <div class="dash-card" style="padding:24px;">
        <h2 style="margin-top:0;font-size:17px;color:var(--dash-ink);">3. Trader Login &amp; Forgot Password Flow</h2>
        <ol style="margin:12px 0 0;padding-left:20px;line-height:1.8;color:var(--dash-ink);font-size:14px;">
            <li><strong>Standard Login:</strong> Approved trade partners sign in at <a href="{{ route('trade-login') }}" target="_blank" style="color:var(--accent);">/trade-login</a> using their approved email and password. Inactive trade accounts are blocked from signing in and can be toggled in <em>Trade &rarr; Trade Partners</em>.</li>
            <li><strong>Forgot Password:</strong> Clicking <strong>Forgot password?</strong> on <code>/trade-login</code> opens <code>/trade/forgot-password</code>. Submitting their email sends the <code>Trade Password Reset Link</code> email (valid for 60 minutes).</li>
            <li><strong>Password Reset Confirmation:</strong> After resetting their password at <code>/trade/reset-password/{token}</code>, the trader receives the <code>Trade Password Reset Successful</code> email confirming they can now log in to the Trade Portal.</li>
        </ol>
    </div>
</div>
@endsection
