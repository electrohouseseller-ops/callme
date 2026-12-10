<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('website')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('store_api_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('prefix', 12);
            $table->string('key_hash', 64)->unique();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('internal_name');
            $table->string('display_name');
            $table->string('sku')->nullable()->unique();
            $table->string('color', 7)->default('#3b82f6');
            $table->decimal('unit_cost', 10, 2)->default(0);
            $table->decimal('weight', 8, 3)->nullable();
            $table->string('default_provider')->nullable();
            $table->unsignedInteger('priority')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('qty_paid')->default(1);
            $table->unsignedInteger('qty_free')->default(0);
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('product_upsells', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('upsell_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('name');
            $table->decimal('price', 10, 2);
            $table->timestamps();
        });

        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('order_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('label_en');
            $table->string('label_fr');
            $table->string('label_ar');
            $table->string('color', 7)->default('#64748b');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 30)->unique();
            $table->string('name')->nullable();
            $table->string('city')->nullable();
            $table->text('address')->nullable();
            $table->unsignedInteger('orders_count')->default(0);
            $table->unsignedInteger('refused_count')->default(0);
            $table->timestamps();
        });

        Schema::create('blacklist', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 30)->unique();
            $table->string('reason')->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('store_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_id')->nullable();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('phone', 30)->index();
            $table->string('phone_raw', 50)->nullable();
            $table->string('city')->nullable();
            $table->text('address')->nullable();
            $table->decimal('total_price', 10, 2)->default(0);
            $table->text('note')->nullable();
            $table->text('customer_note')->nullable();
            $table->string('status', 40)->default('new')->index();
            $table->string('cancel_reason')->nullable();
            $table->timestamp('callback_at')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->string('risk_flag', 30)->nullable();
            $table->boolean('is_fake')->default(false)->index();
            $table->foreignId('duplicate_of_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('source', 20)->default('other');
            $table->string('utm_source')->nullable();
            $table->string('utm_medium')->nullable();
            $table->string('utm_campaign')->nullable();
            $table->string('fbclid', 500)->nullable();
            $table->string('ttclid', 500)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('created_via', 20)->default('api');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('first_opened_at')->nullable();
            $table->unsignedInteger('handle_seconds')->default(0);
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['store_id', 'external_id']);
            $table->index(['status', 'is_fake', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('offer_id')->nullable()->constrained('product_offers')->nullOnDelete();
            $table->foreignId('upsell_id')->nullable()->constrained('product_upsells')->nullOnDelete();
            $table->string('name');
            $table->unsignedInteger('qty_paid')->default(1);
            $table->unsignedInteger('qty_free')->default(0);
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_upsell')->default(false);
            $table->timestamps();
        });

        Schema::create('order_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('comment')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('call_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 20)->default('call'); // call, whatsapp
            $table->string('result', 40)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('order_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60);
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['activity_log', 'order_notes', 'call_attempts', 'order_status_history', 'order_items', 'orders',
            'blacklist', 'customers', 'order_statuses', 'whatsapp_templates', 'product_upsells', 'product_offers',
            'products', 'store_api_keys', 'stores', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
