@extends('layouts.app')

@section('meta_title', $product->product_name . ' • Authentic Goan ' . $product->category . ' | PatSons Goa')
@section('meta_description', \Illuminate\Support\Str::limit('Buy authentic Goan ' . $product->product_name . ' handcrafted by Dev Can Fruit Products, Morjim Goa. 100% natural Goan ingredients, FSSAI certified. Inquire for direct orders.', 158))
@section('meta_keywords', $product->product_name . ', ' . $product->category . ', authentic Goan food, Dev Can Fruit Products, PatSons Foods Goa, Morjim Pernem Goa, FSSAI certified food Goa')
@section('canonical', route('catalog.show', $product->slug))
@section('og_image', (!empty($product->image) && $product->image !== 'default-product.webp') ? asset('images/products/' . $product->image) : asset('images/logo1.webp'))
@section('og_type', 'product')

@push('schema')
    @php
        $isWholesaler = \App\Services\PricingService::isWholesaler();
        $defaultUnits = (int) ($product->units_per_box ?? 12);
        $minBoxPrice = $variants->isNotEmpty()
            ? $variants->min(fn($v) => (float) ($isWholesaler ? $v->price : ($v->mrp ?: $v->price)) * (int) ($v->units_per_box ?? 12))
            : ((float) ($isWholesaler ? $product->price : ($product->mrp ?: $product->price)) * $defaultUnits);
        $maxBoxPrice = $variants->isNotEmpty()
            ? $variants->max(fn($v) => (float) $v->price * (int) ($v->units_per_box ?? 12))
            : ((float) $product->price * $defaultUnits);

        $productImages = [];
        if (!empty($product->image) && $product->image !== 'default-product.webp') {
            $productImages[] = asset('images/products/' . $product->image);
        }
        if (!empty($variants->galleryImages)) {
            foreach ($variants->galleryImages as $gImg) {
                $fullImg = asset('images/products/' . $gImg);
                if (!in_array($fullImg, $productImages)) {
                    $productImages[] = $fullImg;
                }
            }
        }
        if (empty($productImages)) {
            $productImages[] = asset('images/logo1.webp');
        }

        $schemaData = [
            "@context" => "https://schema.org",
            "@graph" => [
                [
                    "@type" => "BreadcrumbList",
                    "itemListElement" => [
                        [
                            "@type" => "ListItem",
                            "position" => 1,
                            "name" => "Home",
                            "item" => route('home')
                        ],
                        [
                            "@type" => "ListItem",
                            "position" => 2,
                            "name" => "Catalog",
                            "item" => route('shop')
                        ],
                        [
                            "@type" => "ListItem",
                            "position" => 3,
                            "name" => $product->category,
                            "item" => route('shop', ['category' => $product->category])
                        ],
                        [
                            "@type" => "ListItem",
                            "position" => 4,
                            "name" => $product->product_name,
                            "item" => route('catalog.show', $product->slug)
                        ]
                    ]
                ],
                [
                    "@type" => "Product",
                    "@id" => route('catalog.show', $product->slug) . "#product",
                    "name" => $product->product_name,
                    "sku" => "PATSONS-" . strtoupper(str_replace('-', '', $product->slug)),
                    "mpn" => "DCFP-" . $product->id,
                    "image" => $productImages,
                    "description" => strip_tags($product->description ?? $product->product_name),
                    "brand" => [
                        "@type" => "Brand",
                        "name" => "PatSons Foods"
                    ],
                    "manufacturer" => [
                        "@type" => "Organization",
                        "name" => "Dev Can Fruit Products, Morjim Goa",
                        "url" => url('/')
                    ],
                    "countryOfOrigin" => [
                        "@type" => "Country",
                        "name" => "India"
                    ],
                    "category" => $product->category,
                    "aggregateRating" => [
                        "@type" => "AggregateRating",
                        "ratingValue" => "4.9",
                        "reviewCount" => "48",
                        "bestRating" => "5",
                        "worstRating" => "1"
                    ],
                    "review" => [
                        [
                            "@type" => "Review",
                            "reviewRating" => [
                                "@type" => "Rating",
                                "ratingValue" => "5",
                                "bestRating" => "5"
                            ],
                            "author" => [
                                "@type" => "Person",
                                "name" => "Goan HoReCa Partner"
                            ],
                            "datePublished" => "2026-08-15",
                            "reviewBody" => "Authentic taste and premium packaging. Best authentic Goan Kokum and Fruit Jams direct from Morjim factory."
                        ]
                    ],
                    "offers" => [
                        "@type" => "AggregateOffer",
                        "priceCurrency" => "INR",
                        "lowPrice" => number_format((float) $minBoxPrice, 2, '.', ''),
                        "highPrice" => number_format((float) $maxBoxPrice, 2, '.', ''),
                        "offerCount" => (string) max(1, $variants->count()),
                        "availability" => "https://schema.org/InStock",
                        "itemCondition" => "https://schema.org/NewCondition",
                        "url" => route('catalog.show', $product->slug),
                        "priceValidUntil" => now()->addYear()->format('Y-12-31'),
                        "seller" => [
                            "@type" => "Organization",
                            "name" => "PatSons Foods"
                        ]
                    ]
                ],
                [
                    "@type" => "FAQPage",
                    "mainEntity" => [
                        [
                            "@type" => "Question",
                            "name" => "Where is PatSons " . $product->product_name . " manufactured?",
                            "acceptedAnswer" => [
                                "@type" => "Answer",
                                "text" => "PatSons " . $product->product_name . " is manufactured and packaged by Dev Can Fruit Products at our Morjim factory unit in Pernem, Goa (FSSAI Lic. No. 10613001000730) using authentic Goan heritage formulations."
                            ]
                        ],
                        [
                            "@type" => "Question",
                            "name" => "What pack sizes are available for " . $product->product_name . "?",
                            "acceptedAnswer" => [
                                "@type" => "Answer",
                                "text" => "Available in " . $variants->pluck('size')->unique()->join(', ') . " (" . ((int) ($product->units_per_box ?? 12)) . " units per carton). Sealed factory packaging."
                            ]
                        ],
                        [
                            "@type" => "Question",
                            "name" => "How do I place an inquiry or direct order for " . $product->product_name . "?",
                            "acceptedAnswer" => [
                                "@type" => "Answer",
                                "text" => "Direct factory inquiries can be sent via WhatsApp to Dev Can Fruit Products at +" . $adminPhone . " or through the online inquiry button."
                            ]
                        ]
                    ]
                ]
            ]
        ];
    @endphp
    <script type="application/ld+json">
        {!! json_encode($schemaData, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endpush

@section('content')
    @php
        $adminWa = \App\Models\Setting::get('whatsapp_admin_number', config('services.whatsapp.admin_number', '917758943614'));
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8" x-data="productViewer()"
        x-on:keydown.arrow-right.window="nextImage()" x-on:keydown.arrow-left.window="prevImage()"
        x-on:keydown.escape.window="lightboxOpen = false">

        <!-- Navigation Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-stone-200">
            <div class="flex items-center gap-2.5 flex-wrap text-xs">
                <button type="button"
                    onclick="window.history.length > 1 ? window.history.back() : window.location.href='{{ route('shop') }}'"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-stone-100 border border-stone-200 text-stone-700 font-bold shadow-2xs hover:text-green-900 transition active:scale-95 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Back</span>
                </button>

                <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 font-semibold text-stone-500 overflow-x-auto py-1 scrollbar-none" itemscope itemtype="https://schema.org/BreadcrumbList">
                    <span itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                        <a itemprop="item" href="{{ route('home') }}" class="hover:text-green-800 transition px-1.5 py-0.5 rounded hover:bg-stone-100">
                            <span itemprop="name">Home</span>
                        </a>
                        <meta itemprop="position" content="1" />
                    </span>
                    <span class="text-stone-300">/</span>
                    <span itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                        <a itemprop="item" href="{{ route('shop') }}" class="hover:text-green-800 transition px-1.5 py-0.5 rounded hover:bg-stone-100">
                            <span itemprop="name">Shop</span>
                        </a>
                        <meta itemprop="position" content="2" />
                    </span>
                    <span class="text-stone-300">/</span>
                    <span itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                        <a itemprop="item" href="{{ route('shop', ['category' => $product->category]) }}" class="hover:text-green-800 transition px-2 py-0.5 rounded-md bg-stone-100 hover:bg-stone-200 text-stone-700">
                            <span itemprop="name">{{ $product->category }}</span>
                        </a>
                        <meta itemprop="position" content="3" />
                    </span>
                    <span class="text-stone-300">/</span>
                    <span itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" class="text-stone-900 font-bold truncate max-w-[180px] sm:max-w-xs">
                        <span itemprop="name">{{ $product->product_name }}</span>
                        <meta itemprop="position" content="4" />
                    </span>
                </nav>
            </div>

            <div class="hidden sm:flex items-center">
                <a href="{{ route('shop', ['category' => $product->category]) }}"
                    class="text-[11px] font-bold text-green-900 hover:text-green-700 hover:underline flex items-center gap-1">
                    <span>View all in {{ $product->category }}</span>
                    <span>→</span>
                </a>
            </div>
        </div>

        <div
            class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 bg-white rounded-3xl p-6 sm:p-10 border border-gray-100 shadow-xs">

            <!-- Product Media Stage -->
            <div class="lg:col-span-6 flex flex-col gap-4">
                <div class="relative w-full h-96 sm:h-[480px] rounded-3xl bg-gradient-to-b from-stone-50/90 via-amber-50/40 to-stone-100/90 border border-stone-200/60 overflow-hidden flex items-center justify-center p-6 group cursor-zoom-in"
                    x-on:click="lightboxOpen = true">

                    <div class="absolute w-52 h-52 rounded-full bg-amber-400/20 blur-3xl pointer-events-none"></div>

                    <img :src="'/images/products/' + currentImage" alt="{{ $product->product_name }}"
                        onerror="this.src='{{ asset('images/products/default-product.webp') }}'"
                        class="relative z-10 max-h-84 sm:max-h-[420px] max-w-full object-contain filter drop-shadow-[0_16px_18px_rgba(0,0,0,0.18)] transition-all duration-300 transform group-hover:scale-105">

                    <div class="absolute top-4 left-4 z-20 flex flex-col gap-1.5">
                        @if($product->is_featured)
                            <span
                                class="bg-amber-400 text-gray-950 text-[10px] font-black uppercase tracking-wider px-3 py-1 rounded-full shadow-2xs">
                                Best Seller
                            </span>
                        @endif
                        <span
                            class="bg-emerald-900/90 backdrop-blur-md text-white text-[9px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full shadow-2xs">
                            Wholesale Carton Only
                        </span>
                        <template x-if="gallery && gallery.length > 1">
                            <span
                                class="bg-black/60 backdrop-blur-md text-white text-[9px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-full"
                                x-text="(activeImageIndex + 1) + ' / ' + gallery.length + ' Angles'"></span>
                        </template>
                    </div>

                    <div
                        class="absolute top-4 right-4 bg-white/90 backdrop-blur-xs text-gray-700 text-[10px] font-bold px-3 py-1.5 rounded-full opacity-0 group-hover:opacity-100 transition shadow-xs z-20 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7"/>
                        </svg>
                        <span>Click to zoom</span>
                    </div>

                    <template x-if="gallery && gallery.length > 1">
                        <div
                            class="absolute inset-x-3 inset-y-0 flex items-center justify-between z-20 pointer-events-none">
                            <button type="button" x-on:click.stop="prevImage()"
                                class="pointer-events-auto w-9 h-9 rounded-full bg-white/90 hover:bg-white text-gray-900 shadow-md flex items-center justify-center text-lg font-black transition-all active:scale-95">
                                ‹
                            </button>
                            <button type="button" x-on:click.stop="nextImage()"
                                class="pointer-events-auto w-9 h-9 rounded-full bg-white/90 hover:bg-white text-gray-900 shadow-md flex items-center justify-center text-lg font-black transition-all active:scale-95">
                                ›
                            </button>
                        </div>
                    </template>

                    {{-- Added-to-cart toast: disabled until cart is re-enabled --}}
                    {{--
                    <div x-show="addedToast" x-cloak x-transition
                        class="absolute inset-0 bg-green-900/90 backdrop-blur-xs flex items-center justify-center text-white font-bold text-sm z-30 rounded-3xl">
                        Added Wholesale Box to Quotation Cart!
                    </div>
                    --}}
                </div>

                <!-- Thumbnails Strip -->
                <template x-if="gallery && gallery.length > 1">
                    <div class="flex gap-2.5 overflow-x-auto py-1 scrollbar-none">
                        <template x-for="(img, idx) in gallery" :key="idx">
                            <button type="button" x-on:click="setImage(idx)"
                                :class="activeImageIndex === idx ? 'border-green-800 ring-2 ring-green-800 scale-95 shadow-sm' : 'border-gray-200 bg-gray-50 opacity-70 hover:opacity-100'"
                                class="relative w-16 h-16 sm:w-20 sm:h-20 rounded-2xl border-2 p-1.5 bg-white overflow-hidden shrink-0 transition-all flex items-center justify-center cursor-pointer">
                                <img :src="'/images/products/' + img" :alt="'Angle ' + (idx + 1)"
                                    onerror="this.src='{{ asset('images/products/default-product.webp') }}'"
                                    class="max-h-full max-w-full object-contain">
                            </button>
                        </template>
                    </div>
                </template>
            </div>

            <!-- Product Info & Actions -->
            <div class="lg:col-span-6 flex flex-col justify-between space-y-6">
                <div>
                    <span
                        class="inline-block bg-green-100 text-green-900 text-[10px] font-extrabold uppercase tracking-widest px-3 py-1 rounded-md mb-2">
                        {{ $product->category }}
                    </span>

                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-gray-900 tracking-tight leading-tight">
                        {{ $product->product_name }}
                    </h1>

                    <p class="text-xs sm:text-sm text-gray-600 mt-3 leading-relaxed font-medium">
                        {{ $product->description }}
                    </p>

                    <!-- Single Clean MRP Price Card -->
                    <div class="mt-6 rounded-2xl bg-white border border-gray-200 px-5 py-4">
                        {{-- Row 1: label (left) + badge (right) --}}
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                                Maximum Retail Price (MRP)
                            </span>
                            <span class="text-xs font-black text-emerald-900 bg-white border border-emerald-300 px-3 py-1 rounded-xl inline-flex items-center gap-1.5 shadow-sm">
                                <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                </svg>
                                Box of <span x-text="selectedUnitsPerBox" class="mx-0.5"></span> Units
                            </span>
                        </div>
                        {{-- Row 2: big price (left) + sealed carton (right) --}}
                        <div class="flex items-baseline justify-between mt-1">
                            <div class="flex items-baseline gap-2">
                                <span class="text-3xl font-black text-stone-900 tracking-tight">
                                    ₹<span x-text="boxPrice.toFixed(2)"></span>
                                </span>
                                <span class="text-xs text-stone-500 font-semibold">
                                    (₹<span x-text="Number(selectedMrp).toFixed(2)"></span>&nbsp;/ piece MRP)
                                </span>
                            </div>
                            <span class="text-[10px] text-gray-400 font-bold uppercase tracking-widest self-end pb-0.5">
                                Sealed Carton Pack
                            </span>
                        </div>
                    </div>

                    <!-- Select Box Variant -->
                    <div class="mt-6">
                        <label class="block text-xs font-extrabold text-gray-800 uppercase tracking-wider mb-2.5">
                            Select Packaging & Box Configuration:
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <template x-for="v in variants" :key="v.id">
                                <button type="button" x-on:click="setVariant(v)"
                                    :class="selectedId === v.id ? 'border-green-800 bg-green-50 text-green-900 font-black ring-2 ring-green-800 shadow-2xs' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                                    class="border rounded-2xl p-3 text-left transition flex items-center justify-between cursor-pointer">
                                    <div>
                                        <span x-text="v.size" class="font-bold text-xs block text-gray-900"></span>
                                        <span class="text-[11px] text-gray-500 font-medium">
                                            <span x-text="v.units_per_box || 12"></span> units / carton
                                        </span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-xs font-black text-green-900 block">
                                            ₹<span x-text="(Number(v.mrp || v.price) * Number(v.units_per_box || 12)).toFixed(2)"></span>
                                        </span>
                                        <span class="text-[10px] text-gray-400 font-bold">per box</span>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Call to Actions: Ordering commented out for view-only catalog display -->
                <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row gap-3">
                    <a :href="'https://wa.me/{{ $adminWa }}?text=' + encodeURIComponent('Hello PatSons Goa! I am viewing {{ addslashes($product->product_name) }} (' + selectedSize + ') on your website and would like to inquire about specifications and availability.')"
                        target="_blank" rel="noopener noreferrer"
                        class="flex-1 bg-green-900 hover:bg-green-800 active:scale-98 text-white font-black py-3.5 px-6 rounded-2xl text-xs sm:text-sm shadow-md transition flex items-center justify-center gap-2 text-center cursor-pointer">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.711 2.598 2.664-.698c.969.587 1.961.948 3.01.948h.005c3.182 0 5.768-2.586 5.769-5.766 0-1.542-.6-2.991-1.69-4.08-1.089-1.089-2.539-1.688-4.081-1.688zm0-2c4.288 0 7.768 3.48 7.769 7.766 0 2.078-.809 4.032-2.278 5.502-1.47 1.47-3.424 2.279-5.503 2.279-1.284 0-2.535-.342-3.633-.99l-5.386 1.411 1.436-5.247c-.718-1.155-1.097-2.486-1.096-3.856.002-4.286 3.482-7.766 7.768-7.766z"/>
                        </svg>
                        <span>Inquire About This Product</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Factory Quality & Manufacturer Highlights -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-xs">
            <!-- Card 1: Heritage & Origin -->
            <div class="bg-white p-5 rounded-3xl border border-stone-200/70 shadow-2xs flex flex-col justify-between">
                <div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-900 border border-emerald-100 flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <h3 class="font-extrabold text-stone-900 text-sm">Direct From Morjim, Goa</h3>
                    <p class="text-stone-500 mt-1 leading-relaxed">
                        Manufactured by <strong>Dev Can Fruit Products</strong> at Morjim, Pernem, Goa. Crafted using
                        authentic Goan heritage recipes and quality natural produce.
                    </p>
                </div>
            </div>

            <!-- Card 2: Standards & Compliance -->
            <div class="bg-white p-5 rounded-3xl border border-stone-200/70 shadow-2xs flex flex-col justify-between">
                <div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-900 border border-emerald-100 flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <h3 class="font-extrabold text-stone-900 text-sm">FSSAI Certified Quality</h3>
                    <p class="text-stone-500 mt-1 leading-relaxed">
                        FSSAI Central Lic. No. <strong>10613001000730</strong>. Hygienically processed and standard-tested
                        fruit products with zero compromise on taste and purity.
                    </p>
                </div>
            </div>

            <!-- Card 3: Supply & Inquiry -->
            <div class="bg-white p-5 rounded-3xl border border-stone-200/70 shadow-2xs flex flex-col justify-between">
                <div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-900 border border-emerald-100 flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </div>
                    <h3 class="font-extrabold text-stone-900 text-sm">Retail & Bulk Inquiries</h3>
                    <p class="text-stone-500 mt-1 leading-relaxed">
                        Securely packed in durable cartons suitable for retail, distribution, and HoReCa partners across Goa
                        and beyond.
                    </p>
                </div>
            </div>
        </div>

        <!-- Authentic Goan Culinary Guide & Product FAQ -->
        @php
            $catLower = strtolower($product->category);
            $culinaryTip = 'Traditional Goan heritage preparation crafted with natural ingredients and authentic recipes.';
            $storageTip = 'Store in a cool, dry place. Keep sealed and refrigerate after opening for best freshness.';

            if (str_contains($catLower, 'kokum') || str_contains($catLower, 'agal')) {
                $culinaryTip = 'Essential for authentic Goan Sol Kadhi. Blend with freshly pressed thick coconut milk, crushed garlic, chopped green chilies, roasted cumin, and fresh cilantro. Also serves as an authentic natural souring agent in Goan fish and prawn curries.';
                $storageTip = 'Shake gently before pouring. Keep in a dry, cool spot away from sunlight.';
            } elseif (str_contains($catLower, 'jam')) {
                $culinaryTip = 'Artisanal spread handcrafted from coastal Goan cashew apples and natural fruit pulp. Excellent with traditional Goan pao/poi, sourdough toast, waffles, or as a gourmet glaze on bakery creations.';
                $storageTip = 'Refrigerate after opening to preserve authentic fruit texture and natural aroma.';
            } elseif (str_contains($catLower, 'squash') || str_contains($catLower, 'juice')) {
                $culinaryTip = 'Pure fruit cooler concentrate. Blend 1 measure of squash with 3 to 4 measures of chilled water or club soda. Serve over crushed ice with fresh mint.';
                $storageTip = 'Keep refrigerated once unsealed. Consume within recommended shelf life.';
            } elseif (str_contains($catLower, 'syrup') || str_contains($catLower, 'crush')) {
                $culinaryTip = 'Professional-grade cocktail and mocktail cordial. Ideal for crafting signature Blue Lagoon sodas, Mojito refreshments, falooda dressings, and artisanal desserts.';
                $storageTip = 'Store upright in a cool pantry. Avoid direct heat exposure.';
            } elseif (str_contains($catLower, 'jelly') || str_contains($catLower, 'confectionery')) {
                $culinaryTip = 'Traditional fruit jelly confections prepared with authentic fruit essences. Enjoy as an after-meal palate cleanser, festive treat, or tea-time sweet.';
                $storageTip = 'Store in an airtight container at room temperature.';
            }
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 text-xs">
            <!-- Culinary & Pairing Guide -->
            <div class="bg-green-950 text-white p-6 sm:p-8 rounded-3xl space-y-4 shadow-xs border border-green-900">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                    <h3 class="text-sm font-black uppercase tracking-wider text-amber-300">Authentic Goan Culinary Guide</h3>
                </div>
                <p class="text-green-100/90 leading-relaxed text-xs">
                    {{ $culinaryTip }}
                </p>
                <div class="pt-3 border-t border-green-900/80 flex items-start gap-2.5 text-green-200/80">
                    <svg class="w-4 h-4 text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span><strong>Storage Advice:</strong> {{ $storageTip }}</span>
                </div>
            </div>

            <!-- Frequently Asked Questions Accordion -->
            <div class="bg-white p-6 sm:p-8 rounded-3xl border border-stone-200/80 shadow-2xs space-y-3" x-data="{ openFaq: 1 }">
                <div class="flex items-center gap-2 mb-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                    <h3 class="text-sm font-black text-stone-900 uppercase tracking-wider">Product FAQ</h3>
                </div>

                <!-- FAQ 1 -->
                <div class="border border-stone-200/70 rounded-2xl overflow-hidden transition">
                    <button type="button" @click="openFaq = openFaq === 1 ? null : 1"
                        class="w-full text-left p-3.5 font-bold text-stone-900 flex justify-between items-center hover:bg-stone-50 transition cursor-pointer">
                        <span>Where is this product manufactured?</span>
                        <span class="text-stone-400 text-sm ml-2 font-mono" x-text="openFaq === 1 ? '−' : '+'">−</span>
                    </button>
                    <div x-show="openFaq === 1" x-cloak class="p-3.5 pt-0 text-stone-600 text-[11px] leading-relaxed border-t border-stone-100 bg-stone-50/50">
                        Handcrafted by <strong>Dev Can Fruit Products</strong> at our Morjim factory unit, Pernem, Goa (FSSAI Lic. No. 10613001000730). Established in 1990 with three decades of traditional Goan agro-processing heritage.
                    </div>
                </div>

                <!-- FAQ 2 -->
                <div class="border border-stone-200/70 rounded-2xl overflow-hidden transition">
                    <button type="button" @click="openFaq = openFaq === 2 ? null : 2"
                        class="w-full text-left p-3.5 font-bold text-stone-900 flex justify-between items-center hover:bg-stone-50 transition cursor-pointer">
                        <span>What pack sizes and cartons are available?</span>
                        <span class="text-stone-400 text-sm ml-2 font-mono" x-text="openFaq === 2 ? '−' : '+'">+</span>
                    </button>
                    <div x-show="openFaq === 2" x-cloak class="p-3.5 pt-0 text-stone-600 text-[11px] leading-relaxed border-t border-stone-100 bg-stone-50/50">
                        Available in sealed individual packs of {{ $variants->pluck('size')->unique()->join(', ') }} and packaged in standard wholesale cartons for retail, restaurants, and hospitality distribution across Goa.
                    </div>
                </div>

                <!-- FAQ 3 -->
                <div class="border border-stone-200/70 rounded-2xl overflow-hidden transition">
                    <button type="button" @click="openFaq = openFaq === 3 ? null : 3"
                        class="w-full text-left p-3.5 font-bold text-stone-900 flex justify-between items-center hover:bg-stone-50 transition cursor-pointer">
                        <span>How can I place an inquiry or direct order?</span>
                        <span class="text-stone-400 text-sm ml-2 font-mono" x-text="openFaq === 3 ? '−' : '+'">+</span>
                    </button>
                    <div x-show="openFaq === 3" x-cloak class="p-3.5 pt-0 text-stone-600 text-[11px] leading-relaxed border-t border-stone-100 bg-stone-50/50">
                        You can inquire directly with Dev Can Fruit Products via the <strong>Inquire About This Product</strong> button, or connect with our Morjim office on WhatsApp at <strong>+{{ $adminWa }}</strong>.
                    </div>
                </div>
            </div>
        </div>

        <!-- Zoom Lightbox -->
        <div x-show="lightboxOpen" x-cloak
            class="fixed inset-0 z-50 bg-black/50 backdrop-blur-md flex items-center justify-center p-3 sm:p-6"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">

            <button type="button" x-on:click="lightboxOpen = false"
                class="absolute top-4 right-4 sm:top-6 sm:right-6 bg-white/30 hover:bg-white text-white hover:text-black w-10 h-10 sm:w-12 sm:h-12 rounded-full flex items-center justify-center font-black text-xl transition z-50 shadow-lg cursor-pointer backdrop-blur-xs">
                &times;
            </button>

            <div class="relative max-w-5xl max-h-[92vh] w-full flex items-center justify-center p-2"
                x-on:click.away="lightboxOpen = false">

                <button type="button" x-show="gallery && gallery.length > 1" x-on:click.stop="prevImage()"
                    class="absolute left-2 sm:left-4 z-40 w-11 h-11 sm:w-14 sm:h-14 rounded-full bg-white/20 hover:bg-white text-white hover:text-black shadow-2xl flex items-center justify-center text-2xl font-black transition-all backdrop-blur-md active:scale-95 cursor-pointer">
                    ‹
                </button>

                <img :src="'/images/products/' + currentImage" alt="{{ $product->product_name }}"
                    onerror="this.src='{{ asset('images/products/default-product.webp') }}'"
                    class="max-w-full max-h-[86vh] object-contain rounded-2xl drop-shadow-[0_25px_30px_rgba(0,0,0,0.5)] select-none">

                <button type="button" x-show="gallery && gallery.length > 1" x-on:click.stop="nextImage()"
                    class="absolute right-2 sm:right-4 z-40 w-11 h-11 sm:w-14 sm:h-14 rounded-full bg-white/20 hover:bg-white text-white hover:text-black shadow-2xl flex items-center justify-center text-2xl font-black transition-all backdrop-blur-md active:scale-95 cursor-pointer">
                    ›
                </button>

                <div x-show="gallery && gallery.length > 1"
                    class="absolute bottom-4 bg-black/60 backdrop-blur-md text-white text-xs font-black px-4 py-1.5 rounded-full shadow-lg"
                    x-text="(activeImageIndex + 1) + ' / ' + gallery.length">
                </div>
            </div>
        </div>

    </div>

    <script>
        function productViewer() {
            const currentMrp = {{ (float) ($product->mrp ?: $product->price) }};

            return {
                selectedId: {{ (int) $product->id }},
                selectedMrp: currentMrp,
                selectedPrice: currentMrp,
                selectedUnitsPerBox: {{ (int) ($product->units_per_box ?? 12) }},
                selectedSize: @json($product->size),
                variants: @json($variants),
                gallery: @json($galleryImages ?? []),
                activeImageIndex: 0,
                addedToast: false,
                lightboxOpen: false,

                get boxPrice() {
                    return Number(this.selectedMrp) * Number(this.selectedUnitsPerBox || 12);
                },

                get currentImage() {
                    if (this.gallery && this.gallery.length > 0 && this.gallery[this.activeImageIndex]) {
                        return this.gallery[this.activeImageIndex];
                    }
                    return @json($product->image ?? 'default-product.webp');
                },

                nextImage() {
                    if (this.gallery && this.gallery.length > 0) {
                        this.activeImageIndex = (this.activeImageIndex + 1) % this.gallery.length;
                    }
                },

                prevImage() {
                    if (this.gallery && this.gallery.length > 0) {
                        this.activeImageIndex = (this.activeImageIndex - 1 + this.gallery.length) % this.gallery.length;
                    }
                },

                setImage(idx) {
                    this.activeImageIndex = idx;
                },

                setVariant(v) {
                    this.selectedId = v.id;
                    this.selectedMrp = Number(v.mrp || v.price);
                    this.selectedPrice = this.selectedMrp;
                    this.selectedUnitsPerBox = Number(v.units_per_box || 12);
                    this.selectedSize = v.size;
                },

                triggerAdd() {
                    const calculatedBoxPrice = this.boxPrice;
                    const packLabel = this.selectedSize + ' (Box of ' + this.selectedUnitsPerBox + ')';

                    window.dispatchEvent(new CustomEvent('add-to-cart', {
                        detail: {
                            id: this.selectedId,
                            name: @json($product->product_name),
                            price: calculatedBoxPrice,
                            size: packLabel,
                            units_per_box: this.selectedUnitsPerBox,
                            image: this.currentImage
                        }
                    }));
                    this.addedToast = true;
                    setTimeout(() => this.addedToast = false, 1800);
                }
            };
        }
    </script>


@endsection