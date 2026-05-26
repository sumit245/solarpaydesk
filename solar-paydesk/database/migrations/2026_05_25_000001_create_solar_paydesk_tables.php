<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('budget', 15, 2)->default(0);
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('payment_heads', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code')->nullable()->index();
            $table->string('service_order')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('wo_number');
            $table->string('description')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'wo_number']);
        });

        Schema::create('vendor_purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('po_number')->nullable()->index();
            $table->string('so_number')->nullable()->index();
            $table->decimal('po_value', 15, 2)->default(0);
            $table->decimal('gst_pct', 5, 2)->default(0);
            $table->date('po_date')->nullable();
            $table->string('status')->default('Active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_requests', function (Blueprint $table) {
            $table->id();
            $table->date('request_date')->index();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_head_id')->constrained()->restrictOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payee_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('work_order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('payee_name');
            $table->string('service_order')->nullable()->index();
            $table->decimal('amount', 15, 2);
            $table->text('description')->nullable();
            $table->string('status')->default('Requested')->index();
            $table->boolean('po_exceeded')->default(false)->index();
            $table->foreignId('requested_by_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['project_id', 'status']);
            $table->index(['requested_by_id', 'status']);
        });

        Schema::create('payment_request_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_request_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->foreignId('changed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->string('invoice_no');
            $table->date('invoice_date')->index();
            $table->decimal('base_value', 15, 2);
            $table->decimal('gst_pct', 5, 2)->default(0);
            $table->decimal('total_amount', 15, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'invoice_no']);
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->date('receipt_date')->index();
            $table->string('source')->nullable();
            $table->decimal('amount', 15, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['project_id', 'receipt_date']);
        });

        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_head_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('landlord');
            $table->string('location')->nullable();
            $table->decimal('monthly_amount', 15, 2)->default(0);
            $table->date('renewal_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('role')->nullable()->index();
            $table->string('type')->default('info')->index();
            $table->text('message');
            $table->foreignId('payment_request_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('rentals');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('payment_request_status_histories');
        Schema::dropIfExists('payment_requests');
        Schema::dropIfExists('vendor_purchase_orders');
        Schema::dropIfExists('work_orders');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('payment_heads');
        Schema::dropIfExists('projects');
    }
};
