<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('mobile', 25)->nullable();
            $table->string('email')->nullable();
            $table->string('gst_number', 30)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->string('purchase_number', 50)->unique();
            $table->string('vendor_invoice_number')->nullable();
            $table->date('purchase_date')->index();
            $table->decimal('subtotal', 14, 2);
            $table->decimal('charges_total', 14, 2)->default(0);
            $table->decimal('tax_total', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2);
            $table->string('status', 20)->default('posted')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->restrictOnDelete();
            $table->foreignId('catalog_item_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->string('item_name');
            $table->string('metal_type', 20)->index();
            $table->string('purity', 50)->index();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('gross_weight_grams', 12, 3)->default(0);
            $table->decimal('net_weight_grams', 12, 3)->default(0);
            $table->decimal('rate_per_gram', 14, 2)->nullable();
            $table->decimal('unit_price', 14, 2)->nullable();
            $table->decimal('making_charge', 14, 2)->default(0);
            $table->decimal('other_charge', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('inventory_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_item_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity_received');
            $table->unsignedInteger('quantity_available');
            $table->decimal('weight_received', 12, 3)->default(0);
            $table->decimal('weight_available', 12, 3)->default(0);
            $table->decimal('cost_total', 14, 2);
            $table->timestamps();
        });

        Schema::create('vendor_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_id')->constrained()->restrictOnDelete();
            $table->string('payment_number', 50)->unique();
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 30);
            $table->string('transaction_reference')->nullable();
            $table->dateTime('paid_at')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('metal_rates', function (Blueprint $table) {
            $table->id();
            $table->date('effective_date')->index();
            $table->string('metal_type', 20);
            $table->string('purity', 50);
            $table->decimal('sale_rate_per_gram', 14, 2);
            $table->decimal('purchase_rate_per_gram', 14, 2)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['effective_date', 'metal_type', 'purity']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('old_gold_credit', 14, 2)->default(0)->after('discount_total');
        });

        Schema::create('old_gold_exchanges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->unique()->constrained()->restrictOnDelete();
            $table->string('metal_type', 20);
            $table->string('purity', 50);
            $table->decimal('gross_weight_grams', 12, 3);
            $table->decimal('deduction_percent', 5, 2)->default(0);
            $table->decimal('net_weight_grams', 12, 3);
            $table->decimal('rate_per_gram', 14, 2);
            $table->decimal('exchange_value', 14, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_item_cost_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_lot_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('weight_grams', 12, 3)->default(0);
            $table->decimal('cost_amount', 14, 2);
            $table->timestamps();
            $table->unique(['invoice_item_id', 'inventory_lot_id'], 'invoice_lot_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_item_cost_allocations');
        Schema::dropIfExists('old_gold_exchanges');
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn('old_gold_credit'));
        Schema::dropIfExists('metal_rates');
        Schema::dropIfExists('vendor_payments');
        Schema::dropIfExists('inventory_lots');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('vendors');
    }
};
