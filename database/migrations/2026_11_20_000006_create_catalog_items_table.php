<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_items', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 50)->unique();
            $table->string('name_en')->nullable();
            $table->string('name_gu')->nullable();
            $table->string('metal_type', 20)->index();
            $table->string('category', 100)->nullable()->index();
            $table->string('default_purity', 50);
            $table->string('pricing_type', 20)->default('weight');
            $table->decimal('default_rate_per_gram', 14, 2)->nullable();
            $table->decimal('default_price', 14, 2)->nullable();
            $table->text('description')->nullable();
            $table->string('image_disk', 50)->nullable();
            $table->string('image_path', 1024)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();
            $table->index(['metal_type', 'is_active', 'sort_order']);
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->foreignId('catalog_item_id')->nullable()->after('invoice_id')
                ->constrained('catalog_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('catalog_item_id');
        });
        Schema::dropIfExists('catalog_items');
    }
};
