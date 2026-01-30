<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_impersonation_tokens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('token', 64)->unique();
            $table->uuid('tenant_id');
            $table->string('initiated_by')->nullable();
            $table->string('redirect_url')->default('/');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')
                ->references('id')
                ->on('tenants')
                ->onDelete('cascade');

            $table->index('expires_at');
            $table->index(['token', 'expires_at', 'used_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_impersonation_tokens');
    }
};
