@extends('layouts.admin')

@section('content')
<div class="max-w-3xl bg-white rounded-3xl p-6 sm:p-8 border border-gray-200 shadow-sm space-y-6">
    <div class="flex justify-between items-center pb-4 border-b border-gray-100">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-gray-900 tracking-tight">Add New Product</h1>
            <p class="text-xs text-gray-500 mt-0.5">Add a new SKU or variant to the PatSons Goan product catalog.</p>
        </div>
        <a href="{{ route('admin.products') }}" class="text-xs font-bold text-gray-500 hover:text-gray-900 px-3 py-1.5 rounded-xl bg-gray-50 hover:bg-gray-100 border border-gray-200 transition">← Back to Catalog</a>
    </div>

    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-800 p-4 rounded-2xl text-xs space-y-1.5">
            <div class="flex items-center gap-2 font-bold text-red-900">
                <svg class="w-4 h-4 text-red-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                <span>Please correct the following errors:</span>
            </div>
            <ul class="list-disc pl-6 space-y-0.5 text-red-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" class="space-y-5 text-xs font-bold">
        @csrf

        {{-- Product Name --}}
        <div>
            <label class="block uppercase tracking-wider text-gray-600 text-[11px] mb-1.5">Product Name <span class="text-red-500">*</span></label>
            <input type="text" name="product_name" value="{{ old('product_name') }}" required placeholder="e.g. Kokum Agal (Pure Extract)"
                class="w-full bg-gray-50 border border-gray-200 rounded-xl p-3 text-sm text-gray-900 font-bold outline-none focus:ring-2 focus:ring-green-800 focus:bg-white transition">
        </div>

        {{-- Category & Pack Size --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block uppercase tracking-wider text-gray-600 text-[11px] mb-1.5">Category <span class="text-red-500">*</span></label>
                <input type="text" name="category" list="cat-list" value="{{ old('category') }}" required placeholder="e.g. Kokum & Agal"
                    class="w-full bg-gray-50 border border-gray-200 rounded-xl p-3 text-gray-900 font-bold outline-none focus:ring-2 focus:ring-green-800 focus:bg-white transition">
                <datalist id="cat-list">
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}">
                    @endforeach
                </datalist>
            </div>
            <div>
                <label class="block uppercase tracking-wider text-gray-600 text-[11px] mb-1.5">Pack Size Label <span class="text-red-500">*</span></label>
                <input type="text" name="size" value="{{ old('size') }}" required placeholder="e.g. 500ml Bottle, 1 Litre Bottle, 500g Jar"
                    class="w-full bg-gray-50 border border-gray-200 rounded-xl p-3 text-gray-900 font-bold outline-none focus:ring-2 focus:ring-green-800 focus:bg-white transition">
            </div>
        </div>

        {{-- Pricing Grid: MRP Retail vs Wholesale Rate --}}
        <div class="bg-amber-50/70 border border-amber-200 rounded-2xl p-4 space-y-3">
            <span class="text-[10px] font-black uppercase tracking-wider text-amber-900 block">Pricing & Packaging Configuration</span>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block uppercase tracking-wider text-emerald-900 text-[11px] mb-1">
                        MRP Retail Price (₹) <span class="text-red-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="mrp" value="{{ old('mrp') }}" required placeholder="e.g. 150.00"
                        class="w-full bg-white border border-emerald-300 rounded-xl p-3 text-gray-900 font-black text-sm outline-none focus:ring-2 focus:ring-emerald-700">
                    <p class="text-[10px] text-emerald-700 mt-1 font-medium">Customer-facing retail price per single unit on storefront.</p>
                </div>
                <div>
                    <label class="block uppercase tracking-wider text-gray-700 text-[11px] mb-1">
                        Wholesale Unit Price (₹)
                    </label>
                    <input type="number" step="0.01" min="0" name="price" value="{{ old('price') }}" placeholder="e.g. 45.00"
                        class="w-full bg-white border border-gray-300 rounded-xl p-3 text-gray-900 font-black text-sm outline-none focus:ring-2 focus:ring-gray-700">
                    <p class="text-[10px] text-gray-500 mt-1 font-medium">Trade rate per piece for wholesale orders (optional, defaults to MRP).</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                <div>
                    <label class="block uppercase tracking-wider text-gray-700 text-[11px] mb-1">
                        Units per Box / Carton <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="units_per_box" value="{{ old('units_per_box', 12) }}" required min="1" placeholder="12"
                        class="w-full bg-white border border-gray-300 rounded-xl p-3 text-gray-900 font-bold outline-none focus:ring-2 focus:ring-green-800">
                    <p class="text-[10px] text-gray-500 mt-1 font-medium">Number of bottles/jars packed per master carton.</p>
                </div>
                <div>
                    <label class="block uppercase tracking-wider text-gray-700 text-[11px] mb-1">
                        Min Order Qty (Pieces)
                    </label>
                    <input type="number" name="min_order_qty" value="{{ old('min_order_qty', 12) }}" min="1" placeholder="12"
                        class="w-full bg-white border border-gray-300 rounded-xl p-3 text-gray-900 font-bold outline-none focus:ring-2 focus:ring-green-800">
                    <p class="text-[10px] text-gray-500 mt-1 font-medium">Minimum quantity required for bulk ordering.</p>
                </div>
            </div>
        </div>

        {{-- Description --}}
        <div>
            <label class="block uppercase tracking-wider text-gray-600 text-[11px] mb-1.5">Description & Culinary Notes</label>
            <textarea name="description" rows="3" placeholder="Handcrafted from pure coastal Goan fruits..."
                class="w-full bg-gray-50 border border-gray-200 rounded-xl p-3 text-gray-900 font-normal text-xs outline-none focus:ring-2 focus:ring-green-800 focus:bg-white transition">{{ old('description') }}</textarea>
        </div>

        {{-- Product Photo & WebP / Transparency Option --}}
        <div class="bg-stone-50 border border-stone-200 rounded-2xl p-4 space-y-3">
            <div class="flex items-center justify-between">
                <label class="block uppercase text-stone-900 font-black text-[11px]">Product Photo</label>
                <span class="text-[10px] font-black uppercase tracking-wider text-stone-700 bg-stone-200 px-2 py-0.5 rounded-full">
                    Auto-Converts to WebP
                </span>
            </div>
            <input type="file" name="primary_image" accept="image/*"
                class="w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-green-800 file:text-white hover:file:bg-green-700 cursor-pointer">

            <div class="pt-2 border-t border-stone-200/80">
                <label class="flex items-start gap-2.5 cursor-pointer select-none">
                    <input type="checkbox" name="remove_bg" value="1" {{ old('remove_bg') ? 'checked' : '' }}
                        class="w-4 h-4 mt-0.5 text-green-800 rounded border-gray-300 focus:ring-green-700 cursor-pointer">
                    <div>
                        <span class="text-xs font-bold text-gray-900 block">Remove background & make transparent</span>
                        <span class="text-[10px] text-gray-500 font-normal block mt-0.5">
                            Leave <strong>unchecked</strong> to preserve original photo background. Check this if you want solid studio backgrounds automatically removed.
                        </span>
                    </div>
                </label>
            </div>
        </div>

        {{-- Status Toggles --}}
        <div class="flex flex-wrap items-center gap-6 pt-2">
            <label class="flex items-center gap-2 cursor-pointer select-none">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }}
                    class="w-4 h-4 text-green-800 rounded border-gray-300 focus:ring-green-700 cursor-pointer">
                <span class="text-xs font-bold text-gray-800">Active / Live in Store</span>
            </label>

            <label class="flex items-center gap-2 cursor-pointer select-none">
                <input type="checkbox" name="in_stock" value="1" {{ old('in_stock', '1') ? 'checked' : '' }}
                    class="w-4 h-4 text-green-800 rounded border-gray-300 focus:ring-green-700 cursor-pointer">
                <span class="text-xs font-bold text-gray-800">In Stock</span>
            </label>

            <label class="flex items-center gap-2 cursor-pointer select-none">
                <input type="checkbox" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }}
                    class="w-4 h-4 text-green-800 rounded border-gray-300 focus:ring-green-700 cursor-pointer">
                <span class="text-xs font-bold text-gray-800">Featured / Best Seller</span>
            </label>
        </div>

        <button type="submit"
            class="w-full bg-green-800 hover:bg-green-700 text-white font-black py-3.5 rounded-xl shadow transition mt-4 cursor-pointer text-sm">
            Save Product to Catalog →
        </button>
    </form>
</div>
@endsection
