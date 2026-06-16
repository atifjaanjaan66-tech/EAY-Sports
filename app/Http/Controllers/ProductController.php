<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductController extends Controller
{
    /**
     * Display the storefront product catalog with database-level search and filtering.
     */
    public function index(Request $request)
    {
        $query = Product::where('status', true)->with(['categories.parent']);

        // 1. Search Query (Title, Description, or SKU)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // 2. Category Filter
        if ($request->filled('category') && strtolower($request->input('category')) !== 'all') {
            $categorySlug = strtolower($request->input('category'));
            $query->whereHas('categories', function ($q) use ($categorySlug) {
                $q->where('slug', $categorySlug)
                  ->orWhereHas('parent', function($pq) use ($categorySlug) {
                      $pq->where('slug', $categorySlug);
                  });
            });
        }

        // 3. Subcategory Filter
        if ($request->filled('subcategory')) {
            $subcategorySlug = strtolower($request->input('subcategory'));
            $query->whereHas('categories', function ($q) use ($subcategorySlug) {
                $q->where('slug', $subcategorySlug);
            });
        }

        // 4. Price Filter
        if ($request->filled('price_max')) {
            $query->where('price', '<=', (float) $request->input('price_max'));
        }

        // 5. Sorting
        $sort = $request->input('sort', 'featured');
        if ($sort === 'low_high') {
            $query->orderBy('price', 'asc');
        } elseif ($sort === 'high_low') {
            $query->orderBy('price', 'desc');
        } else {
            $query->latest('id'); // Featured or Latest
        }

        $products = $query->get()->map(function ($product) {
            $cat = $product->categories->first();
            $parentCatName = 'Accessories';
            $subCategorySlug = 'accessories';
            if ($cat) {
                $subCategorySlug = $cat->slug;
                $parentCatName = $cat->parent ? $cat->parent->name : $cat->name;
            }
            return [
                'id' => $product->id,
                'name' => $product->title,
                'slug' => $product->slug,
                'sku' => $product->sku,
                'short_description' => $product->short_description,
                'description' => $product->description,
                'price' => (float) $product->price,
                'sale_price' => $product->sale_price ? (float) $product->sale_price : null,
                'badge' => $product->is_featured ? 'Featured' : null,
                'customizable' => true,
                'rating' => 4.5,
                'reviews' => 124,
                'colors' => ['#1D4ED8', '#DC2626', '#16A34A'],
                'sizes' => ['S', 'M', 'L', 'XL'],
                'image' => $product->featured_image ? '/storage/' . $product->featured_image : 'https://images.unsplash.com/photo-1551280857-2b9bbe52acf4?w=400&h=400&fit=crop&q=80',
                'category' => $parentCatName,
                'subcategory' => $subCategorySlug,
            ];
        });

        $dbCategories = \App\Models\Category::where('status', true)
            ->whereNull('parent_id')
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($cat) {
                return [
                    'name' => $cat->name,
                    'slug' => $cat->slug,
                ];
            })
            ->toArray();

        return Inertia::render('Products', [
            'products' => $products,
            'categories' => array_merge([['name' => 'All', 'slug' => 'all']], $dbCategories),
            'filters' => $request->only(['search', 'category', 'subcategory', 'price_max', 'sort'])
        ]);
    }

    /**
     * Display details of a single product.
     */
    public function show($id)
    {
        $product = Product::with(['categories.parent', 'images'])
            ->where('id', $id)
            ->orWhere('slug', $id)
            ->first();

        if ($product) {
            $images = collect();
            $featuredPath = $product->featured_image ? '/storage/' . $product->featured_image : null;
            if ($featuredPath) {
                $images->push($featuredPath);
            }
            foreach ($product->images as $img) {
                $galleryPath = '/storage/' . $img->image_path;
                // Avoid duplicating the featured image if it also exists in gallery
                if ($galleryPath !== $featuredPath) {
                    $images->push($galleryPath);
                }
            }
            if ($images->isEmpty()) {
                $images->push('https://images.unsplash.com/photo-1551280857-2b9bbe52acf4?w=800&h=1000&fit=crop&q=80');
            }


            $cat = $product->categories->first();
            $mappedProduct = [
                'id' => $product->id,
                'name' => $product->title,
                'slug' => $product->slug,
                'sku' => $product->sku,
                'short_description' => $product->short_description,
                'description' => $product->description,
                'price' => (float) $product->price,
                'sale_price' => $product->sale_price ? (float) $product->sale_price : null,
                'badge' => $product->is_featured ? 'Featured' : null,
                'customizable' => true,
                'rating' => 4.5,
                'reviews' => 124,
                'colors' => [
                    ['name' => 'Blue', 'hex' => '#1D4ED8'],
                    ['name' => 'Red', 'hex' => '#DC2626'],
                    ['name' => 'Black', 'hex' => '#1e293b'],
                    ['name' => 'White', 'hex' => '#ffffff'],
                    ['name' => 'Green', 'hex' => '#16A34A']
                ],
                'sizes' => ['XS', 'S', 'M', 'L', 'XL', '2XL'],
                'images' => $images->toArray(),
                'category' => $cat ? ($cat->parent ? $cat->parent->name : $cat->name) : 'Accessories',
                'features' => is_array($product->features) && count($product->features) > 0
                    ? $product->features
                    : [
                        'Moisture-wicking fabric',
                        'Breathable mesh panels',
                        'Reinforced stitching',
                        'Athletic fit',
                        'Quick-dry technology',
                        'Fully customizable',
                    ],
            ];

            // Fetch related products dynamically
            $categoryIds = $product->categories->pluck('id')->toArray();
            $relatedQuery = Product::where('status', true)
                ->where('id', '!=', $product->id)
                ->whereHas('categories', function ($q) use ($categoryIds) {
                    $q->whereIn('categories.id', $categoryIds);
                })
                ->limit(3)
                ->get();

            if ($relatedQuery->count() < 3) {
                $additionalProducts = Product::where('status', true)
                    ->where('id', '!=', $product->id)
                    ->whereNotIn('id', $relatedQuery->pluck('id')->toArray())
                    ->limit(3 - $relatedQuery->count())
                    ->get();
                $relatedQuery = $relatedQuery->concat($additionalProducts);
            }

            $relatedProducts = $relatedQuery->map(function ($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->title,
                    'slug' => $p->slug,
                    'price' => (float) $p->price,
                    'rating' => 4.5,
                    'reviews' => 124,
                    'colors' => ['#1D4ED8', '#DC2626', '#16A34A'],
                    'image' => $p->featured_image ? '/storage/' . $p->featured_image : 'https://images.unsplash.com/photo-1551280857-2b9bbe52acf4?w=400&h=400&fit=crop&q=80',
                ];
            })->toArray();
        } else {
            $mappedProduct = null;
            $relatedProducts = [];
        }

        return Inertia::render('ProductDetails', [
            'id' => $id,
            'product' => $mappedProduct,
            'relatedProducts' => $relatedProducts
        ]);
    }

    /**
     * Search products via clean backend database query.
     */
    public function search(Request $request)
    {
        $search = $request->query('query');
        if (strlen($search) < 2) {
            return response()->json([
                'products' => [],
                'total' => 0
            ]);
        }

        $query = Product::where('status', true)
            ->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });

        $totalCount = $query->count();

        $products = $query->with(['categories'])
            ->limit(10)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->title,
                    'slug' => $product->slug,
                    'price' => (float) $product->price,
                    'rating' => 4.5,
                    'image' => $product->featured_image ? '/storage/' . $product->featured_image : 'https://images.unsplash.com/photo-1551280857-2b9bbe52acf4?w=80&h=80&fit=crop',
                    'category' => $product->categories->first()->name ?? 'Accessories',
                ];
            });

        return response()->json([
            'products' => $products,
            'total' => $totalCount
        ]);
    }
}
