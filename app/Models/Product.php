<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'airtable_id',
    'product_name',
    'slug',
    'category',
    'status',
    'sort_order',
    'cover',
    'product_code',
    'stocked_item',
    'stock_qty',
    'stock_status',
    'lead_time',
    'backorder_eta',
    'supplier_name',
    'supplier_code',
    'meta_title',
    'meta_description',
    'product_description',
    'meta_keywords',
    'datasheet',
    'datasheet_file',
    'installation_guide_file',
    'user_manual',
    'ies_file',
    'product_images',
    'product_dimension',
    'technical_icons',
    'categories',
    'category_path',
    'category_paths',
    'sku_mappings',
    'product_features',
    'options',
    'pricing_tiers',
    'dimming_control',
    'created_by',
    'updated_by',
    'deleted_by',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use Auditable, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'stock_qty' => 'integer',
            'dimming_control' => 'boolean',
            'product_images' => 'array',
            'product_dimension' => 'array',
            'technical_icons' => 'array',
            'datasheet' => 'array',
            'datasheet_file' => 'array',
            'installation_guide_file' => 'array',
            'user_manual' => 'array',
            'ies_file' => 'array',
            'categories' => 'array',
            'category_path' => 'array',
            'category_paths' => 'array',
            'sku_mappings' => 'array',
            'product_features' => 'array',
            'options' => 'array',
            'pricing_tiers' => 'array',
        ];
    }

    public function publicPath(): string
    {
        $slug = trim((string) $this->slug);
        if ($slug !== '') {
            $hasDuplicateSlug = static::query()
                ->where('slug', $slug)
                ->when($this->id !== null, fn ($q) => $q->where('id', '!=', $this->id))
                ->exists();

            if (! $hasDuplicateSlug) {
                $encoded = implode('/', array_map('rawurlencode', explode('/', $slug)));

                return '/products/'.ltrim($encoded, '/');
            }
        }

        $code = trim((string) $this->product_code);
        if ($code !== '') {
            $hasDuplicateCode = static::query()
                ->whereRaw('LOWER(product_code) = ?', [mb_strtolower($code)])
                ->when($this->id !== null, fn ($q) => $q->where('id', '!=', $this->id))
                ->exists();
            $collidesWithSlug = static::query()
                ->where('slug', $code)
                ->exists();

            if (! $hasDuplicateCode && ! $collidesWithSlug) {
                return '/products/'.rawurlencode($code);
            }
        }

        if (! empty($this->airtable_id)) {
            return '/product-detail?id='.rawurlencode((string) $this->airtable_id);
        }

        return '/products/'.rawurlencode((string) $this->id);
    }

    public function coverUrl(?int $index = null): string
    {
        if ($index !== null && is_array($this->product_images) && isset($this->product_images[$index])) {
            $val = $this->product_images[$index];
            $url = is_string($val) ? $val : (is_array($val) ? ($val['url'] ?? '') : '');
            if ($url !== '') {
                return media_url((string) $url);
            }
        }

        $path = $this->cover;

        if (($path === null || $path === '') && is_array($this->product_images) && $this->product_images !== []) {
            $first = $this->product_images[0];
            $path = is_string($first) ? $first : (is_array($first) ? ($first['url'] ?? '') : '');
        }

        return media_url((string) $path);
    }

    public function dimensionUrl(): ?string
    {
        $url = $this->firstAssetUrl($this->product_dimension);

        return $url !== null ? media_url($url) : null;
    }

    public function datasheetFileUrl(): ?string
    {
        $url = $this->firstAssetUrl($this->datasheet_file);

        return $url !== null ? media_url($url) : null;
    }

    public function datasheetUrl(): ?string
    {
        $url = $this->firstAssetUrl($this->datasheet_file)
            ?? $this->firstAssetUrl($this->datasheet);

        return $url !== null ? media_url($url) : null;
    }

    public function datasheetStatus(): ?string
    {
        $val = $this->datasheet;
        if ($val === null || $val === '' || $val === []) {
            return null;
        }

        if (is_bool($val)) {
            return $val ? 'Yes' : 'No';
        }

        if (is_array($val)) {
            if (isset($val['url'])) {
                return 'Yes';
            }
            if (isset($val[0]) && is_string($val[0])) {
                $val = $val[0];
            }
        }

        if (is_string($val)) {
            $trimmed = trim($val, " \t\n\r\0\x0B\"'");
            if (strcasecmp($trimmed, 'yes') === 0 || $trimmed === '1' || strcasecmp($trimmed, 'true') === 0) {
                return 'Yes';
            }
            if (strcasecmp($trimmed, 'no') === 0 || $trimmed === '0' || strcasecmp($trimmed, 'false') === 0) {
                return 'No';
            }
            if ($trimmed !== '' && ! str_starts_with($trimmed, 'http') && ! str_starts_with($trimmed, '/')) {
                return $trimmed;
            }
            if (str_starts_with($trimmed, 'http') || str_starts_with($trimmed, '/')) {
                return 'Yes';
            }
        }

        return null;
    }

    public function manualUrl(): ?string
    {
        $url = $this->firstAssetUrl($this->user_manual);

        return $url !== null ? media_url($url) : null;
    }

    public function guideUrl(): ?string
    {
        $url = $this->firstAssetUrl($this->installation_guide_file);

        return $url !== null ? media_url($url) : null;
    }

    public function iesUrl(): ?string
    {
        $url = $this->firstAssetUrl($this->ies_file);

        return $url !== null ? media_url($url) : null;
    }

    public function firstAssetUrl(mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        if (is_string($value)) {
            $trimmed = trim($value);

            return $trimmed !== '' ? $trimmed : null;
        }

        if (is_array($value)) {
            if (isset($value['url']) && is_string($value['url']) && trim($value['url']) !== '') {
                return trim($value['url']);
            }

            foreach ($value as $item) {
                $found = $this->firstAssetUrl($item);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        if (is_object($value)) {
            return $this->firstAssetUrl((array) $value);
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function galleryImageUrls(bool $excludeCover = true): array
    {
        $urls = [];
        if (! is_array($this->product_images) || $this->product_images === []) {
            return $urls;
        }

        $coverUrl = $excludeCover ? $this->coverUrl() : null;
        $hasCustomCover = filled($this->cover);
        $coverMatched = false;

        foreach ($this->product_images as $index => $item) {
            $url = is_string($item) ? $item : (is_array($item) ? ($item['url'] ?? '') : '');
            if (! is_string($url) || trim($url) === '') {
                continue;
            }

            $mediaUrl = media_url(trim($url));

            if ($excludeCover) {
                if (! $coverMatched && $mediaUrl === $coverUrl) {
                    $coverMatched = true;

                    continue;
                }

                if (! $hasCustomCover && $index === 0) {
                    continue;
                }
            }

            $urls[] = $mediaUrl;
        }

        return $urls;
    }

    /**
     * @return list<string>
     */
    public function technicalIconUrls(): array
    {
        $urls = [];
        if (is_array($this->technical_icons)) {
            foreach ($this->technical_icons as $item) {
                $url = is_string($item) ? $item : (is_array($item) ? ($item['url'] ?? '') : '');
                if (is_string($url) && trim($url) !== '') {
                    $urls[] = media_url(trim($url));
                }
            }
        } elseif (is_string($this->technical_icons) && trim($this->technical_icons) !== '') {
            $urls[] = media_url(trim($this->technical_icons));
        }

        return $urls;
    }

    public function shortDescription(): string
    {
        if (isset($this->attributes['product_short_description']) && filled($this->attributes['product_short_description'])) {
            return (string) $this->attributes['product_short_description'];
        }

        if (filled($this->product_description)) {
            return Str::limit(trim(strip_tags((string) $this->product_description)), 120);
        }

        return '';
    }

    public function isPublished(): bool
    {
        $status = strtolower(trim((string) ($this->status ?? 'publish')));

        return $status === '' || $status === 'publish' || $status === 'published' || $status === 'active';
    }

    /**
     * Category names for the storefront breadcrumb, root first.
     *
     * @return list<string>
     */
    public function breadcrumbCategories(): array
    {
        $segments = is_array($this->category_path) ? $this->category_path : [];

        if ($segments === [] && filled($this->category)) {
            $segments = [(string) $this->category];
        }

        $names = [];
        foreach ($segments as $segment) {
            if (is_string($segment) && trim($segment) !== '' && trim($segment) !== 'undefined') {
                $names[] = trim($segment);
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Title-cased meta keywords shown as badges on the product page.
     *
     * @return list<string>
     */
    public function keywordBadges(): array
    {
        $raw = $this->meta_keywords;
        $keywords = is_array($raw) ? $raw : explode(',', (string) $raw);

        $badges = [];
        foreach ($keywords as $keyword) {
            foreach (explode(',', (string) $keyword) as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $badges[] = implode(' ', array_map(fn (string $word): string => ucfirst($word), explode(' ', $part)));
                }
            }
        }

        return array_values(array_unique($badges));
    }

    /**
     * Product gallery URLs for storefront scripts, with expiring links swapped for stable ones.
     *
     * @return list<mixed>|null
     */
    public function storefrontProductImages(): ?array
    {
        if (! is_array($this->product_images)) {
            return $this->product_images;
        }

        $images = [];
        foreach (array_values($this->product_images) as $index => $image) {
            $url = is_string($image) ? $image : (is_array($image) ? (string) ($image['url'] ?? '') : '');
            if ($url === '' || ! $this->isExpiringImageUrl($url)) {
                $images[] = $image;

                continue;
            }

            $images[] = $index === 0 && media_url($url) === $this->coverUrl()
                ? $this->storefrontImageUrl()
                : $this->storefrontImageUrl($index);
        }

        return $images;
    }

    /**
     * Stable storefront URL for a product image.
     *
     * Airtable attachment URLs expire within hours, so external images are served
     * through the products.image route, which resolves the current source on request.
     */
    public function storefrontImageUrl(?int $index = null, string $format = 'webp'): string
    {
        $source = $this->coverUrl($index);
        $identifier = (string) ($this->slug ?: ($this->airtable_id ?: $this->id));

        if ($source === '' || $identifier === '' || ! $this->isExpiringImageUrl($source)) {
            return $source;
        }

        return route('products.image', [
            'identifier' => $index === null ? $identifier : $identifier.'-'.$index,
            'format' => $format,
        ], false);
    }

    /**
     * Whether an image URL points at an external host whose links expire (e.g. Airtable).
     */
    private function isExpiringImageUrl(string $url): bool
    {
        if (! str_starts_with($url, 'http://') && ! str_starts_with($url, 'https://')) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return str_ends_with($host, 'airtableusercontent.com') || str_ends_with($host, 'airtable.com');
    }

    /**
     * Absolute URL of the main product image, for social cards and structured data.
     */
    public function absoluteCoverUrl(): ?string
    {
        $cover = $this->storefrontImageUrl(null, 'jpg');

        if ($cover === '') {
            return null;
        }

        return str_starts_with($cover, 'http://') || str_starts_with($cover, 'https://') ? $cover : url($cover);
    }

    /**
     * Whether the product is assigned to the category, or sits under it in any category path.
     */
    public function belongsToCategory(string $categoryName): bool
    {
        $needle = mb_strtolower(trim($categoryName));

        if ($needle === '') {
            return false;
        }

        $names = [$this->category];

        foreach ([$this->categories, $this->category_path] as $list) {
            if (is_array($list)) {
                array_push($names, ...array_values($list));
            }
        }

        if (is_array($this->category_paths)) {
            foreach ($this->category_paths as $path) {
                if (is_array($path)) {
                    array_push($names, ...array_values($path));
                }
            }
        }

        foreach ($names as $name) {
            if (is_string($name) && mb_strtolower(trim($name)) === $needle) {
                return true;
            }
        }

        return false;
    }

    public function isVisibleOnStorefront(bool $allowPreviewForAuth = true): bool
    {
        if (! app()->isProduction()) {
            return true;
        }

        if ($allowPreviewForAuth && auth()->user()?->canAccessDashboard()) {
            return true;
        }

        return $this->isPublished();
    }

    /**
     * @return array{id: string, sku: string, name: string, image: string, url: string}
     */
    public function quoteSummary(): array
    {
        $summary = [
            'id' => (string) ($this->airtable_id ?: $this->id),
            'db_id' => (string) $this->id,
            'airtable_id' => (string) $this->airtable_id,
            'sku' => trim((string) ($this->product_code ?? '')),
            'name' => (string) $this->product_name,
            'image' => $this->storefrontImageUrl(),
            'url' => $this->publicPath(),
        ];

        if (auth()->user()?->canPlaceTradeOrder()) {
            $summary['pricing_tiers'] = $this->pricing_tiers ?? [];
            $summary['default_tiers'] = $this->resolveTradePricingTiers($this->product_code);
        }

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    public function toStorefrontArray(?bool $includeTradeData = null): array
    {
        $canViewTrade = $includeTradeData ?? (auth()->user()?->canViewTradeData() ?? false);

        $entry = [
            'id' => $this->airtable_id,
            'product_name' => $this->product_name,
            'slug' => $this->slug,
            'order' => $this->sort_order,
            'category' => $this->category,
            'categories' => $this->categories,
            'category_path' => $this->category_path,
            'category_paths' => $this->category_paths,
            'product_code' => $this->product_code,
            'sku_mappings' => $this->sku_mappings,
            'product_description' => $this->product_description,
            'product_images' => $this->storefrontProductImages(),
            'product_dimension' => $this->product_dimension,
            'stocked_item' => $this->stocked_item,
            'datasheet' => $this->datasheet,
            'datasheet_file' => $this->datasheet_file,
            'installation_guide_file' => $this->installation_guide_file,
            'user_manual' => $this->user_manual,
            'ies_file' => $this->ies_file,
            'technical_icons' => $this->technical_icons,
            'meta_keywords' => $this->meta_keywords,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'status' => $this->status,
            'product_features' => $this->product_features,
            'options' => $this->options,
            'dimming_control' => (bool) $this->dimming_control,
        ];

        if ($canViewTrade) {
            $entry['stock_qty'] = $this->stock_qty;
            $entry['stock_status'] = $this->stock_status;
            $entry['lead_time'] = $this->lead_time;
            $entry['backorder_eta'] = $this->backorder_eta;
            $entry['pricing_tiers'] = $this->pricing_tiers;
        }

        foreach ($entry as $key => $value) {
            if ($value === null || $value === '' || $value === []) {
                unset($entry[$key]);
            }
        }

        return $entry;
    }

    /**
     * Resolve normalized volume pricing tiers for a given SKU (or 'default').
     *
     * @return list<array{min_qty: int, max_qty: ?int, unit_price: float, label: string}>
     */
    public function resolveTradePricingTiers(?string $sku = null): array
    {
        $raw = $this->pricing_tiers;
        if (! is_array($raw) || $raw === []) {
            return [];
        }

        $selected = null;

        if (array_is_list($raw)) {
            $selected = $raw;
        } else {
            $normalizedMap = [];
            foreach ($raw as $key => $tiers) {
                if (is_string($key) && is_array($tiers)) {
                    $normalizedMap[mb_strtolower(trim($key))] = $tiers;
                }
            }

            $skuKey = $sku !== null ? mb_strtolower(trim($sku)) : '';
            if ($skuKey !== '' && isset($normalizedMap[$skuKey])) {
                $selected = $normalizedMap[$skuKey];
            } elseif (isset($normalizedMap['default'])) {
                $selected = $normalizedMap['default'];
            }
        }

        if (! is_array($selected) || $selected === []) {
            return [];
        }

        $parsed = [];
        foreach ($selected as $row) {
            if (is_array($row) && isset($row[0], $row[1]) && is_numeric($row[0]) && is_numeric($row[1])) {
                $parsed[] = [
                    'min_qty' => max(1, (int) $row[0]),
                    'unit_price' => round((float) $row[1], 2),
                ];
            } elseif (is_array($row) && isset($row['min_qty'], $row['unit_price']) && is_numeric($row['min_qty']) && is_numeric($row['unit_price'])) {
                $parsed[] = [
                    'min_qty' => max(1, (int) $row['min_qty']),
                    'unit_price' => round((float) $row['unit_price'], 2),
                ];
            }
        }

        if ($parsed === []) {
            return [];
        }

        usort($parsed, fn (array $a, array $b): int => $a['min_qty'] <=> $b['min_qty']);

        $result = [];
        $count = count($parsed);
        $basePrice = $parsed[0]['unit_price'] ?? 0.0;
        foreach ($parsed as $index => $tier) {
            $min = $tier['min_qty'];
            $nextMin = $index + 1 < $count ? $parsed[$index + 1]['min_qty'] : null;
            $max = $nextMin !== null && $nextMin > $min ? $nextMin - 1 : null;
            $label = $max !== null
                ? ($min === $max ? "{$min} pc" : "{$min}–{$max} pcs")
                : "{$min}+ pcs";
            $savingsPct = $basePrice > 0 ? (int) round((($basePrice - $tier['unit_price']) / $basePrice) * 100) : 0;

            $result[] = [
                'min_qty' => $min,
                'max_qty' => $max,
                'unit_price' => $tier['unit_price'],
                'label' => $label,
                'savings_pct' => max(0, $savingsPct),
            ];
        }

        return $result;
    }

    public function resolveTradeUnitPrice(int $qty, ?string $sku = null): ?float
    {
        $tiers = $this->resolveTradePricingTiers($sku);
        if ($tiers === []) {
            return null;
        }

        $matched = $tiers[0]['unit_price'];
        foreach ($tiers as $tier) {
            if ($qty >= $tier['min_qty']) {
                $matched = $tier['unit_price'];
            }
        }

        return $matched;
    }
}
