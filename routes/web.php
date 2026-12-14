<?php

use App\Http\Controllers\Api\ChatController as ApiChatController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Dashboard\AdminChatController;
use App\Http\Controllers\Dashboard\AiConfigController;
use App\Http\Controllers\Dashboard\CategoryController;
use App\Http\Controllers\Dashboard\ChatSessionController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\DatasheetTemplateController;
use App\Http\Controllers\Dashboard\DocumentationController;
use App\Http\Controllers\Dashboard\EmailTemplateController;
use App\Http\Controllers\Dashboard\EnquiryController;
use App\Http\Controllers\Dashboard\LlmFeedController;
use App\Http\Controllers\Dashboard\PageContentController;
use App\Http\Controllers\Dashboard\ProductAttributeController;
use App\Http\Controllers\Dashboard\ProductController;
use App\Http\Controllers\Dashboard\ProductDatasheetExportController;
use App\Http\Controllers\Dashboard\ProfileController;
use App\Http\Controllers\Dashboard\ProjectController;
use App\Http\Controllers\Dashboard\SectionController;
use App\Http\Controllers\Dashboard\StaffController;
use App\Http\Controllers\Dashboard\SyncController;
use App\Http\Controllers\Dashboard\TradeApplicationController;
use App\Http\Controllers\Dashboard\TradeGuideController;
use App\Http\Controllers\Dashboard\TradeInvitationController;
use App\Http\Controllers\Dashboard\TradeOrderController as DashboardTradeOrderController;
use App\Http\Controllers\Dashboard\TradePartnerController;
use App\Http\Controllers\ProductEnquiryController;
use App\Http\Controllers\QuoteRequestController;
use App\Http\Controllers\Site\LlmsTxtController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\ProductController as SiteProductController;
use App\Http\Controllers\Site\ProductDatasheetController;
use App\Http\Controllers\Site\ProductDetailController;
use App\Http\Controllers\Site\ProductImageController;
use App\Http\Controllers\Site\ProjectController as SiteProjectController;
use App\Http\Controllers\Site\QuoteProductController;
use App\Http\Controllers\Site\SitemapController;
use App\Http\Controllers\Trade\TradeOnboardingController;
use App\Http\Controllers\Trade\TradeOrderController;
use App\Http\Controllers\Trade\TradePasswordController;
use App\Http\Controllers\Trade\TradeProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'dashboard.access'])->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/', DashboardController::class)->name('home');
    Route::get('docs/{topic?}', [DocumentationController::class, 'index'])->name('docs.index');
    Route::get('settings', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('settings', [ProfileController::class, 'update'])->name('profile.update');

    Route::prefix('ai-copilot')->name('ai-copilot.')->group(function () {
        Route::post('init', [AdminChatController::class, 'init'])->name('init');
        Route::post('message', [AdminChatController::class, 'message'])->name('message');
        Route::post('clear', [AdminChatController::class, 'clear'])->name('clear');
    });

    Route::middleware('admin')->group(function () {
        Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('staff/create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
        Route::get('staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
        Route::put('staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
        Route::patch('staff/{staff}/status', [StaffController::class, 'toggleStatus'])->name('staff.toggle-status');

        Route::prefix('trade')->name('trade.')->group(function () {
            Route::get('applications', [TradeApplicationController::class, 'index'])->name('applications.index');
            Route::get('applications/{application}', [TradeApplicationController::class, 'show'])->name('applications.show');
            Route::post('applications/{application}/approve', [TradeApplicationController::class, 'approve'])->name('applications.approve');
            Route::post('applications/{application}/reject', [TradeApplicationController::class, 'reject'])->name('applications.reject');

            Route::get('invites', [TradeInvitationController::class, 'index'])->name('invites.index');
            Route::post('invites', [TradeInvitationController::class, 'store'])->name('invites.store');
            Route::post('invites/bulk', [TradeInvitationController::class, 'bulkStore'])->name('invites.bulk');
            Route::post('invites/{invitation}/resend', [TradeInvitationController::class, 'resend'])->name('invites.resend');
            Route::post('invites/{invitation}/revoke', [TradeInvitationController::class, 'revoke'])->name('invites.revoke');

            Route::get('partners', [TradePartnerController::class, 'index'])->name('partners.index');
            Route::patch('partners/{partner}/status', [TradePartnerController::class, 'toggleStatus'])->name('partners.toggle-status');
            Route::put('partners/{partner}/terms', [TradePartnerController::class, 'updateTerms'])->name('partners.update-terms');

            Route::get('orders', [DashboardTradeOrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [DashboardTradeOrderController::class, 'show'])->name('orders.show');
            Route::patch('orders/{order}/status', [DashboardTradeOrderController::class, 'updateStatus'])->name('orders.update-status');
            Route::get('orders/{order}/po', [DashboardTradeOrderController::class, 'downloadPo'])->name('orders.po');

            Route::get('guide', TradeGuideController::class)->name('guide');
        });

        Route::get('email-templates', [EmailTemplateController::class, 'index'])->name('email-templates.index');
        Route::get('email-templates/{emailTemplate}/edit', [EmailTemplateController::class, 'edit'])->name('email-templates.edit');
        Route::put('email-templates/{emailTemplate}', [EmailTemplateController::class, 'update'])->name('email-templates.update');
        Route::post('email-templates/{emailTemplate}/preview', [EmailTemplateController::class, 'preview'])->name('email-templates.preview');
        Route::post('email-templates/{emailTemplate}/test', [EmailTemplateController::class, 'test'])->name('email-templates.test');
        Route::post('email-templates/{emailTemplate}/reset', [EmailTemplateController::class, 'reset'])->name('email-templates.reset');
        Route::patch('email-templates/{emailTemplate}/toggle-status', [EmailTemplateController::class, 'toggleStatus'])->name('email-templates.toggle-status');

        Route::get('datasheet-templates', [DatasheetTemplateController::class, 'index'])->name('datasheet-templates.index');
        Route::get('datasheet-templates/create', [DatasheetTemplateController::class, 'create'])->name('datasheet-templates.create');
        Route::post('datasheet-templates', [DatasheetTemplateController::class, 'store'])->name('datasheet-templates.store');
        Route::get('datasheet-templates/{datasheetTemplate}/edit', [DatasheetTemplateController::class, 'edit'])->name('datasheet-templates.edit');
        Route::put('datasheet-templates/{datasheetTemplate}', [DatasheetTemplateController::class, 'update'])->name('datasheet-templates.update');
        Route::delete('datasheet-templates/{datasheetTemplate}', [DatasheetTemplateController::class, 'destroy'])->name('datasheet-templates.destroy');
        Route::patch('datasheet-templates/{datasheetTemplate}/activate', [DatasheetTemplateController::class, 'activate'])->name('datasheet-templates.activate');
        Route::post('datasheet-templates/{datasheetTemplate}/duplicate', [DatasheetTemplateController::class, 'duplicate'])->name('datasheet-templates.duplicate');
        Route::post('datasheet-templates/{datasheetTemplate}/reset', [DatasheetTemplateController::class, 'reset'])->name('datasheet-templates.reset');
        Route::match(['get', 'post'], 'datasheet-templates/preview/{datasheetTemplate?}', [DatasheetTemplateController::class, 'preview'])->name('datasheet-templates.preview');
    });

    Route::middleware('can.manage:enquiries')->group(function () {
        Route::get('enquiries/{type?}', [EnquiryController::class, 'index'])
            ->name('enquiries.index');
        Route::patch('enquiries/{enquiry}/status', [EnquiryController::class, 'updateStatus'])->name('enquiries.status');
        Route::delete('enquiries/{enquiry}', [EnquiryController::class, 'destroy'])->name('enquiries.destroy');

        Route::get('chat-sessions', [ChatSessionController::class, 'index'])->name('chat-sessions.index');
        Route::get('chat-sessions/{chatSession}', [ChatSessionController::class, 'show'])->name('chat-sessions.show');
        Route::patch('chat-sessions/{chatSession}/toggle-read', [ChatSessionController::class, 'toggleRead'])->name('chat-sessions.toggle-read');
        Route::patch('chat-sessions/{chatSession}/toggle-favorite', [ChatSessionController::class, 'toggleFavorite'])->name('chat-sessions.toggle-favorite');
        Route::post('chat-sessions/{chatSession}/convert-enquiry', [ChatSessionController::class, 'convertToEnquiry'])->name('chat-sessions.convert-enquiry');
        Route::delete('chat-sessions/{chatSession}', [ChatSessionController::class, 'destroy'])->name('chat-sessions.destroy');
    });

    Route::middleware('can.manage:products')->group(function () {
        Route::get('content/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('content/products/sync', [ProductController::class, 'sync'])->name('products.sync');
        Route::match(['get', 'post'], 'content/products/sync/stream', [ProductController::class, 'syncStream'])->name('products.sync.stream');
        Route::get('content/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('content/product-attributes', [ProductAttributeController::class, 'index'])->name('product-attributes.index');
        Route::get('sync', [SyncController::class, 'index'])->name('sync.index');
        Route::post('sync', [SyncController::class, 'sync'])->name('sync.trigger');
        Route::post('sync/audit', [SyncController::class, 'runAudit'])->name('sync.audit');
    });

    Route::middleware('can.manage:datasheet')->group(function () {
        Route::get('datasheets/exports', [ProductDatasheetExportController::class, 'index'])->name('datasheets.exports');
        Route::redirect('content/products/datasheets', '/dashboard/datasheets/exports');
    });

    Route::middleware('can.manage:projects')->group(function () {
        Route::get('content/projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('content/projects/create', [ProjectController::class, 'create'])->name('projects.create');
        Route::post('content/projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::patch('content/projects/reorder', [ProjectController::class, 'reorder'])->name('projects.reorder');
        Route::get('content/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('content/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::patch('content/projects/{project}/status', [ProjectController::class, 'toggleStatus'])->name('projects.toggle-status');
        Route::patch('content/projects/{project}/featured', [ProjectController::class, 'toggleFeatured'])->name('projects.toggle-featured');
        Route::delete('content/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    });

    Route::get('content/pages', [PageContentController::class, 'index'])
        ->name('pages.index');
    Route::get('content/pages/{page:slug}/preview', [PageContentController::class, 'preview'])
        ->middleware('can.manage')
        ->name('pages.preview');
    Route::get('content/pages/{page:slug}', [PageContentController::class, 'edit'])
        ->middleware('can.manage')
        ->name('pages.edit');
    Route::put('content/pages/{page:slug}', [PageContentController::class, 'update'])
        ->middleware('can.manage')
        ->name('pages.update');
    Route::patch('content/pages/{page:slug}/status', [PageContentController::class, 'toggleStatus'])
        ->middleware('can.manage')
        ->name('pages.toggle-status');

    Route::get('content/sections', [SectionController::class, 'index'])
        ->name('sections.index');
    Route::get('content/sections/{page:slug}', [SectionController::class, 'edit'])
        ->middleware('can.manage')
        ->name('sections.edit');
    Route::put('content/sections/{page:slug}', [SectionController::class, 'update'])
        ->middleware('can.manage')
        ->name('sections.update');

    Route::middleware('can.manage:pages')->group(function () {
        Route::get('ai/models', [AiConfigController::class, 'models'])->name('ai.models');
        Route::get('ai/config', [AiConfigController::class, 'models'])->name('ai.config');
        Route::get('ai/rates', [AiConfigController::class, 'rates'])->name('ai.rates');
        Route::put('ai/models', [AiConfigController::class, 'updateModels'])->name('ai.update');
        Route::post('ai/test-connection', [AiConfigController::class, 'testConnection'])->name('ai.test-connection');
        Route::post('ai/custom-provider', [AiConfigController::class, 'storeCustomProvider'])->name('ai.custom-provider.store');
        Route::delete('ai/custom-provider/{id}', [AiConfigController::class, 'deleteCustomProvider'])->name('ai.custom-provider.delete');

        Route::get('ai/widget', [AiConfigController::class, 'widget'])->name('ai.widget');
        Route::put('ai/widget', [AiConfigController::class, 'updateWidget'])->name('ai.widget.update');

        Route::get('ai/rules', [AiConfigController::class, 'rules'])->name('ai.rules');
        Route::post('ai/rules', [AiConfigController::class, 'storeRule'])->name('ai.rules.store');
        Route::put('ai/rules', [AiConfigController::class, 'updateRules'])->name('ai.rules.update');
        Route::patch('ai/rules/{id}/status', [AiConfigController::class, 'toggleRuleStatus'])->name('ai.rules.toggle-status');
        Route::delete('ai/rules/{id}', [AiConfigController::class, 'deleteRule'])->name('ai.rules.delete');

        Route::get('ai/context', [AiConfigController::class, 'context'])->name('ai.context');
        Route::post('ai/context', [AiConfigController::class, 'storeContext'])->name('ai.context.store');
        Route::put('ai/context', [AiConfigController::class, 'updateContext'])->name('ai.context.update');
        Route::patch('ai/context/{id}/status', [AiConfigController::class, 'toggleContextStatus'])->name('ai.context.toggle-status');
        Route::delete('ai/context/{id}', [AiConfigController::class, 'deleteContext'])->name('ai.context.delete');

        Route::get('ai/faqs', [AiConfigController::class, 'faqs'])->name('ai.faqs');
        Route::post('ai/faqs', [AiConfigController::class, 'storeFaq'])->name('ai.faqs.store');
        Route::patch('ai/faqs/{id}/status', [AiConfigController::class, 'toggleFaqStatus'])->name('ai.faqs.toggle-status');
        Route::delete('ai/faqs/{id}', [AiConfigController::class, 'deleteFaq'])->name('ai.faqs.delete');

        Route::get('ai/prompt', [AiConfigController::class, 'prompt'])->name('ai.prompt');
        Route::get('ai/knowledge', [AiConfigController::class, 'knowledge'])->name('ai.knowledge');
        Route::put('ai/knowledge', [AiConfigController::class, 'updateKnowledge'])->name('ai.knowledge.update');

        Route::get('content/llms', [LlmFeedController::class, 'index'])->name('llms.index');
        Route::put('content/llms', [LlmFeedController::class, 'update'])->name('llms.update');
        Route::post('content/llms/reset', [LlmFeedController::class, 'reset'])->name('llms.reset');
        Route::post('content/llms/generate', [LlmFeedController::class, 'generate'])->name('llms.generate');
    });
});

Route::get('/', [PageController::class, '__invoke'])->name('home');
Route::get('/about', [PageController::class, '__invoke'])->defaults('slug', 'about')->name('about');
Route::get('/solutions', [PageController::class, '__invoke'])->defaults('slug', 'solutions')->name('solutions');
Route::get('/casambi', [PageController::class, '__invoke'])->defaults('slug', 'casambi')->name('casambi');
Route::get('/silvair', [PageController::class, '__invoke'])->defaults('slug', 'silvair')->name('silvair');
Route::get('/dali-centre', [PageController::class, '__invoke'])->defaults('slug', 'dali-centre')->name('dali-centre');
Route::get('/madrix', [PageController::class, '__invoke'])->defaults('slug', 'madrix')->name('madrix');
Route::get('/ai-lighting', [PageController::class, '__invoke'])->defaults('slug', 'ai-lighting')->name('ai-lighting');
Route::get('/data-centre', [PageController::class, '__invoke'])->defaults('slug', 'data-centre')->name('data-centre');
Route::get('/contact', [PageController::class, '__invoke'])->defaults('slug', 'contact')->name('contact');
Route::get('/privacy', [PageController::class, '__invoke'])->defaults('slug', 'privacy')->name('privacy');
Route::get('/terms', [PageController::class, '__invoke'])->defaults('slug', 'terms')->name('terms');
Route::get('/warranty-returns', [PageController::class, '__invoke'])->defaults('slug', 'warranty-returns')->name('warranty-returns');
Route::get('/modern-slavery', [PageController::class, '__invoke'])->defaults('slug', 'modern-slavery')->name('modern-slavery');
Route::get('/home-owner', [PageController::class, '__invoke'])->defaults('slug', 'home-owner')->name('home-owner');
Route::get('/architect-designer', [PageController::class, '__invoke'])->defaults('slug', 'architect-designer')->name('architect-designer');
Route::get('/electrician-builder', [PageController::class, '__invoke'])->defaults('slug', 'electrician-builder')->name('electrician-builder');
Route::get('/wholesaler', [PageController::class, '__invoke'])->defaults('slug', 'wholesaler')->name('wholesaler');
Route::get('/projects', [SiteProjectController::class, 'index'])->name('projects');
Route::get('/projects/{slug}', [SiteProjectController::class, 'show'])->name('projects.show');
Route::get('/project-detail', [SiteProjectController::class, 'redirectLegacyDetail'])->name('project-detail');

Route::get('/products', [SiteProductController::class, 'index'])->name('products');
Route::get('/products/{identifier}.{format}', [ProductImageController::class, 'show'])
    ->where([
        'identifier' => '(?s).+',
        'format' => 'jpe?g|png|webp|JPE?G|PNG|WEBP',
    ])
    ->name('products.image');
Route::get('/products/{slug}', ProductDetailController::class)->where('slug', '(?s).+')->name('products.show');
Route::get('/product-detail', ProductDetailController::class)->name('product-detail');
Route::get('/led-strip-calculator', [PageController::class, '__invoke'])->defaults('slug', 'led-strip-calculator')->name('led-strip-calculator');
Route::get('/request-a-quote', [PageController::class, '__invoke'])->defaults('slug', 'request-a-quote')->name('request-a-quote');
Route::get('/trade-login', [TradeOnboardingController::class, 'showPortalLogin'])->name('trade-login');
Route::post('/trade/apply', [TradeOnboardingController::class, 'storeSelfSignup'])
    ->middleware('throttle:10,1')
    ->name('trade.apply.store');
Route::get('/trade/invite/{token}', [TradeOnboardingController::class, 'showInviteForm'])->name('trade.invite.show');
Route::post('/trade/invite/{token}', [TradeOnboardingController::class, 'storeInviteRegistration'])
    ->middleware('throttle:10,1')
    ->name('trade.invite.store');
Route::get('/trade/setup/{token}', [TradeOnboardingController::class, 'showPasswordSetup'])->name('trade.setup.show');
Route::post('/trade/setup/{token}', [TradeOnboardingController::class, 'storePasswordSetup'])->name('trade.setup.store');
Route::get('/trade/forgot-password', [TradePasswordController::class, 'showForgotForm'])->name('trade.password.request');
Route::post('/trade/forgot-password', [TradePasswordController::class, 'sendResetLink'])
    ->middleware('throttle:6,1')
    ->name('trade.password.email');
Route::get('/trade/reset-password/{token}', [TradePasswordController::class, 'showResetForm'])->name('trade.password.reset');
Route::post('/trade/reset-password', [TradePasswordController::class, 'resetPassword'])->name('trade.password.update');

Route::middleware('auth')->prefix('trade')->name('trade.')->group(function () {
    Route::get('profile', [TradeProfileController::class, 'show'])->name('profile');
    Route::put('profile', [TradeProfileController::class, 'update'])->name('profile.update');

    Route::middleware('can:place-trade-order')->group(function () {
        Route::get('checkout', [TradeOrderController::class, 'checkout'])->name('checkout');
        Route::post('checkout', [TradeOrderController::class, 'store'])->name('checkout.store');
        Route::get('orders', [TradeOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [TradeOrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{order}/po', [TradeOrderController::class, 'downloadPo'])->name('orders.po');
    });
});

Route::post('/contact', [ContactController::class, 'store'])->name('contact.submit');
Route::get('/quote-products', QuoteProductController::class)
    ->middleware('throttle:60,1')
    ->name('quote.products');
Route::post('/request-a-quote', [QuoteRequestController::class, 'store'])->name('quote.submit');
Route::post('/product-enquiry', [ProductEnquiryController::class, 'store'])->name('product-enquiry.submit');
Route::post('/product-datasheet', [ProductDatasheetController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('products.datasheet.store');
Route::get('/product-datasheet/{export}', [ProductDatasheetController::class, 'show'])->name('products.datasheet.show');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/llms.txt', [LlmsTxtController::class, 'index'])->name('llms.txt');
Route::get('/llms-full.txt', [LlmsTxtController::class, 'full'])->name('llms-full.txt');

Route::prefix('api/chat')->name('api.chat.')->group(function () {
    Route::post('init', [ApiChatController::class, 'init'])
        ->middleware('throttle:60,1')
        ->name('init');
    Route::post('message', [ApiChatController::class, 'message'])
        ->middleware('throttle:60,1')
        ->name('message');
    Route::get('session/{uuid}', [ApiChatController::class, 'session'])
        ->name('session');
    Route::post('quote/add', [ApiChatController::class, 'addQuote'])
        ->name('quote.add');
    Route::post('clear', [ApiChatController::class, 'clear'])
        ->name('clear');
    Route::post('transcript/send', [ApiChatController::class, 'sendTranscript'])
        ->middleware('throttle:30,1')
        ->name('transcript.send');
    Route::post('report-issue', [ApiChatController::class, 'reportIssue'])
        ->middleware('throttle:20,1')
        ->name('report-issue');
});
