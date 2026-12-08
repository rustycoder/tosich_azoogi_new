<?php

namespace App\Providers;

use App\Models\Page;
use App\Models\User;
use App\PageMeta\Catalog;
use App\Repositories\ContentPermissionRepository;
use App\Repositories\Contracts\IContentPermissionRepository;
use App\Repositories\Contracts\IEnquiryRepository;
use App\Repositories\Contracts\IPageRepository;
use App\Repositories\Contracts\IPageVisitRepository;
use App\Repositories\Contracts\IProductDatasheetRepository;
use App\Repositories\Contracts\IProductRepository;
use App\Repositories\Contracts\IProjectRepository;
use App\Repositories\Contracts\IUserRepository;
use App\Repositories\EnquiryRepository;
use App\Repositories\PageRepository;
use App\Repositories\PageVisitRepository;
use App\Repositories\ProductDatasheetRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\UserRepository;
use App\Services\CatalogAuditService;
use App\Services\Contracts\ICatalogAuditService;
use App\Services\Contracts\IDashboardMetricsService;
use App\Services\Contracts\IEmailTemplateService;
use App\Services\Contracts\IEnquiryService;
use App\Services\Contracts\ILedCalculatorService;
use App\Services\Contracts\IPageService;
use App\Services\Contracts\IPageVisitService;
use App\Services\Contracts\IProductDatasheetService;
use App\Services\Contracts\IProductImageService;
use App\Services\Contracts\IProductSyncService;
use App\Services\Contracts\IProfileService;
use App\Services\Contracts\IProjectService;
use App\Services\Contracts\IStaffService;
use App\Services\Contracts\ITradeOnboardingService;
use App\Services\Contracts\ITradeOrderService;
use App\Services\Contracts\ITurnstileService;
use App\Services\Contracts\IVisitorOriginService;
use App\Services\DashboardMetricsService;
use App\Services\EmailTemplateService;
use App\Services\EnquiryService;
use App\Services\LedCalculatorService;
use App\Services\PageService;
use App\Services\PageVisitService;
use App\Services\ProductDatasheetService;
use App\Services\ProductImageService;
use App\Services\ProductSyncService;
use App\Services\ProfileService;
use App\Services\ProjectService;
use App\Services\StaffService;
use App\Services\TradeOnboardingService;
use App\Services\TradeOrderService;
use App\Services\TurnstileService;
use App\Services\VisitorOriginService;
use App\Support\PageMetaBag;
use App\ThirdParty\Airtable\AirtableClient;
use App\ThirdParty\Airtable\Contracts\IAirtableClient;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(IPageRepository::class, PageRepository::class);
        $this->app->bind(IProjectRepository::class, ProjectRepository::class);
        $this->app->bind(IUserRepository::class, UserRepository::class);
        $this->app->bind(IContentPermissionRepository::class, ContentPermissionRepository::class);
        $this->app->bind(IProductRepository::class, ProductRepository::class);
        $this->app->bind(IProductDatasheetRepository::class, ProductDatasheetRepository::class);
        $this->app->bind(IEnquiryRepository::class, EnquiryRepository::class);
        $this->app->bind(IPageVisitRepository::class, PageVisitRepository::class);
        $this->app->bind(IAirtableClient::class, AirtableClient::class);

        $this->app->bind(IPageService::class, PageService::class);
        $this->app->bind(IProjectService::class, ProjectService::class);
        $this->app->bind(IStaffService::class, StaffService::class);
        $this->app->bind(ITradeOnboardingService::class, TradeOnboardingService::class);
        $this->app->bind(ITradeOrderService::class, TradeOrderService::class);
        $this->app->bind(IProfileService::class, ProfileService::class);
        $this->app->bind(IProductSyncService::class, ProductSyncService::class);
        $this->app->bind(ICatalogAuditService::class, CatalogAuditService::class);
        $this->app->bind(IEnquiryService::class, EnquiryService::class);
        $this->app->bind(IDashboardMetricsService::class, DashboardMetricsService::class);
        $this->app->bind(ILedCalculatorService::class, LedCalculatorService::class);
        $this->app->bind(IProductDatasheetService::class, ProductDatasheetService::class);
        $this->app->bind(IProductImageService::class, ProductImageService::class);
        $this->app->bind(IVisitorOriginService::class, VisitorOriginService::class);
        $this->app->bind(IPageVisitService::class, PageVisitService::class);
        $this->app->bind(IEmailTemplateService::class, EmailTemplateService::class);
        $this->app->bind(ITurnstileService::class, TurnstileService::class);
    }

    public function boot(): void
    {
        Gate::define('view-trade-data', fn (User $user): bool => $user->canViewTradeData());
        Gate::define('place-trade-order', fn (User $user): bool => $user->canPlaceTradeOrder());

        Route::bind('staff', function (string $value) {
            return $this->app->make(IUserRepository::class)->findStaffOrFail($value);
        });

        View::composer(['layouts.dashboard', 'dashboard.*'], function ($view): void {
            $user = auth()->user();

            $view->with([
                'canManagePages' => $user?->canManagePages() ?? false,
                'canManageProjects' => $user?->canManageProjects() ?? false,
                'canManageProducts' => $user?->canManageProducts() ?? false,
                'canManageDatasheets' => $user?->canManageDatasheets() ?? false,
                'canManageQuoteEnquiries' => $user?->canManageQuoteEnquiries() ?? false,
                'canManageProductEnquiries' => $user?->canManageProductEnquiries() ?? false,
                'canManageContactEnquiries' => $user?->canManageContactEnquiries() ?? false,
                'canManageEnquiries' => $user?->canManageEnquiries() ?? false,
                'canManageSections' => $user?->canManageSections() ?? false,
                'isAdmin' => $user?->isAdmin() ?? false,
            ]);
        });

        View::composer('layouts.site', function ($view): void {
            $pages = Page::query()
                ->whereIn('slug', [...Catalog::sectionSlugs(), 'request-a-quote'])
                ->with('meta')
                ->get()
                ->keyBy('slug');

            $view->with([
                'headerMeta' => isset($pages['header']) ? PageMetaBag::for($pages['header']) : PageMetaBag::empty(),
                'footerMeta' => isset($pages['footer']) ? PageMetaBag::for($pages['footer']) : PageMetaBag::empty(),
                'quoteMeta' => isset($pages['request-a-quote']) ? PageMetaBag::for($pages['request-a-quote']) : PageMetaBag::empty(),
                'navigationCatalog' => $this->app->make(IProductRepository::class)->navigationCatalog(),
                'canViewTradeData' => auth()->user()?->canViewTradeData() ?? false,
                'canPlaceTradeOrder' => auth()->user()?->canPlaceTradeOrder() ?? false,
            ]);
        });
    }
}
