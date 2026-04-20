<?php

declare(strict_types=1);

namespace Modules\Tenant\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->uuid('id')->primary();  // ✅ id من نوع UUID
            $table->json('data')->nullable();
            $table->json('tenant_columns')->nullable();
            $table->json('domains')->nullable();
            $table->string('tenancy_db_name')->nullable();

            $table->string('name')->nullable();
            $table->string('domain')->nullable()->unique();
            $table->string('custom_domain')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('logo')->nullable();
            $table->enum('plan', ['basic', 'pro', 'enterprise'])->nullable()->default('basic');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('subscription_ends_at')->nullable();
            $table->json('settings')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['domain', 'is_active']);
            $table->index('plan');
        });

        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->string('domain')->unique();
            $table->foreignUuid('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->boolean('is_primary')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->string('verification_token')->nullable();
            $table->timestamps();

            $table->index('domain');
            $table->index('tenant_id');
        });

        // ✅ جدول الـ Tenant Users
        Schema::create('tenant_users', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('tenant_id')->constrained('tenants')->onDelete('cascade');  // ✅ foreignUuid
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->enum('role', ['owner', 'admin', 'cashier', 'viewer'])->default('cashier');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id']);
            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_users');
        Schema::dropIfExists('domains');
        Schema::dropIfExists('tenants');
    }
};
