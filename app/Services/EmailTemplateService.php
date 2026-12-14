<?php

namespace App\Services;

use App\Enums\EnquiryType;
use App\Mail\DynamicNotificationMail;
use App\Models\EmailTemplate;
use App\Models\Enquiry;
use App\Models\ProductDatasheetExport;
use App\Services\Contracts\IEmailTemplateService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailTemplateService implements IEmailTemplateService
{
    public const KEY_CONTACT = 'contact_enquiry';

    public const KEY_PRODUCT = 'product_enquiry';

    public const KEY_QUOTE = 'quote_request';

    public const KEY_DATASHEET = 'datasheet_download';

    public const KEY_TRADE_INVITATION = 'trade_invitation';

    public const KEY_TRADE_UNDER_REVIEW = 'trade_registration_under_review';

    public const KEY_TRADE_ADMIN_ALERT = 'trade_application_admin_alert';

    public const KEY_TRADE_APPROVED = 'trade_application_approved';

    public const KEY_TRADE_REJECTED = 'trade_application_rejected';

    public const KEY_TRADE_SUCCESSFUL = 'trade_registration_successful';

    public const KEY_TRADE_PASSWORD_RESET_LINK = 'trade_password_reset_link';

    public const KEY_TRADE_PASSWORD_RESET_SUCCESSFUL = 'trade_password_reset_successful';

    public const KEY_TRADE_ORDER_CONFIRMATION = 'trade_order_confirmation';

    public const KEY_TRADE_ORDER_ADMIN_ALERT = 'trade_order_admin_alert';

    /**
     * @return Collection<int, EmailTemplate>
     */
    public function all(): Collection
    {
        $this->ensureDefaultTemplatesExist();

        return EmailTemplate::query()->orderBy('id')->get();
    }

    public function findByKey(string $key): ?EmailTemplate
    {
        return EmailTemplate::query()->where('key', $key)->first();
    }

    public function getOrCreate(string $key): EmailTemplate
    {
        $template = $this->findByKey($key);

        if ($template !== null) {
            return $template;
        }

        $defaults = $this->defaultTemplates();

        if (! isset($defaults[$key])) {
            throw new \InvalidArgumentException("Unknown email template key [{$key}].");
        }

        return EmailTemplate::query()->create($defaults[$key]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(EmailTemplate $template, array $data): EmailTemplate
    {
        $template->update([
            'recipient_emails' => trim((string) ($data['recipient_emails'] ?? $template->recipient_emails)),
            'subject' => trim((string) ($data['subject'] ?? $template->subject)),
            'body_html' => (string) ($data['body_html'] ?? $template->body_html),
            'is_active' => isset($data['is_active']) ? (bool) $data['is_active'] : $template->is_active,
        ]);

        return $template;
    }

    public function resetToDefault(EmailTemplate $template): EmailTemplate
    {
        $defaults = $this->defaultTemplates();

        if (isset($defaults[$template->key])) {
            $default = $defaults[$template->key];
            $template->update([
                'name' => $default['name'],
                'description' => $default['description'],
                'subject' => $default['subject'],
                'body_html' => $default['body_html'],
                'available_tokens' => $default['available_tokens'],
            ]);
        }

        return $template;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{subject: string, body_html: string, recipients: list<string>}
     */
    public function preview(EmailTemplate $template, array $data = []): array
    {
        $sampleData = array_merge($this->sampleDataFor($template->key), $data);

        return [
            'subject' => $template->renderSubject($sampleData),
            'body_html' => $template->renderBody($sampleData),
            'recipients' => $template->recipientList(),
        ];
    }

    public function sendTest(EmailTemplate $template, string $recipientEmail): void
    {
        $preview = $this->preview($template);

        Mail::to($recipientEmail)->send(new DynamicNotificationMail(
            renderedSubject: '[TEST] '.$preview['subject'],
            renderedHtml: $preview['body_html'],
            replyToEmail: null,
            replyToName: 'Azoogi Test Mailer',
        ));
    }

    public function sendEnquiryNotification(Enquiry $enquiry): bool
    {
        $key = match ($enquiry->type) {
            EnquiryType::Contact => self::KEY_CONTACT,
            EnquiryType::Product => self::KEY_PRODUCT,
            EnquiryType::Quote => self::KEY_QUOTE,
        };

        try {
            $template = $this->getOrCreate($key);

            if (! $template->is_active) {
                return false;
            }

            $recipients = $template->recipientList();

            if (empty($recipients)) {
                return false;
            }

            $data = $this->buildEnquiryTokens($enquiry);
            $subject = $template->renderSubject($data);
            $body = $template->renderBody($data);

            Mail::to($recipients)->send(new DynamicNotificationMail(
                renderedSubject: $subject,
                renderedHtml: $body,
                replyToEmail: $enquiry->email,
                replyToName: $enquiry->name,
            ));

            return true;
        } catch (Throwable $e) {
            Log::error("Failed to send enquiry notification [{$enquiry->id}]: ".$e->getMessage(), [
                'exception' => $e,
            ]);

            return false;
        }
    }

    /**
     * @param  string|list<string>  $recipients
     * @param  array<string, mixed>  $tokens
     * @param  list<array{path: string, name?: string}>  $attachments
     */
    public function sendTemplateTo(
        string $key,
        string|array $recipients,
        array $tokens = [],
        ?string $replyToEmail = null,
        ?string $replyToName = null,
        array $attachments = [],
    ): bool {
        try {
            $template = $this->getOrCreate($key);

            if (! $template->is_active) {
                return false;
            }

            $recipientList = is_array($recipients) ? $recipients : [$recipients];
            $recipientList = array_values(array_filter(array_map('trim', $recipientList)));

            if ($recipientList === []) {
                return false;
            }

            $data = $this->mergeBaseTokens($tokens);
            $subject = $template->renderSubject($data);
            $body = $template->renderBody($data);

            Mail::to($recipientList)->send(new DynamicNotificationMail(
                renderedSubject: $subject,
                renderedHtml: $body,
                replyToEmail: $replyToEmail,
                replyToName: $replyToName,
                attachmentPaths: $attachments,
            ));

            return true;
        } catch (Throwable $e) {
            Log::error("Failed to send template [{$key}]: ".$e->getMessage(), [
                'exception' => $e,
            ]);

            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $tokens
     * @param  list<array{path: string, name?: string}>  $attachments
     */
    public function sendTemplateToConfiguredRecipients(
        string $key,
        array $tokens = [],
        ?string $replyToEmail = null,
        ?string $replyToName = null,
        array $attachments = [],
    ): bool {
        try {
            $template = $this->getOrCreate($key);

            if (! $template->is_active) {
                return false;
            }

            $recipients = $template->recipientList();

            if ($recipients === []) {
                $fallback = trim((string) config('mail.sales_address', ''));
                $recipients = $fallback !== '' ? [$fallback] : [];
            }

            if ($recipients === []) {
                return false;
            }

            return $this->sendTemplateTo($key, $recipients, $tokens, $replyToEmail, $replyToName, $attachments);
        } catch (Throwable $e) {
            Log::error("Failed to send configured template [{$key}]: ".$e->getMessage(), [
                'exception' => $e,
            ]);

            return false;
        }
    }

    public function sendDatasheetNotification(ProductDatasheetExport $export): bool
    {
        try {
            $template = $this->getOrCreate(self::KEY_DATASHEET);

            if (! $template->is_active) {
                return false;
            }

            $recipients = $template->recipientList();

            if (empty($recipients)) {
                return false;
            }

            $data = $this->buildDatasheetTokens($export);
            $subject = $template->renderSubject($data);
            $body = $template->renderBody($data);

            Mail::to($recipients)->send(new DynamicNotificationMail(
                renderedSubject: $subject,
                renderedHtml: $body,
                replyToEmail: null,
                replyToName: $export->person_name ?: 'Azoogi Visitor',
            ));

            return true;
        } catch (Throwable $e) {
            Log::error("Failed to send datasheet notification [{$export->id}]: ".$e->getMessage(), [
                'exception' => $e,
            ]);

            return false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildEnquiryTokens(Enquiry $enquiry): array
    {
        $payload = is_array($enquiry->payload) ? $enquiry->payload : [];
        $tz = config('app.timezone', 'UTC');
        $date = $enquiry->created_at ? $enquiry->created_at->timezone($tz)->format('d/m/Y h:i A') : now()->format('d/m/Y h:i A');

        $productsTable = $this->formatProductsTable($payload['products'] ?? []);

        return [
            'name' => (string) ($enquiry->name ?: 'N/A'),
            'email' => (string) ($enquiry->email ?: 'N/A'),
            'phone' => (string) ($enquiry->phone ?: 'N/A'),
            'company' => (string) ($enquiry->company ?: 'N/A'),
            'message' => nl2br(e((string) ($enquiry->message ?: 'None provided'))),
            'project' => (string) ($payload['project'] ?? 'N/A'),
            'location' => (string) ($payload['location'] ?? 'N/A'),
            'stage' => (string) ($payload['stage'] ?? 'N/A'),
            'specification' => nl2br(e((string) ($payload['specification'] ?? 'None specified'))),
            'role' => (string) ($payload['role'] ?? 'N/A'),
            'contact_method' => (string) ($payload['method'] ?? 'Email'),
            'suburb' => (string) ($payload['suburb'] ?? 'N/A'),
            'description' => nl2br(e((string) ($payload['description'] ?? 'None provided'))),
            'products_table' => $productsTable,
            'ip_address' => (string) ($enquiry->ip_address ?: 'Unknown'),
            'country' => (string) ($enquiry->country ?: 'Unknown'),
            'device' => device_name($enquiry->user_agent) ?: 'Unknown',
            'submitted_at' => $date,
            'dashboard_url' => url('/dashboard/enquiries/'.$enquiry->type->menuSlug()),
            'site_url' => config('app.url'),
            'app_name' => config('app.name', 'Azoogi'),
            'logo_url' => $this->emailLogoUrl(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDatasheetTokens(ProductDatasheetExport $export): array
    {
        $export->loadMissing('product');
        $tz = config('app.timezone', 'UTC');
        $date = $export->created_at ? $export->created_at->timezone($tz)->format('d/m/Y h:i A') : now()->format('d/m/Y h:i A');

        $configuration = is_array($export->configuration) ? $export->configuration : [];
        $specsTable = $this->formatSpecsTable($configuration['specifications'] ?? []);

        return [
            'person_name' => (string) ($export->person_name ?: 'Anonymous Visitor'),
            'project_name' => (string) ($export->project_name ?: 'General Enquiry'),
            'product_name' => (string) ($export->product_name ?: 'Custom Product'),
            'product_code' => (string) ($export->product_code ?: 'N/A'),
            'specifications_table' => $specsTable,
            'datasheet_url' => route('products.datasheet.show', ['export' => $export, 'print' => 1]),
            'ip_address' => (string) ($export->ip_address ?: 'Unknown'),
            'country' => (string) ($export->country ?: 'Unknown'),
            'device' => device_name($export->user_agent) ?: 'Unknown',
            'downloaded_at' => $date,
            'dashboard_url' => url('/dashboard/datasheets/exports'),
            'site_url' => config('app.url'),
            'app_name' => config('app.name', 'Azoogi'),
            'logo_url' => $this->emailLogoUrl(),
        ];
    }

    private function formatProductsTable(mixed $products): string
    {
        if (is_string($products)) {
            $trimmed = trim($products);

            if ($trimmed === '') {
                return '<p style="color:#666;font-style:italic;margin:8px 0;">No specific products selected.</p>';
            }

            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                $products = $decoded;
            } else {
                return '<div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;padding:12px 16px;margin:12px 0;font-size:14px;color:#111;line-height:1.6;">'.nl2br(e($trimmed)).'</div>';
            }
        }

        if (! is_array($products) || empty($products)) {
            return '<p style="color:#666;font-style:italic;margin:8px 0;">No specific products selected.</p>';
        }

        $html = '<table style="width:100%;border-collapse:collapse;margin:12px 0;font-size:14px;border:1px solid #e5e7eb;">';
        $html .= '<thead><tr style="background:#f3f4f6;text-align:left;">';
        $html .= '<th style="padding:10px 14px;border-bottom:1px solid #e5e7eb;color:#111;">Product</th>';
        $html .= '<th style="padding:10px 14px;border-bottom:1px solid #e5e7eb;color:#111;">Code / SKU</th>';
        $html .= '<th style="padding:10px 14px;border-bottom:1px solid #e5e7eb;color:#111;text-align:center;">Qty</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($products as $item) {
            if (is_string($item)) {
                $html .= '<tr style="border-bottom:1px solid #f0f0f0;">';
                $html .= '<td colspan="3" style="padding:10px 14px;color:#111;">'.e($item).'</td>';
                $html .= '</tr>';

                continue;
            }

            if (! is_array($item)) {
                continue;
            }

            $name = e((string) ($item['name'] ?? $item['title'] ?? 'Product'));
            $code = e((string) ($item['code'] ?? $item['sku'] ?? $item['model'] ?? '-'));
            $qty = (int) ($item['qty'] ?? $item['quantity'] ?? 1);

            $html .= '<tr style="border-bottom:1px solid #f0f0f0;">';
            $html .= '<td style="padding:10px 14px;color:#111;font-weight:500;">'.$name.'</td>';
            $html .= '<td style="padding:10px 14px;color:#666;">'.$code.'</td>';
            $html .= '<td style="padding:10px 14px;color:#111;text-align:center;font-weight:600;">'.$qty.'</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        return $html;
    }

    private function formatSpecsTable(mixed $specs): string
    {
        if (! is_array($specs) || empty($specs)) {
            return '<p style="color:#666;font-style:italic;margin:8px 0;">No custom specifications configured.</p>';
        }

        $html = '<table style="width:100%;border-collapse:collapse;margin:12px 0;font-size:13px;border:1px solid #e5e7eb;">';
        $html .= '<tbody>';

        foreach ($specs as $row) {
            if (! is_array($row)) {
                continue;
            }

            $label = e((string) ($row['label'] ?? ''));
            $value = e((string) ($row['value'] ?? ''));

            if ($label === '' || $value === '') {
                continue;
            }

            $html .= '<tr style="border-bottom:1px solid #f0f0f0;">';
            $html .= '<td style="padding:8px 12px;background:#f9fafb;color:#4b5563;font-weight:600;width:35%;">'.$label.'</td>';
            $html .= '<td style="padding:8px 12px;color:#111827;">'.$value.'</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        return $html;
    }

    private function ensureDefaultTemplatesExist(): void
    {
        foreach ($this->defaultTemplates() as $key => $attributes) {
            EmailTemplate::query()->firstOrCreate(['key' => $key], $attributes);
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function defaultTemplates(): array
    {
        return [
            self::KEY_CONTACT => [
                'key' => self::KEY_CONTACT,
                'name' => 'Contact Enquiry Notification',
                'description' => 'Sent to administration when a visitor submits the website Contact form.',
                'recipient_emails' => 'adrian@azoogi.com',
                'subject' => 'New Contact Enquiry from {{name}}',
                'available_tokens' => [
                    'name', 'email', 'company', 'message',
                    'ip_address', 'country', 'device', 'submitted_at',
                    'dashboard_url', 'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    title: 'New Contact Enquiry',
                    badge: 'Contact Form',
                    content: '
                    <p style="font-size:15px;color:#333;margin-top:0;margin-bottom:20px;">You have received a new contact inquiry submitted via the Azoogi website.</p>
                    
                    <table style="width:100%;border-collapse:collapse;margin-bottom:24px;font-size:14px;">
                        <tr><td style="padding:9px 0;color:#777;width:120px;border-bottom:1px solid #eee;">Name</td><td style="padding:9px 0;color:#111;font-weight:600;border-bottom:1px solid #eee;">{{name}}</td></tr>
                        <tr><td style="padding:9px 0;color:#777;border-bottom:1px solid #eee;">Email</td><td style="padding:9px 0;color:#111;border-bottom:1px solid #eee;"><a href="mailto:{{email}}" style="color:#2d7a1e;text-decoration:none;">{{email}}</a></td></tr>
                        <tr><td style="padding:9px 0;color:#777;border-bottom:1px solid #eee;">Company</td><td style="padding:9px 0;color:#111;border-bottom:1px solid #eee;">{{company}}</td></tr>
                        <tr><td style="padding:9px 0;color:#777;vertical-align:top;border-bottom:1px solid #eee;">Message</td><td style="padding:9px 0;color:#111;line-height:1.6;border-bottom:1px solid #eee;">{{message}}</td></tr>
                    </table>

                    <div style="background:#f8f9fa;border-radius:6px;padding:14px 18px;margin-bottom:24px;font-size:12px;color:#666;">
                        <strong>Visitor Info:</strong> {{ip_address}} ({{country}}) &bull; {{device}} &bull; {{submitted_at}}
                    </div>

                    <div style="text-align:center;margin-top:28px;">
                        <a href="{{dashboard_url}}" style="display:inline-block;background:#0b0b0b;color:#ffffff;padding:12px 28px;font-size:14px;font-weight:600;border-radius:6px;text-decoration:none;letter-spacing:0.5px;">View in Dashboard &rarr;</a>
                    </div>
                    '
                ),
                'is_active' => true,
            ],

            self::KEY_PRODUCT => [
                'key' => self::KEY_PRODUCT,
                'name' => 'Product Enquiry Notification',
                'description' => 'Sent to sales team when a visitor requests information on a specific product.',
                'recipient_emails' => (string) config('mail.sales_address', 'sales@azoogi.com'),
                'subject' => 'New Product Enquiry from {{name}} - {{project}}',
                'available_tokens' => [
                    'name', 'email', 'company', 'project', 'specification', 'message',
                    'ip_address', 'country', 'device', 'submitted_at',
                    'dashboard_url', 'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    title: 'New Product Enquiry',
                    badge: 'Product Specification',
                    content: '
                    <p style="font-size:15px;color:#333;margin-top:0;margin-bottom:20px;">A new product inquiry was submitted via the product detail page.</p>
                    
                    <table style="width:100%;border-collapse:collapse;margin-bottom:24px;font-size:14px;">
                        <tr><td style="padding:9px 0;color:#777;width:120px;border-bottom:1px solid #eee;">Name</td><td style="padding:9px 0;color:#111;font-weight:600;border-bottom:1px solid #eee;">{{name}}</td></tr>
                        <tr><td style="padding:9px 0;color:#777;border-bottom:1px solid #eee;">Email</td><td style="padding:9px 0;color:#111;border-bottom:1px solid #eee;"><a href="mailto:{{email}}" style="color:#2d7a1e;text-decoration:none;">{{email}}</a></td></tr>
                        <tr><td style="padding:9px 0;color:#777;border-bottom:1px solid #eee;">Company</td><td style="padding:9px 0;color:#111;border-bottom:1px solid #eee;">{{company}}</td></tr>
                        <tr><td style="padding:9px 0;color:#777;border-bottom:1px solid #eee;">Project</td><td style="padding:9px 0;color:#111;font-weight:600;border-bottom:1px solid #eee;">{{project}}</td></tr>
                        <tr><td style="padding:9px 0;color:#777;vertical-align:top;border-bottom:1px solid #eee;">Specification</td><td style="padding:9px 0;color:#111;line-height:1.6;border-bottom:1px solid #eee;">{{specification}}</td></tr>
                        <tr><td style="padding:9px 0;color:#777;vertical-align:top;border-bottom:1px solid #eee;">Message</td><td style="padding:9px 0;color:#111;line-height:1.6;border-bottom:1px solid #eee;">{{message}}</td></tr>
                    </table>

                    <div style="background:#f8f9fa;border-radius:6px;padding:14px 18px;margin-bottom:24px;font-size:12px;color:#666;">
                        <strong>Visitor Info:</strong> {{ip_address}} ({{country}}) &bull; {{device}} &bull; {{submitted_at}}
                    </div>

                    <div style="text-align:center;margin-top:28px;">
                        <a href="{{dashboard_url}}" style="display:inline-block;background:#0b0b0b;color:#ffffff;padding:12px 28px;font-size:14px;font-weight:600;border-radius:6px;text-decoration:none;letter-spacing:0.5px;">View in Dashboard &rarr;</a>
                    </div>
                    '
                ),
                'is_active' => true,
            ],

            self::KEY_QUOTE => [
                'key' => self::KEY_QUOTE,
                'name' => 'Quote Request Notification',
                'description' => 'Sent to sales team when a client requests a quote with their bill of materials.',
                'recipient_emails' => (string) config('mail.sales_address', 'sales@azoogi.com'),
                'subject' => 'New Quote Request from {{name}}',
                'available_tokens' => [
                    'name', 'email', 'phone', 'role', 'contact_method', 'suburb',
                    'products_table', 'description',
                    'ip_address', 'country', 'device', 'submitted_at',
                    'dashboard_url', 'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    title: 'New Quote Request',
                    badge: 'Quote Bill of Materials',
                    content: '
                    <p style="font-size:15px;color:#333;margin-top:0;margin-bottom:20px;">A customer has submitted a request for quote on the Azoogi website.</p>
                    
                    <table style="width:100%;border-collapse:collapse;margin-bottom:20px;font-size:14px;">
                        <tr><td style="padding:9px 0;color:#777;width:130px;border-bottom:1px solid #eee;">Name</td><td style="padding:9px 0;color:#111;font-weight:600;border-bottom:1px solid #eee;">{{name}}</td></tr>
                        <tr><td style="padding:9px 0;color:#777;border-bottom:1px solid #eee;">Email</td><td style="padding:9px 0;color:#111;border-bottom:1px solid #eee;"><a href="mailto:{{email}}" style="color:#2d7a1e;text-decoration:none;">{{email}}</a></td></tr>
                        <tr><td style="padding:9px 0;color:#777;border-bottom:1px solid #eee;">Phone</td><td style="padding:9px 0;color:#111;border-bottom:1px solid #eee;"><a href="tel:{{phone}}" style="color:#2d7a1e;text-decoration:none;">{{phone}}</a></td></tr>
                        <tr><td style="padding:9px 0;color:#777;border-bottom:1px solid #eee;">Role / Industry</td><td style="padding:9px 0;color:#111;border-bottom:1px solid #eee;">{{role}}</td></tr>
                        <tr><td style="padding:9px 0;color:#777;border-bottom:1px solid #eee;">Contact Method</td><td style="padding:9px 0;color:#111;border-bottom:1px solid #eee;">{{contact_method}}</td></tr>
                        <tr><td style="padding:9px 0;color:#777;border-bottom:1px solid #eee;">Suburb / Retailer</td><td style="padding:9px 0;color:#111;border-bottom:1px solid #eee;">{{suburb}}</td></tr>
                        <tr><td style="padding:9px 0;color:#777;vertical-align:top;border-bottom:1px solid #eee;">Notes / Description</td><td style="padding:9px 0;color:#111;line-height:1.6;border-bottom:1px solid #eee;">{{description}}</td></tr>
                    </table>

                    <h3 style="font-size:15px;color:#111;margin:24px 0 8px 0;padding-bottom:6px;border-bottom:2px solid #67d04e;display:inline-block;">Requested Products</h3>
                    {{products_table}}

                    <div style="background:#f8f9fa;border-radius:6px;padding:14px 18px;margin:24px 0;font-size:12px;color:#666;">
                        <strong>Visitor Info:</strong> {{ip_address}} ({{country}}) &bull; {{device}} &bull; {{submitted_at}}
                    </div>

                    <div style="text-align:center;margin-top:28px;">
                        <a href="{{dashboard_url}}" style="display:inline-block;background:#0b0b0b;color:#ffffff;padding:12px 28px;font-size:14px;font-weight:600;border-radius:6px;text-decoration:none;letter-spacing:0.5px;">Manage Enquiries &rarr;</a>
                    </div>
                    '
                ),
                'is_active' => true,
            ],

            self::KEY_DATASHEET => [
                'key' => self::KEY_DATASHEET,
                'name' => 'Custom Datasheet Download Notification',
                'description' => 'Sent to sales team when an architect or engineer customizes and exports a product datasheet.',
                'recipient_emails' => (string) config('mail.sales_address', 'sales@azoogi.com'),
                'subject' => 'Custom Datasheet Downloaded: {{product_name}}',
                'available_tokens' => [
                    'person_name', 'project_name', 'product_name', 'product_code',
                    'specifications_table', 'datasheet_url',
                    'ip_address', 'country', 'device', 'downloaded_at',
                    'dashboard_url', 'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    title: 'Custom Datasheet Generated',
                    badge: 'Datasheet Export',
                    content: '
                    <p style="font-size:15px;color:#333;margin-top:0;margin-bottom:20px;">A visitor has generated and downloaded a customized PDF datasheet for a project specification.</p>
                    
                    <table style="width:100%;border-collapse:collapse;margin-bottom:20px;font-size:14px;">
                        <tr><td style="padding:9px 0;color:#777;width:130px;border-bottom:1px solid #eee;">Prepared For</td><td style="padding:9px 0;color:#111;font-weight:600;border-bottom:1px solid #eee;">{{person_name}}</td></tr>
                        <tr><td style="padding:9px 0;color:#777;border-bottom:1px solid #eee;">Project Name</td><td style="padding:9px 0;color:#111;font-weight:600;border-bottom:1px solid #eee;">{{project_name}}</td></tr>
                        <tr><td style="padding:9px 0;color:#777;border-bottom:1px solid #eee;">Product Name</td><td style="padding:9px 0;color:#111;border-bottom:1px solid #eee;">{{product_name}}</td></tr>
                        <tr><td style="padding:9px 0;color:#777;border-bottom:1px solid #eee;">Product Code</td><td style="padding:9px 0;color:#111;font-family:monospace;font-weight:600;border-bottom:1px solid #eee;">{{product_code}}</td></tr>
                    </table>

                    <h3 style="font-size:15px;color:#111;margin:24px 0 8px 0;padding-bottom:6px;border-bottom:2px solid #67d04e;display:inline-block;">Configured Specifications</h3>
                    {{specifications_table}}

                    <div style="background:#f8f9fa;border-radius:6px;padding:14px 18px;margin:24px 0;font-size:12px;color:#666;">
                        <strong>Visitor Info:</strong> {{ip_address}} ({{country}}) &bull; {{device}} &bull; {{downloaded_at}}
                    </div>

                    <div style="text-align:center;margin-top:28px;">
                        <a href="{{datasheet_url}}" target="_blank" style="display:inline-block;background:#2d7a1e;color:#ffffff;padding:12px 28px;font-size:14px;font-weight:600;border-radius:6px;text-decoration:none;margin-right:10px;">View Exported Datasheet &rarr;</a>
                        <a href="{{dashboard_url}}" style="display:inline-block;background:#0b0b0b;color:#ffffff;padding:12px 28px;font-size:14px;font-weight:600;border-radius:6px;text-decoration:none;">Dashboard Exports</a>
                    </div>
                    '
                ),
                'is_active' => true,
            ],
            self::KEY_TRADE_INVITATION => [
                'key' => self::KEY_TRADE_INVITATION,
                'name' => 'Trade Partner Invitation',
                'description' => 'Sent to existing customers invited by an admin to register for the Azoogi Trade Portal.',
                'recipient_emails' => '',
                'subject' => 'You are invited to join the Azoogi Trade Portal',
                'available_tokens' => [
                    'name', 'company_name', 'email', 'invite_url', 'expires_in_days',
                    'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    'Trade Portal Invitation',
                    'Invitation',
                    '
                    <p style="font-size:15px;line-height:1.6;color:#333333;margin-top:0;">Hi <strong>{{name}}</strong>,</p>
                    <p style="font-size:15px;line-height:1.6;color:#333333;">You have been invited to register <strong>{{company_name}}</strong> for an Azoogi Trade Portal account.</p>
                    <p style="font-size:15px;line-height:1.6;color:#333333;">Click the button below to complete your trade registration details. Once submitted, our team will review and activate your account.</p>
                    <div style="margin-top:26px;text-align:center;">
                        <a href="{{invite_url}}" style="display:inline-block;background:#2d7a1e;color:#ffffff;padding:12px 28px;font-size:14px;font-weight:600;border-radius:6px;text-decoration:none;">Become a Trade Partner &rarr;</a>
                    </div>
                    <p style="font-size:13px;line-height:1.6;color:#666666;margin-top:22px;">This invitation link expires in {{expires_in_days}} days.</p>
                    '
                ),
                'is_active' => true,
            ],
            self::KEY_TRADE_UNDER_REVIEW => [
                'key' => self::KEY_TRADE_UNDER_REVIEW,
                'name' => 'Trade Registration Under Review',
                'description' => 'Sent to a trade applicant immediately after submitting the trade registration form.',
                'recipient_emails' => '',
                'subject' => 'Your Azoogi trade registration is under review',
                'available_tokens' => [
                    'name', 'company_name', 'email',
                    'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    'Trade Registration Under Review',
                    'Under Review',
                    '
                    <p style="font-size:15px;line-height:1.6;color:#333333;margin-top:0;">Hi <strong>{{name}}</strong>,</p>
                    <p style="font-size:15px;line-height:1.6;color:#333333;">Thank you for submitting your trade registration for <strong>{{company_name}}</strong> ({{email}}).</p>
                    <p style="font-size:15px;line-height:1.6;color:#333333;">Your application is currently <strong>under review</strong> by our team. We will send you an update shortly once your account has been approved.</p>
                    '
                ),
                'is_active' => true,
            ],
            self::KEY_TRADE_ADMIN_ALERT => [
                'key' => self::KEY_TRADE_ADMIN_ALERT,
                'name' => 'New Trade Application (Admin Alert)',
                'description' => 'Sent to administration when a new trade registration is submitted for approval.',
                'recipient_emails' => 'adrian@azoogi.com',
                'subject' => 'New Trade Application: {{company_name}} ({{name}})',
                'available_tokens' => [
                    'name', 'company_name', 'email', 'source', 'review_url',
                    'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    'New Trade Application Received',
                    'Admin Review',
                    '
                    <p style="font-size:15px;line-height:1.6;color:#333333;margin-top:0;">A new trade registration has been submitted and is awaiting approval.</p>
                    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin:20px 0;border:1px solid #ececec;border-radius:6px;overflow:hidden;">
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;width:35%;font-size:13px;color:#555555;">Contact Name</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{name}}</td></tr>
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;font-size:13px;color:#555555;">Company</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{company_name}}</td></tr>
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;font-size:13px;color:#555555;">Email</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{email}}</td></tr>
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;font-size:13px;color:#555555;">Source</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{source}}</td></tr>
                    </table>
                    <div style="margin-top:24px;text-align:center;">
                        <a href="{{review_url}}" style="display:inline-block;background:#0b0b0b;color:#ffffff;padding:12px 28px;font-size:14px;font-weight:600;border-radius:6px;text-decoration:none;">Review Application &rarr;</a>
                    </div>
                    '
                ),
                'is_active' => true,
            ],
            self::KEY_TRADE_APPROVED => [
                'key' => self::KEY_TRADE_APPROVED,
                'name' => 'Trade Application Approved — Set Password',
                'description' => 'Sent to the trade partner when an admin approves their registration so they can set their password.',
                'recipient_emails' => '',
                'subject' => 'Your Azoogi Trade Account is approved — set your password',
                'available_tokens' => [
                    'name', 'company_name', 'email', 'setup_url', 'expires_in_days',
                    'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    'Trade Application Approved',
                    'Approved',
                    '
                    <p style="font-size:15px;line-height:1.6;color:#333333;margin-top:0;">Hi <strong>{{name}}</strong>,</p>
                    <p style="font-size:15px;line-height:1.6;color:#333333;">Great news — your trade partner registration for <strong>{{company_name}}</strong> has been approved.</p>
                    <p style="font-size:15px;line-height:1.6;color:#333333;">Please set a password for your trade login (<strong>{{email}}</strong>) using the link below:</p>
                    <div style="margin-top:26px;text-align:center;">
                        <a href="{{setup_url}}" style="display:inline-block;background:#2d7a1e;color:#ffffff;padding:12px 28px;font-size:14px;font-weight:600;border-radius:6px;text-decoration:none;">Set Your Password &rarr;</a>
                    </div>
                    <p style="font-size:13px;line-height:1.6;color:#666666;margin-top:22px;">This password setup link expires in {{expires_in_days}} days.</p>
                    '
                ),
                'is_active' => true,
            ],
            self::KEY_TRADE_SUCCESSFUL => [
                'key' => self::KEY_TRADE_SUCCESSFUL,
                'name' => 'Trade Registration Successful',
                'description' => 'Sent to the trade partner after they set their initial password, confirming they can log in.',
                'recipient_emails' => '',
                'subject' => 'Welcome to Azoogi Trade Portal — registration complete',
                'available_tokens' => [
                    'name', 'company_name', 'email', 'login_url',
                    'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    'Trade Registration Successful',
                    'Active',
                    '
                    <p style="font-size:15px;line-height:1.6;color:#333333;margin-top:0;">Hi <strong>{{name}}</strong>,</p>
                    <p style="font-size:15px;line-height:1.6;color:#333333;">Your trade registration is now complete. You can log in to the Azoogi Trade Portal using <strong>{{email}}</strong> and the password you just set.</p>
                    <div style="margin-top:26px;text-align:center;">
                        <a href="{{login_url}}" style="display:inline-block;background:#2d7a1e;color:#ffffff;padding:12px 28px;font-size:14px;font-weight:600;border-radius:6px;text-decoration:none;">Log In to Trade Portal &rarr;</a>
                    </div>
                    '
                ),
                'is_active' => true,
            ],
            self::KEY_TRADE_PASSWORD_RESET_LINK => [
                'key' => self::KEY_TRADE_PASSWORD_RESET_LINK,
                'name' => 'Trade Password Reset Link',
                'description' => 'Sent to a trade partner when they request a password reset.',
                'recipient_emails' => '',
                'subject' => 'Reset your Azoogi Trade Portal password',
                'available_tokens' => [
                    'name', 'email', 'reset_url', 'expires_in_minutes',
                    'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    'Reset Your Password',
                    'Password Reset',
                    '
                    <p style="font-size:15px;line-height:1.6;color:#333333;margin-top:0;">Hi <strong>{{name}}</strong>,</p>
                    <p style="font-size:15px;line-height:1.6;color:#333333;">We received a request to reset the password for your Azoogi Trade Portal account (<strong>{{email}}</strong>).</p>
                    <div style="margin-top:26px;text-align:center;">
                        <a href="{{reset_url}}" style="display:inline-block;background:#2d7a1e;color:#ffffff;padding:12px 28px;font-size:14px;font-weight:600;border-radius:6px;text-decoration:none;">Reset Password &rarr;</a>
                    </div>
                    <p style="font-size:13px;line-height:1.6;color:#666666;margin-top:22px;">This link will expire in {{expires_in_minutes}} minutes. If you did not request a reset, you can safely ignore this email.</p>
                    '
                ),
                'is_active' => true,
            ],
            self::KEY_TRADE_PASSWORD_RESET_SUCCESSFUL => [
                'key' => self::KEY_TRADE_PASSWORD_RESET_SUCCESSFUL,
                'name' => 'Trade Password Reset Successful',
                'description' => 'Sent to a trade partner after their password is reset, confirming they can log in.',
                'recipient_emails' => '',
                'subject' => 'Your Azoogi Trade Portal password has been reset',
                'available_tokens' => [
                    'name', 'email', 'login_url',
                    'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    'Password Reset Successful',
                    'Security',
                    '
                    <p style="font-size:15px;line-height:1.6;color:#333333;margin-top:0;">Hi <strong>{{name}}</strong>,</p>
                    <p style="font-size:15px;line-height:1.6;color:#333333;">Your password for <strong>{{email}}</strong> has been successfully reset. You can now log in to the Azoogi Trade Portal with your new password.</p>
                    <div style="margin-top:26px;text-align:center;">
                        <a href="{{login_url}}" style="display:inline-block;background:#2d7a1e;color:#ffffff;padding:12px 28px;font-size:14px;font-weight:600;border-radius:6px;text-decoration:none;">Log In to Trade Portal &rarr;</a>
                    </div>
                    '
                ),
                'is_active' => true,
            ],
            self::KEY_TRADE_REJECTED => [
                'key' => self::KEY_TRADE_REJECTED,
                'name' => 'Trade Application Declined',
                'description' => 'Optional notification sent if an admin declines a trade registration.',
                'recipient_emails' => '',
                'subject' => 'Update on your Azoogi Trade Portal application',
                'available_tokens' => [
                    'name', 'company_name', 'email', 'reason',
                    'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    'Trade Application Update',
                    'Update',
                    '
                    <p style="font-size:15px;line-height:1.6;color:#333333;margin-top:0;">Hi <strong>{{name}}</strong>,</p>
                    <p style="font-size:15px;line-height:1.6;color:#333333;">Thank you for applying for an Azoogi Trade Portal account for <strong>{{company_name}}</strong>.</p>
                    <p style="font-size:15px;line-height:1.6;color:#333333;">Unfortunately we are unable to approve your trade registration at this time. {{reason}}</p>
                    '
                ),
                'is_active' => true,
            ],
            self::KEY_TRADE_ORDER_CONFIRMATION => [
                'key' => self::KEY_TRADE_ORDER_CONFIRMATION,
                'name' => 'Trade Order Confirmation',
                'description' => 'Sent to a trade-terms customer after submitting a PO order or sales quote request.',
                'recipient_emails' => '',
                'subject' => 'Azoogi Trade Order Received — {{order_number}}',
                'available_tokens' => [
                    'name', 'company_name', 'email', 'order_number', 'po_number',
                    'submission_mode', 'subtotal', 'delivery_address', 'items_table', 'order_url',
                    'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    'Trade Order Received',
                    'Trade Order',
                    '
                    <p style="font-size:15px;line-height:1.6;color:#333333;margin-top:0;">Hi <strong>{{name}}</strong>,</p>
                    <p style="font-size:15px;line-height:1.6;color:#333333;">Thank you. We have received your trade submission for <strong>{{company_name}}</strong>.</p>
                    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin:18px 0;border:1px solid #ececec;border-radius:6px;overflow:hidden;">
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;width:35%;font-size:13px;color:#555555;">Order Reference</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{order_number}}</td></tr>
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;font-size:13px;color:#555555;">PO Number</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{po_number}}</td></tr>
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;font-size:13px;color:#555555;">Submission Type</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{submission_mode}}</td></tr>
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;font-size:13px;color:#555555;">Delivery Address</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{delivery_address}}</td></tr>
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;font-size:13px;color:#555555;">Estimated Subtotal</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{subtotal}}</td></tr>
                    </table>
                    {{items_table}}
                    <div style="margin-top:24px;text-align:center;">
                        <a href="{{order_url}}" style="display:inline-block;background:#2d7a1e;color:#ffffff;padding:12px 28px;font-size:14px;font-weight:600;border-radius:6px;text-decoration:none;">View Order Details &rarr;</a>
                    </div>
                    '
                ),
                'is_active' => true,
            ],
            self::KEY_TRADE_ORDER_ADMIN_ALERT => [
                'key' => self::KEY_TRADE_ORDER_ADMIN_ALERT,
                'name' => 'New Trade PO Order (Sales Alert)',
                'description' => 'Sent to sales/admin when a trade-terms customer submits a PO order or emails their cart.',
                'recipient_emails' => 'sales@azoogi.com',
                'subject' => 'New Trade {{submission_mode}}: {{order_number}} — {{company_name}}',
                'available_tokens' => [
                    'name', 'company_name', 'email', 'phone', 'order_number', 'po_number',
                    'submission_mode', 'subtotal', 'delivery_address', 'notes', 'items_table', 'dashboard_url',
                    'site_url', 'app_name', 'logo_url',
                ],
                'body_html' => $this->wrapLayout(
                    'New Trade Order / PO Submission',
                    'Sales Alert',
                    '
                    <p style="font-size:15px;line-height:1.6;color:#333333;margin-top:0;">A trade-terms customer has submitted a cart order.</p>
                    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin:18px 0;border:1px solid #ececec;border-radius:6px;overflow:hidden;">
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;width:35%;font-size:13px;color:#555555;">Order Reference</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{order_number}}</td></tr>
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;font-size:13px;color:#555555;">Company</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{company_name}}</td></tr>
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;font-size:13px;color:#555555;">Contact</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{name}} ({{email}} &middot; {{phone}})</td></tr>
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;font-size:13px;color:#555555;">PO Number</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{po_number}}</td></tr>
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;font-size:13px;color:#555555;">Delivery Address</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{delivery_address}}</td></tr>
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;font-size:13px;color:#555555;">Notes</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{notes}}</td></tr>
                        <tr><td style="padding:10px 14px;background:#f9fafb;font-weight:600;font-size:13px;color:#555555;">Estimated Subtotal</td><td style="padding:10px 14px;font-size:14px;color:#111111;">{{subtotal}}</td></tr>
                    </table>
                    {{items_table}}
                    <div style="margin-top:24px;text-align:center;">
                        <a href="{{dashboard_url}}" style="display:inline-block;background:#0b0b0b;color:#ffffff;padding:12px 28px;font-size:14px;font-weight:600;border-radius:6px;text-decoration:none;">View Order in Dashboard &rarr;</a>
                    </div>
                    '
                ),
                'is_active' => true,
            ],
        ];
    }

    private function wrapLayout(string $title, string $badge, string $content): string
    {
        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>'.htmlspecialchars($title).'</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f5;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;">
    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="table-layout:fixed;">
        <tr>
            <td align="center" style="padding:30px 15px;">
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width:620px;background:#ffffff;border-radius:10px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.06);border:1px solid #e4e4e7;">
                    <!-- Brand Header -->
                    <tr>
                        <td style="background-color:#0b0b0b;padding:22px 32px;text-align:left;">
                            <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td valign="middle">
                                        <a href="{{site_url}}" target="_blank" style="text-decoration:none;display:inline-block;">
                                            <img src="{{logo_url}}" alt="Azoogi" height="26" style="height:26px;max-height:30px;width:auto;display:block;border:0;" border="0">
                                        </a>
                                    </td>
                                    <td align="right" valign="middle">
                                        <span style="display:inline-block;background:rgba(255,255,255,0.12);color:#67d04e;padding:5px 12px;border-radius:20px;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;">'.htmlspecialchars($badge).'</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <!-- Main Body -->
                    <tr>
                        <td style="padding:32px 32px 28px 32px;background:#ffffff;">
                            <h1 style="font-size:20px;color:#111111;margin-top:0;margin-bottom:16px;font-weight:700;">'.htmlspecialchars($title).'</h1>
                            '.trim($content).'
                        </td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td style="background:#f9fafb;padding:20px 32px;border-top:1px solid #f0f0f0;text-align:center;font-size:12px;color:#9ca3af;">
                            <p style="margin:0 0 6px 0;">This is an automated notification from the <strong>{{app_name}}</strong> website system.</p>
                            <p style="margin:0;">&copy; '.date('Y').' Azoogi Pty Ltd. All rights reserved.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
    }

    /**
     * @param  array<string, mixed>  $tokens
     * @return array<string, mixed>
     */
    private function mergeBaseTokens(array $tokens): array
    {
        return array_merge([
            'site_url' => config('app.url'),
            'app_name' => config('app.name', 'Azoogi'),
            'logo_url' => $this->emailLogoUrl(),
        ], $tokens);
    }

    /**
     * @return array<string, mixed>
     */
    private function sampleDataFor(string $key): array
    {
        return [
            'name' => 'Adrian Vance',
            'person_name' => 'Adrian Vance',
            'email' => 'client@example.com',
            'phone' => '0412 345 678',
            'company' => 'Vance Architectural Studio',
            'company_name' => 'Vance Architectural Studio',
            'invite_url' => url('/trade/invite/sample-token'),
            'setup_url' => url('/trade/setup/sample-token'),
            'login_url' => url('/trade-login'),
            'reset_url' => url('/trade/reset-password/sample-token'),
            'review_url' => url('/dashboard/trade/applications'),
            'expires_in_days' => 7,
            'expires_in_minutes' => 60,
            'source' => 'Invited',
            'reason' => 'Please contact our sales team on 1300 641 261 for further details.',
            'project' => 'Bondi Waterfront Residence',
            'project_name' => 'Bondi Waterfront Residence',
            'specification' => "Product: Linear Recessed Profile\nFinish: Matt Black (RAL 9005)\nLength: 3200mm\nCCT: 3000K Warm White",
            'message' => 'Hi team, please advise lead time for 45 units delivered to Sydney site by end of month.',
            'role' => 'Architect / Lighting Designer',
            'contact_method' => 'Email',
            'suburb' => 'Bondi, NSW',
            'description' => 'Looking for quotes on linear strip profiles for a high-end residential build.',
            'product_name' => 'Slim 7 Surface Profile',
            'product_code' => 'AZG-SL7-BLK-30K',
            'products_table' => $this->formatProductsTable([
                ['name' => 'Slim 7 Surface Profile', 'code' => 'AZG-SL7-BLK', 'qty' => 12],
                ['name' => 'High Output COB Strip 24V 3000K', 'code' => 'AZG-COB-3K-24V', 'qty' => 30],
                ['name' => 'Casambi DALI Dimmer Driver 100W', 'code' => 'AZG-DRV-CAS-100', 'qty' => 6],
            ]),
            'specifications_table' => $this->formatSpecsTable([
                ['label' => 'Brand', 'value' => 'Azoogi'],
                ['label' => 'Dimensions', 'value' => '7mm x 15mm x 2000mm'],
                ['label' => 'Color Temperature', 'value' => '3000K Warm White'],
                ['label' => 'CRI', 'value' => 'CRI 90+'],
                ['label' => 'IP Rating', 'value' => 'IP65 Wet Rated'],
                ['label' => 'Control', 'value' => 'Casambi Bluetooth Mesh'],
            ]),
            'datasheet_url' => url('/products'),
            'ip_address' => '203.0.113.45',
            'country' => 'AU',
            'device' => 'Chrome on macOS',
            'submitted_at' => now()->format('d/m/Y h:i A'),
            'downloaded_at' => now()->format('d/m/Y h:i A'),
            'dashboard_url' => url('/dashboard/enquiries'),
            'site_url' => config('app.url'),
            'app_name' => config('app.name', 'Azoogi'),
            'logo_url' => $this->emailLogoUrl(),
        ];
    }

    private function emailLogoUrl(): string
    {
        $custom = trim((string) env('EMAIL_LOGO_URL', ''));

        if ($custom !== '') {
            return $custom;
        }

        return asset('assets/logo_white.png');
    }
}
