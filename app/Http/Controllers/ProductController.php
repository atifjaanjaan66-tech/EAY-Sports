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
        $query = Product::where('status', true)->with(['categories']);

        // 1. Search Query (Title, Description, or SKU)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }1 =-0987as

        // 2. Category Filter
        if ($request->filled('category') && strtolower($request->input('category')) !== 'all') {
            $categorySlug = strtolower($request->input('category'));
            $query->whereHas('categories', function ($q) use ($categorySlug) {
                $q->where('slug', $categorySlug);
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
                'category' => $product->categories->first()->name ?? 'Accessories',
                'subcategory' => $product->categories->first()->slug ?? 'accessories',
            ];
        });

        return Inertia::render('Products', [
            'products' => $products,
            'filters' => $request->only(['search', 'category', 'subcategory', 'price_max', 'sort'])
        ]);
    }

    /**
     * Display details of a single product.
     */
    public function show($id)
    {
        $product = Product::with(['categories', 'images'])
            ->where('id', $id)
            ->orWhere('slug', $id)
            ->first();

        if ($product) {
            $images = collect();
            if ($product->featured_image) {
                $images->push('/storage/' . $product->featured_image);
            }
            foreach ($product->images as $img) {
                $images->push('/storage/' . $img->image_path);
            }
            if ($images->isEmpty()) {
                $images->push('https://images.unsplash.com/photo-1551280857-2b9bbe52acf4?w=800&h=1000&fit=crop&q=80');
            }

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
                'category' => $product->categories->first()->name ?? 'Accessories',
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
        } else {
            $mappedProduct = null;
        }

        return Inertia::render('ProductDetails', [
            'id' => $id,
            'product' => $mappedProduct
        ]);
    }

    /**
     * Search products via clean backend database query.
     */
    public function search(Request $request)
    {
        $search = $request->query('query');
        if (strlen($search) < 2) {
            return response()->json([]);
        }

        $products = Product::where('status', true)
            ->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            })
            ->with(['categories'])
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
            //api resources check for better and optimize way to get data to reduce size of response json
            return response()->json($products);
    }
}
