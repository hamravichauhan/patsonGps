<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ProductCatalog;
use App\Models\Setting;
use App\Models\User;
use App\Services\ImageService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    /**
     * Clear dynamic storefront catalog caches on mutation
     */
    private function clearCatalogCache(): void
    {
        \Illuminate\Support\Facades\Cache::forget('active_catalog_categories');
        \Illuminate\Support\Facades\Cache::forget('catalog_disk_image_filenames');
    }

    // 1. Dashboard Metrics & Recent Quotes
    public function dashboard()
    {
        $stats = [
            'total_orders' => Order::count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'total_revenue' => Order::where('status', '!=', 'rejected')->sum('total_amount'),
            'total_products' => ProductCatalog::count(),
            'total_users' => User::count(),
        ];

        $recentOrders = Order::with('items')->latest()->take(8)->get();
        return view('admin.dashboard', compact('stats', 'recentOrders'));
    }

    // 2. Orders & Quotations Management
    public function orders(Request $request)
    {
        $query = Order::with('items')->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $orders = $query->paginate(15)->withQueryString();
        return view('admin.orders.index', compact('orders'));
    }

    public function updateOrderStatus(Request $request, $id, WhatsAppService $waService)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,dispatched,delivered,rejected',
            'admin_notes' => 'nullable|string'
        ]);

        $order = Order::with('items')->findOrFail($id);
        $oldStatus = $order->status;
        $order->update([
            'status' => $request->status,
            'admin_notes' => $request->admin_notes
        ]);

        // Background WhatsApp automated notification when status changes
        if ($oldStatus !== $request->status) {
            $statusEmoji = [
                'approved' => '✅',
                'dispatched' => '🚚',
                'delivered' => '🎉',
                'rejected' => '❌',
                'pending' => '⏳'
            ][$request->status] ?? '📋';

            $statusText = [
                'approved' => 'Approved & Preparing for Dispatch',
                'dispatched' => 'Dispatched from Morjim Factory',
                'delivered' => 'Successfully Delivered',
                'rejected' => 'Order Declined / Cancelled',
                'pending' => 'Pending Verification'
            ][$request->status] ?? ucfirst($request->status);

            $msg = "🌿 *PatSons Foods Goa - Order Update*\n"
                . "━━━━━━━━━━━━━━━━━━━━\n"
                . "Hello *{$order->customer_name}*,\n\n"
                . "Your Order *#{$order->order_number}* status has been updated to:\n"
                . "{$statusEmoji} *{$statusText}*\n\n"
                . "📍 *Delivery Location:* {$order->delivery_address}\n"
                . "💰 *Total Value:* ₹" . number_format($order->total_amount, 2) . "\n"
                . ($request->admin_notes ? "📝 *Factory Note:* {$request->admin_notes}\n" : "")
                . "━━━━━━━━━━━━━━━━━━━━\n"
                . "Thank you for partnering with Dev Can Fruit Products, Morjim - Goa.";

            $waService->queueMessage($order->customer_phone, $msg);
        }

        return back()->with('success', "Order #{$order->order_number} status updated to " . strtoupper($request->status) . " (WhatsApp alert queued).");
    }

    public function printInvoice($id)
    {
        $order = Order::with('items')->findOrFail($id);
        return view('admin.orders.invoice', compact('order'));
    }

    // 3. Product Catalog Grouped by Base Product
    public function products(Request $request)
    {
        if ($request->has('reset')) {
            session()->forget([
                'admin_product_search',
                'admin_product_category',
                'admin_product_status_filter'
            ]);
            return redirect()->route('admin.products');
        }

        if ($request->has('search')) {
            session(['admin_product_search' => $request->search]);
        }
        if ($request->has('category')) {
            session(['admin_product_category' => $request->category]);
        }
        if ($request->has('status_filter')) {
            session(['admin_product_status_filter' => $request->status_filter]);
        }

        $search = session('admin_product_search', $request->get('search', ''));
        $category = session('admin_product_category', $request->get('category', ''));
        $statusFilter = session('admin_product_status_filter', $request->get('status_filter', ''));

        $query = ProductCatalog::query();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('size', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (!empty($category)) {
            $query->where('category', $category);
        }

        if (!empty($statusFilter)) {
            if ($statusFilter === 'active') {
                $query->where('is_active', 1);
            } elseif ($statusFilter === 'hidden') {
                $query->where('is_active', 0);
            }
        }

        $allMatching = $query->orderBy('product_name')->get();
        $groupedProducts = $allMatching->groupBy('slug');

        $categories = ProductCatalog::distinct()->pluck('category')->filter();
        $totalCount = ProductCatalog::distinct('slug')->count('slug');
        $totalSkus = ProductCatalog::count();
        $liveCount = ProductCatalog::where('is_active', 1)->distinct('slug')->count('slug');
        $hiddenCount = ProductCatalog::where('is_active', 0)->distinct('slug')->count('slug');
        $inStockCount = ProductCatalog::where(function ($q) {
            $q->whereNull('in_stock')->orWhere('in_stock', 1);
        })->distinct('slug')->count('slug');
        $outOfStockCount = ProductCatalog::where('in_stock', 0)->distinct('slug')->count('slug');
        $featuredCount = ProductCatalog::where('is_featured', 1)->distinct('slug')->count('slug');

        return view('admin.products.index', compact(
            'groupedProducts',
            'categories',
            'totalCount',
            'totalSkus',
            'liveCount',
            'hiddenCount',
            'inStockCount',
            'outOfStockCount',
            'featuredCount',
            'search',
            'category',
            'statusFilter'
        ));
    }

    public function createProduct()
    {
        $categories = ProductCatalog::distinct()->pluck('category')->filter();
        return view('admin.products.create', compact('categories'));
    }

    public function storeProduct(Request $request)
    {
        $validated = $request->validate([
            'product_name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'size' => 'required|string|max:100',
            'mrp' => 'nullable|numeric|min:0',
            'price' => 'nullable|numeric|min:0',
            'units_per_box' => 'required|integer|min:1',
            'min_order_qty' => 'nullable|integer|min:1',
            'description' => 'nullable|string',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'in_stock' => 'nullable|boolean',
            'auto_approve_override' => 'nullable|boolean',
            'auto_approve_min_qty' => 'nullable|integer|min:1',
            'remove_bg' => 'nullable|boolean',
            'primary_image' => 'nullable|file|mimes:jpeg,png,jpg,webp,avif,gif,bmp,heic|max:20480',
            'images' => 'nullable|array',
            'images.*' => 'nullable|file|mimes:jpeg,png,jpg,webp,avif,gif,bmp,heic|max:20480',
        ]);

        $slug = Str::slug($validated['product_name']);
        $removeBg = $request->boolean('remove_bg', false);

        $primaryImage = 'default-product.webp';
        $galleryImages = [];

        $primaryFile = $request->file('primary_image') ?: $request->file('image_file');
        if ($primaryFile) {
            $primaryImage = ImageService::uploadAsWebp($primaryFile, 'products', 82, $slug . '-primary', $removeBg);
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $galleryImages[] = ImageService::uploadAsWebp($file, 'products', 82, $slug . '-gallery', $removeBg);
            }
        }

        if ($primaryImage === 'default-product.webp' && !empty($galleryImages)) {
            $primaryImage = $galleryImages[0];
        }

        // If no image uploaded and another variant with same slug exists, inherit its image
        if ($primaryImage === 'default-product.webp') {
            $existing = ProductCatalog::where('slug', $slug)
                ->whereNotNull('image')
                ->where('image', '!=', 'default-product.webp')
                ->first();
            if ($existing) {
                $primaryImage = $existing->image;
            }
        }

        $mrp = $request->filled('mrp') ? (float) $request->mrp : (float) ($request->price ?? 0);
        $price = $request->filled('price') ? (float) $request->price : $mrp;
        $unitsPerBox = (int) $validated['units_per_box'];
        $minQty = (int) ($request->min_order_qty ?: $unitsPerBox);

        $product = ProductCatalog::create([
            'product_name' => $validated['product_name'],
            'slug' => $slug,
            'category' => $validated['category'],
            'size' => $validated['size'],
            'price' => $price,
            'mrp' => $mrp > 0 ? $mrp : null,
            'units_per_box' => $unitsPerBox,
            'min_order_qty' => $minQty,
            'description' => $validated['description'] ?? null,
            'image' => $primaryImage,
            'images' => array_values(array_unique($galleryImages)),
            'is_featured' => $request->has('is_featured'),
            'is_active' => $request->has('is_active'),
            'in_stock' => $request->has('in_stock') ? (bool) $request->in_stock : true,
            'auto_approve_override' => $request->has('auto_approve_override'),
            'auto_approve_min_qty' => $request->filled('auto_approve_min_qty') ? (int) $request->auto_approve_min_qty : null,
        ]);

        $this->clearCatalogCache();

        return redirect()->route('admin.products')->with('success', "Product '{$product->product_name}' ({$product->size}) added to catalog!");
    }

    public function editProduct($id)
    {
        $product = ProductCatalog::findOrFail($id);
        $slug = $product->slug;

        $variants = ProductCatalog::where('slug', $slug)->orderBy('price')->get();
        $categories = ProductCatalog::distinct()->pluck('category')->filter();

        $assignedImages = [];
        if (!empty($product->image) && $product->image !== 'default-product.webp') {
            $assignedImages[] = basename($product->image);
        }
        if (is_array($product->images)) {
            foreach ($product->images as $img) {
                $base = basename($img);
                if (!in_array($base, $assignedImages)) {
                    $assignedImages[] = $base;
                }
            }
        }

        $cleanSlug = str_replace(['-', '_'], '', strtolower($slug));
        $allFoundImages = $assignedImages;

        $searchDirs = [
            public_path('images/products'),
            public_path('images/Products'),
            base_path('../../public_html/images/products'),
            base_path('../../public_html/images'),
            public_path('images'),
            public_path('storage/products'),
            public_path('storage'),
        ];

        foreach ($searchDirs as $dirPath) {
            if (is_dir($dirPath)) {
                $files = scandir($dirPath);
                foreach ($files as $file) {
                    if (in_array($file, ['.', '..', '.DS_Store', 'default-product.webp'])) {
                        continue;
                    }

                    $fileClean = str_replace(['-', '_'], '', strtolower(pathinfo($file, PATHINFO_FILENAME)));

                    if (str_starts_with($fileClean, substr($cleanSlug, 0, 7)) || str_contains($fileClean, substr($cleanSlug, 0, 7))) {
                        if (!in_array($file, $allFoundImages)) {
                            $allFoundImages[] = $file;
                        }
                    }
                }
            }
        }

        return view('admin.products.edit', compact('product', 'variants', 'categories', 'allFoundImages', 'assignedImages'));
    }

    public function updateProduct(Request $request, $id)
    {
        $mainProduct = ProductCatalog::findOrFail($id);
        $oldSlug = $mainProduct->slug;

        $request->validate([
            'product_name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'description' => 'nullable|string',
            'auto_approve_override' => 'nullable|boolean',
            'auto_approve_min_qty' => 'nullable|integer|min:1',
            'variants' => 'required|array|min:1',
            'variants.*.size' => 'required|string|max:100',
            'variants.*.price' => 'required|numeric|min:0',
            'variants.*.mrp' => 'nullable|numeric|min:0',
            'variants.*.units_per_box' => 'required|integer|min:1',
            'variants.*.min_order_qty' => 'nullable|integer|min:1',
            'primary_image' => 'nullable|file|mimes:jpeg,png,jpg,webp,avif,gif,bmp,heic|max:20480',
            'images' => 'nullable|array',
            'images.*' => 'nullable|file|mimes:jpeg,png,jpg,webp,avif,gif,bmp,heic|max:20480',
            'visible_images' => 'nullable|array',
            'primary_choice' => 'nullable|string',
        ]);

        $newSlug = Str::slug($request->product_name);
        $removeBg = $request->boolean('remove_bg', false);

        // Gallery and cover image processing
        $selectedGallery = $request->input('visible_images', []);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $selectedGallery[] = ImageService::uploadAsWebp($file, 'products', 82, $newSlug . '-gallery', $removeBg);
            }
        }

        $primaryImage = null;
        if ($request->hasFile('primary_image')) {
            $primaryImage = ImageService::uploadAsWebp($request->file('primary_image'), 'products', 82, $newSlug . '-primary', $removeBg);
        } elseif ($request->filled('primary_choice')) {
            $primaryImage = basename($request->primary_choice);
        }

        if (empty($primaryImage) && !empty($selectedGallery)) {
            $primaryImage = basename(reset($selectedGallery));
        }

        $cleanGallery = array_values(array_unique(array_map(fn($img) => basename($img), $selectedGallery)));
        $newSlug = Str::slug($request->product_name);
        $autoApproveOverride = $request->has('auto_approve_override');
        $autoApproveMinQty = $request->filled('auto_approve_min_qty') ? (int) $request->auto_approve_min_qty : null;
        $isFeatured = $request->has('is_featured');
        $resolvedImage = $primaryImage ?: ($mainProduct->image ?: 'default-product.webp');

        // Update all existing variants matching the old slug
        ProductCatalog::where('slug', $oldSlug)->update([
            'product_name' => $request->product_name,
            'slug' => $newSlug,
            'category' => $request->category,
            'description' => $request->description,
            'image' => $resolvedImage,
            'images' => $cleanGallery,
            'is_featured' => $isFeatured,
            'auto_approve_override' => $autoApproveOverride,
            'auto_approve_min_qty' => $autoApproveMinQty,
        ]);

        // Sync variants: collect submitted IDs so omitted variants get deleted
        $submittedVariantIds = [];

        // Update existing variant rows or create newly added size variants
        foreach ($request->input('variants') as $vData) {
            $mrpVal = !empty($vData['mrp']) ? (float) $vData['mrp'] : null;
            $unitsBox = (int) ($vData['units_per_box'] ?? 12);
            $minQty = !empty($vData['min_order_qty']) ? (int) $vData['min_order_qty'] : $unitsBox;

            if (!empty($vData['id'])) {
                $vModel = ProductCatalog::find($vData['id']);
                if ($vModel) {
                    $vModel->update([
                        'size' => $vData['size'],
                        'price' => $vData['price'],
                        'mrp' => $mrpVal,
                        'units_per_box' => $unitsBox,
                        'min_order_qty' => $minQty,
                        'is_active' => isset($vData['is_active']) ? (bool) $vData['is_active'] : true,
                    ]);
                    $submittedVariantIds[] = (int) $vModel->id;
                }
            } else {
                $newVariant = ProductCatalog::create([
                    'product_name' => $request->product_name,
                    'slug' => $newSlug,
                    'category' => $request->category,
                    'size' => $vData['size'],
                    'price' => $vData['price'],
                    'mrp' => $mrpVal,
                    'units_per_box' => $unitsBox,
                    'min_order_qty' => $minQty,
                    'description' => $request->description,
                    'image' => $resolvedImage,
                    'images' => $cleanGallery,
                    'is_featured' => $isFeatured,
                    'is_active' => true,
                    'auto_approve_override' => $autoApproveOverride,
                    'auto_approve_min_qty' => $autoApproveMinQty,
                ]);
                $submittedVariantIds[] = (int) $newVariant->id;
            }
        }

        // Delete any variant belonging to this product that was removed by the user (ensuring at least 1 remains)
        if (!empty($submittedVariantIds)) {
            ProductCatalog::where('slug', $newSlug)
                ->whereNotIn('id', $submittedVariantIds)
                ->delete();
        }

        $this->clearCatalogCache();

        return redirect()->route('admin.products')
            ->with('success', "Updated '{$request->product_name}' packaging and box rates successfully.");
    }

    public function toggleProductStatus($id)
    {
        $product = ProductCatalog::findOrFail($id);
        $newStatus = !$product->is_active;

        ProductCatalog::where('slug', $product->slug)->update([
            'is_active' => $newStatus
        ]);

        $statusLabel = $newStatus ? 'Visible in Store' : 'Hidden from Store';

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => (bool) $newStatus,
                'message' => "Product '{$product->product_name}' is now {$statusLabel}."
            ]);
        }

        return back()->with('success', "Product {$product->product_name} is now {$statusLabel}.");
    }

    public function toggleProductStock($id)
    {
        $product = ProductCatalog::findOrFail($id);
        $newStock = !($product->in_stock ?? true);

        ProductCatalog::where('slug', $product->slug)->update([
            'in_stock' => $newStock
        ]);

        $label = $newStock ? 'Marked In Stock' : 'Marked Out of Stock';

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'in_stock' => (bool) $newStock,
                'message' => "Product '{$product->product_name}' {$label}."
            ]);
        }

        return back()->with('success', "{$product->product_name} {$label}.");
    }

    public function toggleProductFeatured($id)
    {
        $product = ProductCatalog::findOrFail($id);
        $newFeatured = !$product->is_featured;

        ProductCatalog::where('slug', $product->slug)->update([
            'is_featured' => $newFeatured
        ]);

        $label = $newFeatured ? 'Marked as Featured / Best Seller' : 'Removed from Featured';

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_featured' => (bool) $newFeatured,
                'message' => "Product '{$product->product_name}' {$label}."
            ]);
        }

        return back()->with('success', "{$product->product_name} {$label}.");
    }

    public function quickUpdateVariant(Request $request, $id)
    {
        $variant = ProductCatalog::findOrFail($id);
        $request->validate([
            'price' => 'nullable|numeric|min:0',
            'mrp' => 'nullable|numeric|min:0',
            'units_per_box' => 'nullable|integer|min:1',
            'min_order_qty' => 'nullable|integer|min:1',
        ]);

        if ($request->filled('price')) {
            $variant->price = (float) $request->price;
        }
        if ($request->filled('mrp')) {
            $variant->mrp = (float) $request->mrp;
        }
        if ($request->filled('units_per_box')) {
            $variant->units_per_box = (int) $request->units_per_box;
        }
        if ($request->filled('min_order_qty')) {
            $variant->min_order_qty = (int) $request->min_order_qty;
        }
        $variant->save();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'price' => number_format($variant->price, 2),
                'mrp' => number_format($variant->mrp, 2),
                'units_per_box' => $variant->units_per_box,
                'box_price' => number_format($variant->box_price, 2),
                'message' => "Updated {$variant->size} variant (WS: ₹{$variant->price} | MRP: ₹{$variant->mrp}) successfully."
            ]);
        }

        return back()->with('success', "Updated {$variant->size} variant successfully.");
    }

    public function deleteVariant($id)
    {
        $variant = ProductCatalog::findOrFail($id);
        $slug = $variant->slug;
        $size = $variant->size;

        // Ensure this product has more than 1 variant so we don't orphan the product entirely
        $siblingCount = ProductCatalog::where('slug', $slug)->count();
        if ($siblingCount <= 1) {
            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete the only remaining size variant. Delete the entire product instead.'
                ], 422);
            }
            return back()->with('error', 'Cannot delete the only remaining size variant.');
        }

        $variant->delete();
        $this->clearCatalogCache();

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Deleted variant '{$size}' successfully."
            ]);
        }

        return back()->with('success', "Variant '{$size}' deleted.");
    }

    public function duplicateProduct($id)
    {
        $product = ProductCatalog::findOrFail($id);
        $baseName = preg_replace('/\s*\(Copy.*?\)$/', '', $product->product_name);
        $newName = $baseName . ' (Copy)';
        $newSlug = Str::slug($newName . '-' . Str::random(4));

        $newProduct = $product->replicate();
        $newProduct->product_name = $newName;
        $newProduct->slug = $newSlug;
        $newProduct->is_active = false; // Start draft
        $newProduct->save();

        return redirect()->route('admin.products.edit', $newProduct->id)
            ->with('success', "Duplicated '{$product->product_name}' to '{$newName}'. Customize pricing and details below.");
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|string|in:activate,deactivate,mark_in_stock,mark_out_of_stock,feature,unfeature,delete',
            'slugs' => 'required|array|min:1',
            'slugs.*' => 'string'
        ]);

        $slugs = $request->input('slugs');
        $action = $request->input('action');
        $count = count($slugs);

        switch ($action) {
            case 'activate':
                ProductCatalog::whereIn('slug', $slugs)->update(['is_active' => true]);
                $msg = "{$count} products activated and live in shop.";
                break;
            case 'deactivate':
                ProductCatalog::whereIn('slug', $slugs)->update(['is_active' => false]);
                $msg = "{$count} products hidden from shop.";
                break;
            case 'mark_in_stock':
                ProductCatalog::whereIn('slug', $slugs)->update(['in_stock' => true]);
                $msg = "{$count} products marked In Stock.";
                break;
            case 'mark_out_of_stock':
                ProductCatalog::whereIn('slug', $slugs)->update(['in_stock' => false]);
                $msg = "{$count} products marked Out of Stock.";
                break;
            case 'feature':
                ProductCatalog::whereIn('slug', $slugs)->update(['is_featured' => true]);
                $msg = "{$count} products marked as Featured / Best Seller.";
                break;
            case 'unfeature':
                ProductCatalog::whereIn('slug', $slugs)->update(['is_featured' => false]);
                $msg = "{$count} products removed from Featured.";
                break;
            case 'delete':
                ProductCatalog::whereIn('slug', $slugs)->delete();
                $msg = "{$count} products removed from catalog.";
                break;
            default:
                $msg = "Bulk action completed.";
        }

        $this->clearCatalogCache();

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    public function importPrices(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');

        // Strip UTF-8 BOM if present
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        // Read header row
        $headers = fgetcsv($handle, 0, ',', '"', '\\');
        if (!$headers) {
            return back()->with('error', 'Could not read CSV headers. Make sure you are uploading the exported Patsons catalog CSV.');
        }

        // Normalize headers (lowercase, trim)
        $headers = array_map(fn($h) => strtolower(trim($h)), $headers);

        // Map required columns (support both old and new export format)
        $colMap = [];
        foreach ($headers as $i => $h) {
            if (str_contains($h, 'sku')) $colMap['id'] = $i;
            elseif ($h === 'mrp (retail price inr)' || $h === 'mrp') $colMap['mrp'] = $i;
            elseif (str_contains($h, 'wholesale unit') || $h === 'unit price (inr)') $colMap['price'] = $i;
            elseif (str_contains($h, 'units per box')) $colMap['units_per_box'] = $i;
            elseif (str_contains($h, 'live in store')) $colMap['is_active'] = $i;
            elseif (str_contains($h, 'stock status')) $colMap['in_stock'] = $i;
        }

        if (!isset($colMap['id'])) {
            fclose($handle);
            return back()->with('error', 'CSV is missing the "SKU ID" column. Please use the exported catalog CSV format.');
        }

        $updated = [];
        $skipped = [];
        $errors  = [];

        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            $id = (int) trim($row[$colMap['id']] ?? 0);
            if (!$id) continue;

            $product = ProductCatalog::find($id);
            if (!$product) {
                $errors[] = "SKU #{$id}: Not found in database.";
                continue;
            }

            $changes = [];

            if (isset($colMap['mrp'])) {
                $newMrp = (float) trim($row[$colMap['mrp']]);
                if ($newMrp > 0 && round($newMrp, 2) !== round((float) $product->mrp, 2)) {
                    $changes['mrp'] = ['from' => $product->mrp, 'to' => $newMrp];
                    $product->mrp = $newMrp;
                }
            }

            if (isset($colMap['price'])) {
                $newPrice = (float) trim($row[$colMap['price']]);
                if ($newPrice > 0 && round($newPrice, 2) !== round((float) $product->price, 2)) {
                    $changes['price'] = ['from' => $product->price, 'to' => $newPrice];
                    $product->price = $newPrice;
                }
            }

            if (isset($colMap['units_per_box'])) {
                $newUpb = (int) trim($row[$colMap['units_per_box']]);
                if ($newUpb > 0 && $newUpb !== (int) $product->units_per_box) {
                    $changes['units_per_box'] = ['from' => $product->units_per_box, 'to' => $newUpb];
                    $product->units_per_box = $newUpb;
                }
            }

            if (isset($colMap['is_active'])) {
                $rawActive = strtolower(trim($row[$colMap['is_active']]));
                $newActive = in_array($rawActive, ['live', '1', 'yes', 'true', 'active']);
                if ($newActive !== (bool) $product->is_active) {
                    $changes['is_active'] = ['from' => $product->is_active ? 'LIVE' : 'HIDDEN', 'to' => $newActive ? 'LIVE' : 'HIDDEN'];
                    $product->is_active = $newActive;
                }
            }

            if (isset($colMap['in_stock'])) {
                $rawStock = strtolower(trim($row[$colMap['in_stock']]));
                $newStock = in_array($rawStock, ['in_stock', '1', 'yes', 'true']);
                if ($newStock !== (bool) ($product->in_stock ?? true)) {
                    $changes['in_stock'] = ['from' => ($product->in_stock ?? true) ? 'IN_STOCK' : 'OUT_OF_STOCK', 'to' => $newStock ? 'IN_STOCK' : 'OUT_OF_STOCK'];
                    $product->in_stock = $newStock;
                }
            }

            if (!empty($changes)) {
                $product->save();
                $updated[] = [
                    'id'   => $id,
                    'name' => $product->product_name,
                    'size' => $product->size,
                    'changes' => $changes,
                ];
            } else {
                $skipped[] = $product->product_name . ' (' . $product->size . ')';
            }
        }

        fclose($handle);
        $this->clearCatalogCache();

        return back()
            ->with('import_updated', $updated)
            ->with('import_skipped', count($skipped))
            ->with('import_errors', $errors)
            ->with('success', count($updated) . ' product variants updated from CSV import. ' . count($skipped) . ' already matched. ' . count($errors) . ' errors.');
    }

    public function exportCatalog()
    {
        $products = ProductCatalog::orderBy('category')->orderBy('product_name')->orderBy('price')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="patsons-catalog-' . date('Y-m-d') . '.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($products) {
            $file = fopen('php://output', 'w');
            // Add UTF-8 BOM for Microsoft Excel compatibility
            fputs($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'SKU ID',
                'Product Name',
                'Category',
                'Pack Size',
                'MRP (Retail Price INR)',
                'Wholesale Unit Price (INR)',
                'Units Per Box',
                'Box MRP (INR)',
                'Box Wholesale Price (INR)',
                'Live In Store',
                'Stock Status',
                'Featured Best Seller',
                'Vyapar Item ID',
                'Image File',
                'Storefront URL'
            ], ',', '"', '\\');

            $sanitize = function ($val) {
                if (is_string($val) && strlen($val) > 0 && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"])) {
                    return "'" . $val;
                }
                return $val;
            };

            foreach ($products as $p) {
                $mrpValue = (float) ($p->mrp ?: $p->price);
                $unitsBox = (int) ($p->units_per_box ?: 12);
                $boxMrp = $mrpValue * $unitsBox;

                fputcsv($file, array_map($sanitize, [
                    $p->id,
                    $p->product_name,
                    $p->category,
                    $p->size,
                    number_format($mrpValue, 2, '.', ''),
                    number_format($p->price, 2, '.', ''),
                    $unitsBox,
                    number_format($boxMrp, 2, '.', ''),
                    number_format($p->box_price, 2, '.', ''),
                    $p->is_active ? 'LIVE' : 'HIDDEN',
                    ($p->in_stock ?? true) ? 'IN_STOCK' : 'OUT_OF_STOCK',
                    $p->is_featured ? 'YES' : 'NO',
                    $p->vyapar_item_id ?? '',
                    $p->image ?? '',
                    url('/products/' . $p->slug),
                ]), ',', '"', '\\');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function deleteProductImage(Request $request, $id)
    {
        $product = ProductCatalog::findOrFail($id);
        $imageToDelete = basename($request->input('image_path'));

        $currentImages = is_array($product->images) ? $product->images : [];
        $updatedImages = array_filter($currentImages, function ($img) use ($imageToDelete) {
            return basename($img) !== $imageToDelete;
        });

        if (basename($product->image) === $imageToDelete) {
            $product->image = !empty($updatedImages) ? reset($updatedImages) : 'default-product.webp';
        }

        $product->images = array_values($updatedImages);
        $product->save();

        if (Storage::disk('public')->exists('products/' . $imageToDelete)) {
            Storage::disk('public')->delete('products/' . $imageToDelete);
        }

        return back()->with('success', 'Image removed from gallery.');
    }

    public function quickUpdateImage(Request $request, $id)
    {
        $product = ProductCatalog::findOrFail($id);
        $request->validate([
            'image' => 'required|file|mimes:jpeg,png,jpg,webp,avif,gif,bmp,heic|max:20480',
            'remove_bg' => 'nullable|boolean',
        ]);

        $removeBg = $request->boolean('remove_bg', false);
        $webpName = ImageService::uploadAsWebp($request->file('image'), 'products', 82, $product->slug . '-quick', $removeBg);
        $product->image = $webpName;
        $product->save();

        ProductCatalog::where('slug', $product->slug)->update(['image' => $webpName]);

        $this->clearCatalogCache();

        return back()->with('success', 'Product image updated to ' . $webpName);
    }

    public function resetToDefaultImage($id)
    {
        $product = ProductCatalog::findOrFail($id);
        ProductCatalog::where('slug', $product->slug)->update(['image' => 'default-product.webp']);
        return back()->with('success', 'Product image reset to default.');
    }

    public function updateImageTag(Request $request, $id)
    {
        $product = ProductCatalog::findOrFail($id);
        $request->validate([
            'tag' => 'required|string|in:auto,matched,mismatched,default'
        ]);
        ProductCatalog::where('slug', $product->slug)->update(['image_status' => $request->tag]);
        return back()->with('success', 'Image status tag updated.');
    }

    public function deleteProduct($id)
    {
        $product = ProductCatalog::findOrFail($id);

        if ($product->image && $product->image !== 'default-product.webp' && Storage::disk('public')->exists('products/' . basename($product->image))) {
            Storage::disk('public')->delete('products/' . basename($product->image));
        }
        if (is_array($product->images)) {
            foreach ($product->images as $img) {
                $base = basename($img);
                if (Storage::disk('public')->exists('products/' . $base)) {
                    Storage::disk('public')->delete('products/' . $base);
                }
            }
        }

        ProductCatalog::where('slug', $product->slug)->delete();

        $this->clearCatalogCache();

        return back()->with('success', 'Product and all its variants deleted.');
    }

    // 4. Users Directory
    public function users()
    {
        $users = User::latest()->paginate(20);
        return view('admin.users.index', compact('users'));
    }

    public function toggleWholesaler(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $user->is_wholesaler = !$user->is_wholesaler;
        if ($user->is_wholesaler) {
            $user->wholesale_requested = false;
        }
        $user->save();

        $statusLabel = $user->is_wholesaler ? 'approved as a Verified Wholesaler (B2B Pricing Unlocked)' : 'reverted to Standard Retail Customer';
        return back()->with('success', "Customer '{$user->name}' is now {$statusLabel}.");
    }

    // 5. Store Settings
    public function settings()
    {
        $adminUser = auth()->user();
        $adminPhone = Setting::get('whatsapp_admin_number', config('services.whatsapp.admin_number', '917758943614'));
        $minAutoQty = Setting::get('auto_approval_min_qty', 10);
        $autoApproveEnabled = Setting::get('auto_approval_enabled', 1);

        $viewName = view()->exists('admin.settings.index') ? 'admin.settings.index' : 'admin.settings';

        return view($viewName, compact('adminUser', 'adminPhone', 'minAutoQty', 'autoApproveEnabled'));
    }

    public function updateSettings(Request $request)
    {
        $admin = auth()->user();

        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email,' . $admin->id,
            'whatsapp_admin_number' => 'required|regex:/^[0-9]{10,15}$/',
            'auto_approval_min_qty' => 'required|integer|min:1',
            'auto_approval_enabled' => 'nullable|boolean',
            'current_password' => 'nullable|required_with:new_password',
            'new_password' => ['nullable', 'confirmed', Password::min(6)],
        ]);

        $admin->name = $request->name;
        $admin->email = $request->email;

        if ($request->filled('new_password')) {
            if (!Hash::check($request->current_password, $admin->password)) {
                return back()->withErrors(['current_password' => 'The provided current password does not match your account.']);
            }
            $admin->password = Hash::make($request->new_password);
        }

        $admin->save();

        $cleanPhone = preg_replace('/[^0-9]/', '', $request->whatsapp_admin_number);
        Setting::set('whatsapp_admin_number', $cleanPhone);
        Setting::set('auto_approval_min_qty', (int) $request->auto_approval_min_qty);
        Setting::set('auto_approval_enabled', $request->has('auto_approval_enabled') ? 1 : 0);

        return back()->with('success', 'Admin profile, credentials, and store settings updated successfully!');
    }

    // 6. Live WhatsApp QR Code Link Endpoint
    public function getWhatsAppQr()
    {
        $token = config('services.whatsapp.secret_token', env('WHATSAPP_SECRET_TOKEN'));
        $apiUrl = config('services.whatsapp.api_url', env('WHATSAPP_API_URL', 'http://127.0.0.1:21465/api/patsons-session'));

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $token,
            ])->timeout(10)->post("{$apiUrl}/start-session", [
                        'waitQrCode' => true
                    ]);

            $data = $response->json();
            $connected = ($data['connected'] ?? false) || in_array($data['state'] ?? '', ['CONNECTED', 'inChat', 'isLogged', 'chatsAvailable', 'qrReadSuccess']);

            return response()->json([
                'status' => 'success',
                'connected' => (bool) $connected,
                'qrcode' => $connected ? null : ($data['qrcode'] ?? null),
                'state' => $connected ? 'CONNECTED' : ($data['state'] ?? 'INITIALIZING')
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}