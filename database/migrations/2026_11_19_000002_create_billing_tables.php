<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name_en')->nullable();
            $table->string('name_gu')->nullable();
            $table->string('mobile', 25);
            $table->string('normalized_mobile', 15)->index();
            $table->string('email')->nullable()->index();
            $table->text('address_en')->nullable();
            $table->text('address_gu')->nullable();
            $table->timestamps();
            $table->index(['name_en', 'name_gu']);
        });

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 30);
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['document_type', 'year']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('invoice_number', 50)->unique();
            $table->date('invoice_date')->index();
            $table->decimal('subtotal', 14, 2);
            $table->decimal('charges_total', 14, 2)->default(0);
            $table->decimal('discount_total', 14, 2)->default(0);
            $table->decimal('tax_total', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2);
            $table->string('status', 20)->default('draft')->index();
            $table->text('notes')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['customer_id', 'status', 'invoice_date']);
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->string('item_name');
            $table->string('metal_type', 20);
            $table->string('purity', 50);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('weight_grams', 12, 3)->default(0);
            $table->decimal('rate_per_gram', 14, 2)->nullable();
            $table->string('pricing_type', 20);
            $table->decimal('tag_price', 14, 2)->nullable();
            $table->decimal('line_total', 14, 2);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['invoice_id', 'position']);
            $table->index(['metal_type', 'purity']);
        });

        Schema::create('invoice_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('charge_name');
            $table->string('charge_type', 30)->default('other');
            $table->decimal('amount', 14, 2);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['invoice_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_charges');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('customers');
    }
};
