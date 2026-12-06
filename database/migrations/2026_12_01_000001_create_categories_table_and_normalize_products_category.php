<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('slug')->unique();
                $table->string('description')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'category_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreignId('category_id')
                    ->nullable()
                    ->after('brand')
                    ->constrained('categories')
                    ->restrictOnDelete();
            });
        }

        // Backfill categories from existing products.category values
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'category')) {
            $distinctCategories = DB::table('products')
                ->select('category')
                ->distinct()
                ->pluck('category');

            $now = now();
            $categoryMap = [];

            foreach ($distinctCategories as $rawName) {
                $name = trim((string) $rawName);
                if ($name === '') {
                    $name = 'Uncategorized';
                }

                if (! isset($categoryMap[$name])) {
                    $baseSlug = Str::slug($name);
                    if ($baseSlug === '') {
                        $baseSlug = 'category-' . substr(md5($name), 0, 8);
                    }

                    $slug = $baseSlug;
                    $suffix = 1;
                    while (DB::table('categories')->where('slug', $slug)->exists()) {
                        $slug = $baseSlug . '-' . $suffix++;
                    }

                    $existing = DB::table('categories')->where('name', $name)->first();
                    if ($existing) {
                        $categoryMap[$name] = $existing->id;
                    } else {
                        $categoryMap[$name] = DB::table('categories')->insertGetId([
                            'name'        => $name,
                            'slug'        => $slug,
                            'description' => null,
                            'created_at'  => $now,
                            'updated_at'  => $now,
                        ]);
                    }
                }
            }

            $products = DB::table('products')->select('id', 'category')->get();
            foreach ($products as $product) {
                $name = trim((string) $product->category);
                if ($name === '') {
                    $name = 'Uncategorized';
                }

                if (! isset($categoryMap[$name])) {
                    $baseSlug = Str::slug($name) ?: 'uncategorized';
                    $slug = $baseSlug;
                    $suffix = 1;
                    while (DB::table('categories')->where('slug', $slug)->exists()) {
                        $slug = $baseSlug . '-' . $suffix++;
                    }
                    $categoryMap[$name] = DB::table('categories')->insertGetId([
                        'name'        => $name,
                        'slug'        => $slug,
                        'description' => null,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                }

                DB::table('products')
                    ->where('id', $product->id)
                    ->update(['category_id' => $categoryMap[$name]]);
            }

            // Enforce NOT NULL on category_id now that all rows are backfilled
            Schema::table('products', function (Blueprint $table) {
                $table->dropForeign(['category_id']);
            });
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedBigInteger('category_id')->nullable(false)->change();
                $table->foreign('category_id')
                    ->references('id')
                    ->on('categories')
                    ->restrictOnDelete();
            });

            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'category')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('category')->nullable()->after('brand');
            });

            $products = DB::table('products')
                ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
                ->select('products.id', 'categories.name as category_name')
                ->get();

            foreach ($products as $product) {
                DB::table('products')
                    ->where('id', $product->id)
                    ->update(['category' => $product->category_name ?? 'Uncategorized']);
            }
        }

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'category_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropForeign(['category_id']);
                $table->dropColumn('category_id');
            });
        }

        Schema::dropIfExists('categories');
    }
};
