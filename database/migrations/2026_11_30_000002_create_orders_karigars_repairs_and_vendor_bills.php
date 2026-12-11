<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karigars', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('mobile', 25)->nullable();
            $table->string('speciality')->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('customer_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('item_name');
            $table->string('metal_type', 20)->index();
            $table->string('purity', 50)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('expected_weight_grams', 12, 3)->nullable();
            $table->decimal('budget_amount', 14, 2)->nullable();
            $table->decimal('advance_amount', 14, 2)->default(0);
            $table->date('order_date')->index();
            $table->date('promised_date')->nullable()->index();
            $table->string('status', 30)->default('new')->index();
            $table->text('description')->nullable();
            $table->text('instructions')->nullable();
            $table->string('photo_disk', 20)->nullable();
            $table->string('photo_path')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('repair_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('repair_number', 50)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('item_name');
            $table->string('metal_type', 20)->nullable()->index();
            $table->decimal('received_weight_grams', 12, 3)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->date('received_date')->index();
            $table->date('promised_date')->nullable()->index();
            $table->decimal('estimated_amount', 14, 2)->nullable();
            $table->decimal('advance_amount', 14, 2)->default(0);
            $table->string('status', 30)->default('received')->index();
            $table->text('problem_description');
            $table->text('instructions')->nullable();
            $table->string('before_photo_disk', 20)->nullable();
            $table->string('before_photo_path')->nullable();
            $table->string('after_photo_disk', 20)->nullable();
            $table->string('after_photo_path')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('karigar_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('job_number', 50)->unique();
            $table->foreignId('karigar_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('repair_job_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name');
            $table->text('work_description');
            $table->date('issued_date')->index();
            $table->date('expected_return_date')->nullable()->index();
            $table->string('issue_mode', 20)->default('none');
            $table->string('metal_type', 20)->nullable();
            $table->string('purity', 50)->nullable();
            $table->decimal('metal_weight_grams', 12, 3)->default(0);
            $table->decimal('metal_returned_grams', 12, 3)->default(0);
            $table->decimal('cash_issued', 14, 2)->default(0);
            $table->decimal('cash_settled', 14, 2)->default(0);
            $table->decimal('karigar_charge', 14, 2)->default(0);
            $table->string('status', 30)->default('issued')->index();
            $table->string('photo_disk', 20)->nullable();
            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('vendor_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained()->nullOnDelete();
            $table->string('bill_number');
            $table->date('bill_date')->index();
            $table->decimal('bill_amount', 14, 2);
            $table->string('review_status', 20)->default('pending')->index();
            $table->text('notes')->nullable();
            $table->text('issue_notes')->nullable();
            $table->string('file_disk', 20)->default('local');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['vendor_id', 'bill_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_bills');
        Schema::dropIfExists('karigar_jobs');
        Schema::dropIfExists('repair_jobs');
        Schema::dropIfExists('customer_orders');
        Schema::dropIfExists('karigars');
    }
};
