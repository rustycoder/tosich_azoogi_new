<?php

namespace App\Repositories;

use App\Enums\ProductSyncStatus;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductCategory;
use App\Models\ProductSync;
use App\Repositories\Contracts\IProductRepository;
use App\Support\LlmsTxtBuilder;
use App\Support\SitemapBuilder;
use App\ThirdParty\Airtable\ProductNormalizer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProductRepository implements IProductRepository
{
    public function __construct(private ProductNormalizer $normalizer) {}

    public function persistProducts(array $products): void
    {
        $userId = Auth::id();
        $rows = [];

        foreach ($products as $product) {
            if (! is_array($product) || ! isset($product['id'])) {
                continue;
            }

            $airtableId = (string) $product['id'];
            $images = $product['product_images'] ?? [];
            $cover = is_array($images) ? (string) ($images[0] ?? '') : (is_string($images) ? $images : '');

            $rows[$airtableId] = [
                'airtable_id' => $airtableId,
                'product_name' => (string) ($product['product_name'] ?? 'Unnamed Product'),
                'slug' => $this->storedString($product['slug'] ?? null, 191),
                'category' => $this->storedString($product['category'] ?? null),
                'status' => $this->storedString($product['status'] ?? null, 32),
                'sort_order' => $this->storedOrder($product),
                'cover' => $cover !== '' ? $cover : null,
                'product_code' => $this->storedString($product['product_code'] ?? null),
                'stocked_item' => $this->storedString($product['stocked_item'] ?? null),
                'stock_qty' => isset($product['stock_qty']) && is_numeric($product['stock_qty']) ? (int) $product['stock_qty'] : null,
                'stock_status' => $this->storedString($product['stock_status'] ?? null, 64),
                'lead_time' => $this->storedString($product['lead_time'] ?? null, 120),
                'backorder_eta' => $this->storedString($product['backorder_eta'] ?? null, 120),
                'supplier_name' => $this->storedString($product['supplier_name'] ?? null),
                'supplier_code' => $this->storedString($product['supplier_code'] ?? null),
                'meta_title' => $this->storedString($product['meta_title'] ?? null, 255),
                'meta_description' => $this->storedText($product['meta_description'] ?? null),
                'product_description' => $this->storedText($product['product_description'] ?? null),
                'meta_keywords' => $this->storedText($product['meta_keywords'] ?? null),
                'datasheet' => $this->storedJson($product['datasheet'] ?? null),
                'datasheet_file' => $this->storedJson($product['datasheet_file'] ?? null),
                'installation_guide_file' => $this->storedJson($product['installation_guide_file'] ?? null),
                'user_manual' => $this->storedJson($product['user_manual'] ?? null),
                'ies_file' => $this->storedJson($product['ies_file'] ?? null),
                'product_images' => $this->storedJson($images),
                'product_dimension' => $this->storedJson($product['product_dimension'] ?? null),
                'technical_icons' => $this->storedJson($product['technical_icons'] ?? null),
                'categories' => $this->storedJson($product['categories'] ?? null),
                'category_path' => $this->storedJson($product['category_path'] ?? null),
                'category_paths' => $this->storedJson($product['category_paths'] ?? null),
                'sku_mappings' => $this->storedJson($product['sku_mappings'] ?? null),
                'product_features' => $this->storedJson($product['product_features'] ?? null),
                'options' => $this->storedJson($product['options'] ?? null),
                'pricing_tiers' => $this->storedJson($product['pricing_tiers'] ?? null),
                'dimming_control' => (bool) ($product['dimming_control'] ?? false),
                'constraints' => $this->storedJson($product['constraints'] ?? null),
                'created_by' => $userId,
                'updated_by' => $userId,
                'deleted_by' => null,
                'deleted_at' => null,
            ];
        }

        DB::transaction(function () use ($rows): void {
            $this->upsertByAirtableId(Product::class, array_values($rows), [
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
                'constraints',
                'updated_by',
                'deleted_by',
                'deleted_at',
            ]);
        });
    }

    public function pruneMissingProducts(array $keepAirtableIds): void
    {
        $this->pruneMissing(Product::class, $keepAirtableIds);
    }

    public function persistLookups(array $categories, array $attributes): void
    {
        $userId = Auth::id();
        $categoryRows = [];
        $attributeRows = [];

        foreach ($categories as $record) {
            if (! is_array($record) || ! isset($record['id'])) {
                continue;
            }

            $airtableId = (string) $record['id'];
            $fields = is_array($record['fields'] ?? null) ? $record['fields'] : [];
            $name = trim((string) ($fields['Name'] ?? $fields['Category_Name'] ?? $fields['Category Name'] ?? $fields['Title'] ?? $fields['Category'] ?? ''));
            $parents = $fields['Parent'] ?? $fields['Parent Category'] ?? $fields['Parent_Category'] ?? [];
            $parentId = is_array($parents) ? (string) ($parents[0] ?? '') : (string) $parents;

            $rawStatus = $fields['Status'] ?? $fields['status'] ?? $fields['Category Status'] ?? $fields['Category status'] ?? null;
            $status = is_array($rawStatus) ? (string) ($rawStatus['name'] ?? $rawStatus[0] ?? '') : (string) $rawStatus;
            $status = trim($status);

            $categoryRows[$airtableId] = [
                'airtable_id' => $airtableId,
                'name' => $name !== '' ? mb_substr($name, 0, 191) : 'Category',
                'status' => $status !== '' ? mb_substr($status, 0, 50) : null,
                'description' => $this->storedText(
                    $fields['Descriptions'] ?? $fields['Description'] ?? $fields['Category Description'] ?? $fields['Category description'] ?? null,
                ),
                'featured_image' => $this->storedAssetPath(
                    $fields['Featured Image'] ?? $fields['Featured image'] ?? $fields['featured_image'] ?? null,
                    null,
                ),
                'icon' => $this->storedAssetPath(
                    $fields['Icon'] ?? $fields['Category Icon'] ?? $fields['Category icon'] ?? null,
                    null,
                ),
                'parent_airtable_id' => $parentId !== '' ? $parentId : null,
                'sort_order' => isset($fields['Order']) && is_numeric($fields['Order']) ? (int) $fields['Order'] : null,
                'created_by' => $userId,
                'updated_by' => $userId,
                'deleted_by' => null,
                'deleted_at' => null,
            ];
        }

        foreach ($attributes as $record) {
            if (! is_array($record) || ! isset($record['id'])) {
                continue;
            }

            $airtableId = (string) $record['id'];
            $fields = is_array($record['fields'] ?? null) ? $record['fields'] : [];
            $name = trim((string) ($fields['Attribute name'] ?? $fields['Attribute_Name'] ?? $fields['Attribute Name'] ?? $fields['Name'] ?? $fields['Attribute'] ?? ''));
            $value = $fields['Term Name'] ?? $fields['Attribute Value'] ?? $fields['Attribute_Value'] ?? $fields['Value'] ?? $fields['Option'] ?? $fields['Term Value'] ?? '';

            $isVisibleOnFilters = ! empty(
                $fields['Visible on the product filters']
                ?? $fields['Visible on the Product Filters']
                ?? $fields['Visible on product filters']
                ?? $fields['Visible on Product Filters']
                ?? $fields['visible_on_the_product_filters']
                ?? $fields['Visible on Filters']
                ?? $fields['Visible on filters']
                ?? false
            );

            $orderRaw = $fields['Order'] ?? $fields['order'] ?? $fields['Sort Order'] ?? $fields['Sort order'] ?? $fields['sort_order'] ?? null;
            $groupRaw = $fields['Attribute Group'] ?? $fields['Attribute group'] ?? $fields['Attributes Group'] ?? $fields['Attributes group'] ?? $fields['attributes group'] ?? $fields['Group'] ?? null;
            $group = is_array($groupRaw) ? (string) ($groupRaw[0] ?? '') : (string) ($groupRaw ?? '');
            $group = trim($group);

            $attributeRows[$airtableId] = [
                'airtable_id' => $airtableId,
                'name' => $name !== '' ? mb_substr($name, 0, 191) : 'Attribute',
                'value' => $value === null || $value === '' ? null : mb_substr((string) $value, 0, 191),
                'icon' => $this->storedAssetPath(
                    $fields['Attribute Icon'] ?? $fields['Attribute_Icon'] ?? $fields['Attribute icon'] ?? $fields['Icon'] ?? null,
                ),
                'sort_order' => $orderRaw !== null && is_numeric($orderRaw) ? (int) $orderRaw : null,
                'is_visible_on_filters' => $isVisibleOnFilters,
                'attribute_group' => $group !== '' ? mb_substr($group, 0, 100) : null,
                'created_by' => $userId,
                'updated_by' => $userId,
                'deleted_by' => null,
                'deleted_at' => null,
            ];
        }

        DB::transaction(function () use ($categoryRows, $attributeRows): void {
            $this->upsertByAirtableId(ProductCategory::class, array_values($categoryRows), [
                'name',
                'status',
                'description',
                'featured_image',
                'icon',
                'parent_airtable_id',
                'sort_order',
                'updated_by',
                'deleted_by',
                'deleted_at',
            ], 100);

            if ($categoryRows !== []) {
                $this->pruneMissing(ProductCategory::class, array_keys($categoryRows));
            }

            $this->upsertByAirtableId(ProductAttribute::class, array_values($attributeRows), [
                'name',
                'value',
                'icon',
                'sort_order',
                'is_visible_on_filters',
                'attribute_group',
                'updated_by',
                'deleted_by',
                'deleted_at',
            ], 100);

            if ($attributeRows !== []) {
                $this->pruneMissing(ProductAttribute::class, array_keys($attributeRows));
            }
        });
    }

    public function compiled(?bool $includeTradeData = null): array
    {
        $canViewTrade = $includeTradeData ?? (auth()->user()?->canViewTradeData() ?? false);

        $productsQuery = Product::query()
            ->orderByRaw('sort_order is null')
            ->orderBy('sort_order')
            ->orderBy('product_name');

        if (app()->isProduction()) {
            $productsQuery->where(function ($query): void {
                $query->whereNull('status')
                    ->orWhere('status', '')
                    ->orWhereRaw('LOWER(status) = ?', ['publish']);
            });
        }

        $products = $productsQuery
            ->get()
            ->map(fn (Product $product): array => $product->toStorefrontArray($canViewTrade))
            ->all();

        $categoriesQuery = ProductCategory::query()
            ->orderByRaw('sort_order is null')
            ->orderBy('sort_order')
            ->orderBy('name');

        if (app()->isProduction()) {
            $categoriesQuery->where(function ($query): void {
                $query->whereNull('status')
                    ->orWhere('status', '')
                    ->orWhereRaw('LOWER(status) = ?', ['publish']);
            });
        }

        $categories = $categoriesQuery
            ->get()
            ->map(function (ProductCategory $category): array {
                $fields = [
                    'Name' => $category->name,
                ];

                if ($category->status) {
                    $fields['Status'] = $category->status;
                }

                if ($category->description) {
                    $fields['Descriptions'] = $category->description;
                }

                if ($category->featured_image) {
                    $fields['Featured Image'] = $category->featured_image;
                }

                if ($category->icon) {
                    $fields['Icon'] = $category->icon;
                }

                if ($category->parent_airtable_id) {
                    $fields['Parent'] = [$category->parent_airtable_id];
                }

                if ($category->sort_order !== null) {
                    $fields['Order'] = $category->sort_order;
                }

                return [
                    'id' => $category->airtable_id,
                    'fields' => $fields,
                ];
            })
            ->all();

        [$filterableAttributes, $attributeGroupsOrder, $attributeValuesOrder] = $this->attributeCatalogMeta();

        return $this->normalizer->fromStored($products, $categories, $filterableAttributes, $attributeValuesOrder, $attributeGroupsOrder);
    }

    public function navigationCatalog(): array
    {
        $productsQuery = Product::query()
            ->orderByRaw('sort_order is null')
            ->orderBy('sort_order')
            ->orderBy('product_name');

        if (app()->isProduction()) {
            $productsQuery->where(function ($query): void {
                $query->whereNull('status')
                    ->orWhere('status', '')
                    ->orWhereRaw('LOWER(status) = ?', ['publish']);
            });
        }

        $lightweightProducts = $productsQuery
            ->get()
            ->map(fn (Product $p): array => [
                'id' => $p->airtable_id ?? (string) $p->id,
                'name' => $p->product_name,
                'product_name' => $p->product_name,
                'slug' => $p->slug,
                'product_code' => $p->product_code,
                'category' => $p->category,
                'categories' => $p->categories,
                'category_path' => $p->category_path,
                'category_paths' => $p->category_paths,
                'cover' => $p->storefrontImageUrl(),
                'image' => $p->storefrontImageUrl(),
                'product_images' => $p->storefrontImageUrl() !== '' ? [$p->storefrontImageUrl()] : [],
            ])
            ->all();

        $categoriesQuery = ProductCategory::query()
            ->orderByRaw('sort_order is null')
            ->orderBy('sort_order')
            ->orderBy('name');

        if (app()->isProduction()) {
            $categoriesQuery->where(function ($query): void {
                $query->whereNull('status')
                    ->orWhere('status', '')
                    ->orWhereRaw('LOWER(status) = ?', ['publish']);
            });
        }

        $categories = $categoriesQuery
            ->get()
            ->map(function (ProductCategory $category): array {
                $fields = [
                    'Name' => $category->name,
                ];

                if ($category->status) {
                    $fields['Status'] = $category->status;
                }

                if ($category->description) {
                    $fields['Descriptions'] = $category->description;
                }

                if ($category->featured_image) {
                    $fields['Featured Image'] = $category->featured_image;
                }

                if ($category->icon) {
                    $fields['Icon'] = $category->icon;
                }

                if ($category->parent_airtable_id) {
                    $fields['Parent'] = [$category->parent_airtable_id];
                }

                if ($category->sort_order !== null) {
                    $fields['Order'] = $category->sort_order;
                }

                return [
                    'id' => $category->airtable_id,
                    'fields' => $fields,
                ];
            })
            ->all();

        [$filterableAttributes, $attributeGroupsOrder, $attributeValuesOrder] = $this->attributeCatalogMeta();

        return $this->normalizer->fromStored($lightweightProducts, $categories, $filterableAttributes, $attributeValuesOrder, $attributeGroupsOrder);
    }

    public function storefrontProductsInCategory(string $categoryName): Collection
    {
        $needle = mb_strtolower(trim($categoryName));

        if ($needle === '') {
            return collect();
        }

        $productsQuery = Product::query()
            ->orderByRaw('sort_order is null')
            ->orderBy('sort_order')
            ->orderBy('product_name');

        if (app()->isProduction()) {
            $productsQuery->where(function ($query): void {
                $query->whereNull('status')
                    ->orWhere('status', '')
                    ->orWhereRaw('LOWER(status) = ?', ['publish']);
            });
        }

        return $productsQuery
            ->get()
            ->filter(fn (Product $product): bool => $product->belongsToCategory($needle))
            ->values();
    }

    public function dashboardList(string $search = '', ?string $category = null, int $perPage = 50, ?string $status = null): LengthAwarePaginator
    {
        $categoryNames = [];
        if (filled($category) && $category !== 'all') {
            $categoryNames[] = $category;

            $matchingCat = ProductCategory::query()
                ->where('name', $category)
                ->orWhere('airtable_id', $category)
                ->first();

            if ($matchingCat) {
                $allDescendants = $this->descendantCategoryNames($matchingCat->airtable_id);
                $categoryNames = array_unique(array_merge($categoryNames, [$matchingCat->name], $allDescendants));
            }
        }

        return Product::query()
            ->with('updater:id,name')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('product_name', 'like', '%'.$search.'%')
                        ->orWhere('product_code', 'like', '%'.$search.'%')
                        ->orWhere('supplier_name', 'like', '%'.$search.'%')
                        ->orWhere('supplier_code', 'like', '%'.$search.'%')
                        ->orWhere('airtable_id', 'like', '%'.$search.'%');
                });
            })
            ->when(! empty($categoryNames), function ($query) use ($categoryNames): void {
                $query->where(function ($q) use ($categoryNames): void {
                    $q->whereIn('category', $categoryNames);
                    foreach ($categoryNames as $catName) {
                        $q->orWhereJsonContains('categories', $catName);
                    }
                });
            })
            ->when(filled($status) && $status !== 'all', function ($query) use ($status): void {
                if ($status === 'publish') {
                    $query->where(function ($q): void {
                        $q->whereNull('status')
                            ->orWhere('status', '')
                            ->orWhereRaw('LOWER(status) = ?', ['publish']);
                    });
                } else {
                    $query->whereRaw('LOWER(status) = ?', [strtolower($status)]);
                }
            })
            ->orderByRaw('sort_order is null')
            ->orderBy('sort_order')
            ->orderByRaw('product_code is null')
            ->orderBy('product_code')
            ->orderBy('product_name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return list<array{name: string, label: string, depth: int, airtable_id: string}>
     */
    public function hierarchicalCategories(): array
    {
        $categories = ProductCategory::query()
            ->orderByRaw('sort_order is null')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        if ($categories->isEmpty()) {
            return [];
        }

        $byParent = [];
        foreach ($categories as $cat) {
            $parentId = $cat->parent_airtable_id ?: '__root__';
            $byParent[$parentId][] = $cat;
        }

        $result = [];
        $traverse = function (string $parentId, int $depth) use (&$traverse, $byParent, &$result): void {
            if (! isset($byParent[$parentId])) {
                return;
            }

            foreach ($byParent[$parentId] as $category) {
                $prefix = $depth > 0 ? str_repeat('— ', $depth) : '';
                $result[] = [
                    'name' => $category->name,
                    'label' => $prefix.$category->name,
                    'depth' => $depth,
                    'airtable_id' => $category->airtable_id,
                ];

                $traverse($category->airtable_id, $depth + 1);
            }
        };

        $traverse('__root__', 0);

        $visited = collect($result)->pluck('airtable_id')->all();
        foreach ($categories as $cat) {
            if (! in_array($cat->airtable_id, $visited, true)) {
                $result[] = [
                    'name' => $cat->name,
                    'label' => $cat->name,
                    'depth' => 0,
                    'airtable_id' => $cat->airtable_id,
                ];
            }
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private function descendantCategoryNames(string $parentAirtableId): array
    {
        $children = ProductCategory::query()
            ->where('parent_airtable_id', $parentAirtableId)
            ->get();

        $names = [];
        foreach ($children as $child) {
            $names[] = $child->name;
            $names = array_merge($names, $this->descendantCategoryNames($child->airtable_id));
        }

        return array_values(array_unique($names));
    }

    /**
     * @return list<string>
     */
    private function descendantCategoryIds(string $parentAirtableId): array
    {
        $children = ProductCategory::query()
            ->where('parent_airtable_id', $parentAirtableId)
            ->get();

        $ids = [];
        foreach ($children as $child) {
            $ids[] = $child->airtable_id;
            $ids = array_merge($ids, $this->descendantCategoryIds($child->airtable_id));
        }

        return array_values(array_unique($ids));
    }

    public function categoryDashboardList(string $search = '', ?string $parent = null, int $perPage = 50, ?string $status = null): LengthAwarePaginator
    {
        $paginator = ProductCategory::query()
            ->with('updater:id,name')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('airtable_id', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when(filled($status) && $status !== 'all', function ($query) use ($status): void {
                if ($status === 'publish') {
                    $query->where(function ($q): void {
                        $q->whereNull('status')
                            ->orWhere('status', '')
                            ->orWhereRaw('LOWER(status) = ?', ['publish']);
                    });
                } else {
                    $query->whereRaw('LOWER(status) = ?', [strtolower($status)]);
                }
            })
            ->when(filled($parent) && $parent !== 'all', function ($query) use ($parent): void {
                if ($parent === 'root_only') {
                    $query->where(function ($q): void {
                        $q->whereNull('parent_airtable_id')
                            ->orWhere('parent_airtable_id', '');
                    });

                    return;
                }

                $rootCat = ProductCategory::query()
                    ->where('airtable_id', $parent)
                    ->orWhere('name', $parent)
                    ->first();

                if ($rootCat) {
                    $familyIds = array_merge([$rootCat->airtable_id], $this->descendantCategoryIds($rootCat->airtable_id));
                    $query->whereIn('airtable_id', $familyIds);
                } else {
                    $query->where('parent_airtable_id', $parent);
                }
            })
            ->orderByRaw('sort_order is null')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $parentIds = collect($paginator->items())
            ->pluck('parent_airtable_id')
            ->filter()
            ->unique()
            ->values();

        $parentsMap = $parentIds->isNotEmpty()
            ? ProductCategory::query()
                ->whereIn('airtable_id', $parentIds)
                ->pluck('name', 'airtable_id')
            : collect();

        $categoryNames = collect($paginator->items())->pluck('name')->filter()->values();

        $productCounts = [];
        if ($categoryNames->isNotEmpty()) {
            foreach ($categoryNames as $catName) {
                $productCounts[$catName] = Product::query()
                    ->where(function ($q) use ($catName): void {
                        $q->where('category', $catName)
                            ->orWhereJsonContains('categories', $catName);
                    })
                    ->count();
            }
        }

        foreach ($paginator->items() as $cat) {
            $cat->parent_name = $cat->parent_airtable_id ? ($parentsMap[$cat->parent_airtable_id] ?? null) : null;
            $cat->products_count = $productCounts[$cat->name] ?? 0;
        }

        return $paginator;
    }

    public function attributeDashboardList(
        string $search = '',
        ?string $group = null,
        ?bool $visibleOnly = null,
        int $perPage = 50,
        ?string $attributeName = null,
    ): LengthAwarePaginator {
        return ProductAttribute::query()
            ->with('updater:id,name')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('value', 'like', '%'.$search.'%')
                        ->orWhere('attribute_group', 'like', '%'.$search.'%')
                        ->orWhere('airtable_id', 'like', '%'.$search.'%');
                });
            })
            ->when(filled($group) && $group !== 'all', function ($query) use ($group): void {
                $query->where('attribute_group', $group);
            })
            ->when(filled($attributeName) && $attributeName !== 'all', function ($query) use ($attributeName): void {
                $query->where('name', $attributeName);
            })
            ->when($visibleOnly !== null, function ($query) use ($visibleOnly): void {
                $query->where('is_visible_on_filters', $visibleOnly);
            })
            ->orderByRaw('sort_order is null')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('value')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return list<string>
     */
    public function attributeGroups(): array
    {
        return ProductAttribute::query()
            ->whereNotNull('attribute_group')
            ->where('attribute_group', '!=', '')
            ->distinct()
            ->orderBy('attribute_group')
            ->pluck('attribute_group')
            ->all();
    }

    /**
     * @return list<string>
     */
    public function attributeNames(): array
    {
        return ProductAttribute::query()
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->distinct()
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    public function publishedByAirtableId(string $airtableId): ?Product
    {
        $product = Product::query()->where('airtable_id', $airtableId)->first();

        if ($product === null || ! $this->isPublished($product)) {
            return null;
        }

        return $product;
    }

    /**
     * @param  list<string>  $ids
     * @return Collection<int, Product>
     */
    public function publishedForQuoteIds(array $ids): Collection
    {
        $wanted = collect($ids)
            ->map(fn (mixed $id): string => trim((string) $id))
            ->filter()
            ->unique()
            ->values();

        if ($wanted->isEmpty()) {
            return collect();
        }

        $numericIds = $wanted
            ->filter(fn (string $id): bool => ctype_digit($id))
            ->map(fn (string $id): int => (int) $id)
            ->values()
            ->all();

        $products = Product::query()
            ->where(function ($query) use ($wanted, $numericIds): void {
                if (! empty($numericIds)) {
                    $query->whereIn('id', $numericIds);
                }
                $query->orWhereIn('airtable_id', $wanted->all())
                    ->orWhereIn('product_code', $wanted->all())
                    ->orWhereIn('slug', $wanted->all());
            })
            ->get()
            ->filter(fn (Product $product): bool => $this->isPublished($product));

        $matchedKeys = $products
            ->flatMap(fn (Product $product): array => $this->quoteLookupKeys($product))
            ->map(fn (string $key): string => mb_strtolower($key));

        $unmatched = $wanted->reject(
            fn (string $id): bool => $matchedKeys->contains(mb_strtolower($id)),
        );

        if ($unmatched->isNotEmpty()) {
            $mapped = Product::query()
                ->whereNotNull('sku_mappings')
                ->get()
                ->filter(function (Product $product) use ($unmatched): bool {
                    if (! $this->isPublished($product)) {
                        return false;
                    }

                    $keys = array_map('mb_strtolower', $this->quoteLookupKeys($product));

                    return $unmatched->contains(
                        fn (string $id): bool => in_array(mb_strtolower($id), $keys, true),
                    );
                });

            $products = $products->concat($mapped)->unique('id');
        }

        return $products->values();
    }

    /**
     * @return Collection<int, Product>
     */
    public function metricIdentities(): Collection
    {
        return Product::query()
            ->get(['airtable_id', 'product_name', 'product_code', 'cover', 'product_images']);
    }

    public function latestSync(): ?ProductSync
    {
        return ProductSync::query()->latest('id')->first();
    }

    public function isSyncRunning(): bool
    {
        $this->failStaleRunningSyncs();

        return ProductSync::query()
            ->where('status', ProductSyncStatus::Running)
            ->exists();
    }

    public function startSync(string $triggeredBy): ProductSync
    {
        $sync = new ProductSync([
            'status' => ProductSyncStatus::Running,
            'products_count' => 0,
            'started_at' => now(),
            'triggered_by' => $triggeredBy,
            'log' => now()->format('H:i:s').' Sync started ('.$triggeredBy.').',
        ]);
        $sync->save();

        return $sync;
    }

    public function appendSyncLog(ProductSync $sync, string $line): void
    {
        $entry = now()->format('H:i:s').' '.$line;
        $sync->log = trim((string) $sync->log."\n".$entry);
        $sync->save();
    }

    public function finishSync(ProductSync $sync, bool $ok, int $productCount, ?string $error = null): void
    {
        $sync->fill([
            'status' => $ok ? ProductSyncStatus::Ok : ProductSyncStatus::Failed,
            'products_count' => $productCount,
            'finished_at' => now(),
            'error' => $error,
        ]);
        $sync->save();

        if ($ok) {
            SitemapBuilder::clearCache();
            LlmsTxtBuilder::clearCache();
        }
    }

    public function failStaleRunningSyncs(bool $forceAll = false): void
    {
        $query = ProductSync::query()->where('status', ProductSyncStatus::Running);

        if (! $forceAll) {
            $query->where(function ($q): void {
                $q->where('started_at', '<', now()->subMinutes(3))
                    ->orWhere('updated_at', '<', now()->subMinutes(2));
            });
        }

        $query->get()->each(function (ProductSync $sync) use ($forceAll): void {
            $reason = $forceAll ? 'Manually force-reset running sync.' : 'Marked failed after 3 minutes without finishing.';
            $this->appendSyncLog($sync, $reason);
            $this->finishSync($sync, false, (int) $sync->products_count, $reason);
        });
    }

    /**
     * @param  class-string<Model>  $model
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $update
     */
    private function upsertByAirtableId(string $model, array $rows, array $update, int $chunkSize = 50): void
    {
        if ($rows === []) {
            return;
        }

        foreach (array_chunk($rows, $chunkSize) as $chunk) {
            $model::upsert($chunk, uniqueBy: ['airtable_id'], update: $update);
        }
    }

    /**
     * @param  class-string<Model>  $model
     * @param  list<string>  $keepAirtableIds
     */
    private function pruneMissing(string $model, array $keepAirtableIds): void
    {
        $query = $model::query();

        if ($keepAirtableIds !== []) {
            $query->whereNotIn('airtable_id', $keepAirtableIds);
        }

        $query->update([
            'deleted_at' => now(),
            'deleted_by' => Auth::id(),
            'updated_at' => now(),
        ]);
    }

    private function storedJson(mixed $value): ?string
    {
        $items = $this->storedArray($value);

        if ($items === null) {
            return null;
        }

        return json_encode($items);
    }

    private function storedString(mixed $value, int $max = 191): ?string
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                $string = $this->storedString($item, $max);

                if ($string !== null) {
                    return $string;
                }
            }

            return null;
        }

        if ($value === null || $value === '') {
            return null;
        }

        return mb_substr((string) $value, 0, $max);
    }

    /**
     * @param  array<string, mixed>  $product
     */
    private function storedOrder(array $product): ?int
    {
        foreach (['order', 'sort_order'] as $key) {
            if (! isset($product[$key]) || ! is_numeric($product[$key])) {
                continue;
            }

            $value = (float) $product[$key];

            if (is_finite($value)) {
                return (int) $value;
            }
        }

        return null;
    }

    private function storedText(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    /**
     * @return array<int|string, mixed>|null
     */
    private function storedArray(mixed $value): ?array
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        return is_array($value) ? $value : [$value];
    }

    private function storedAssetPath(mixed $value, ?int $maxLength = 500): ?string
    {
        if (is_string($value)) {
            $path = trim($value);

            if ($path === '') {
                return null;
            }

            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $maxLength === null ? $path : mb_substr($path, 0, $maxLength);
            }

            $path = ltrim($path, '/');

            if (str_starts_with($path, 'assets/')) {
                return $maxLength === null ? $path : mb_substr($path, 0, $maxLength);
            }

            return null;
        }

        if (! is_array($value)) {
            return null;
        }

        foreach ($value as $item) {
            $candidate = is_array($item) ? ($item['url'] ?? $item['icon'] ?? null) : $item;
            $path = $this->storedAssetPath($candidate, $maxLength);

            if ($path !== null) {
                return $path;
            }
        }

        return null;
    }

    private function isPublished(Product $product): bool
    {
        return $product->isPublished();
    }

    /**
     * @return list<string>
     */
    private function quoteLookupKeys(Product $product): array
    {
        $keys = [
            (string) $product->id,
            trim((string) $product->airtable_id),
            trim((string) $product->product_code),
            trim((string) $product->slug),
        ];

        $mappings = $product->sku_mappings;

        if (is_array($mappings)) {
            foreach ($mappings as $key => $value) {
                if (is_string($key)) {
                    $keys[] = trim($key);
                }

                if (is_string($value)) {
                    $keys[] = trim($value);
                }
            }
        }

        return array_values(array_filter($keys, fn (string $key): bool => $key !== ''));
    }

    /**
     * @return array{0: list<string>, 1: list<string>, 2: array<string, list<string>>}
     */
    private function attributeCatalogMeta(): array
    {
        $filterableAttributes = ProductAttribute::query()
            ->where('is_visible_on_filters', true)
            ->orderByRaw('sort_order is null')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name')
            ->unique()
            ->values()
            ->all();

        $attributeGroupsOrder = ProductAttribute::query()
            ->orderByRaw('sort_order is null')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name')
            ->unique()
            ->values()
            ->all();

        $attributesList = ProductAttribute::query()
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->orderByRaw('sort_order is null')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['name', 'value']);

        $attributeValuesOrder = [];
        foreach ($attributesList as $attr) {
            $attrName = trim((string) $attr->name);
            $attrVal = trim((string) $attr->value);
            if ($attrName !== '' && $attrVal !== '') {
                $attributeValuesOrder[$attrName] ??= [];
                if (! in_array($attrVal, $attributeValuesOrder[$attrName], true)) {
                    $attributeValuesOrder[$attrName][] = $attrVal;
                }
            }
        }

        return [$filterableAttributes, $attributeGroupsOrder, $attributeValuesOrder];
    }
}
