<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Auto-heal database schema for mrp and wholesaler fields if migration was not executed
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('product_catalog')) {
                $needsMrp = !\Illuminate\Support\Facades\Schema::hasColumn('product_catalog', 'mrp');
                $needsMinQty = !\Illuminate\Support\Facades\Schema::hasColumn('product_catalog', 'min_order_qty');

                if ($needsMrp || $needsMinQty) {
                    \Illuminate\Support\Facades\Schema::table('product_catalog', function (\Illuminate\Database\Schema\Blueprint $table) use ($needsMrp, $needsMinQty) {
                        if ($needsMrp && !\Illuminate\Support\Facades\Schema::hasColumn('product_catalog', 'mrp')) {
                            $table->decimal('mrp', 10, 2)->nullable()->after('price');
                        }
                        if ($needsMinQty && !\Illuminate\Support\Facades\Schema::hasColumn('product_catalog', 'min_order_qty')) {
                            $table->integer('min_order_qty')->default(1)->after('units_per_box');
                        }
                    });
                }
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'is_wholesaler')) {
                    \Illuminate\Support\Facades\Schema::table('users', function (\Illuminate\Database\Schema\Blueprint $table) {
                        if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'is_wholesaler')) {
                            $table->boolean('is_wholesaler')->default(false)->after('is_admin');
                        }
                        if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'wholesale_requested')) {
                            $table->boolean('wholesale_requested')->default(false)->after('is_wholesaler');
                        }
                        if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'business_name')) {
                            $table->string('business_name')->nullable()->after('wholesale_requested');
                        }
                        if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'gstin')) {
                            $table->string('gstin')->nullable()->after('business_name');
                        }
                    });
                }
            }
        } catch (\Throwable $e) {
            // Silently continue if database is uninitialized or lacks alter permissions
        }

        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            $adminPhone = \App\Models\Setting::get('whatsapp_admin_number', config('services.whatsapp.admin_number', '917758943614'));
            $view->with('adminPhone', $adminPhone);
            $view->with('adminWa', $adminPhone);
        });
    }
}
