<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_fails', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('users_id')->nullable()->constrained('users', 'id', 'perm_fail_user_fk')->nullOnDelete();
            $table->foreignUlid('permission_accesses_id')->nullable()->constrained('permission_accesses', 'id', 'perm_fail_access_fk')->nullOnDelete();
            $table->string('permission_fail_status', 10); // 403/404
            $table->string('permission_fail_current_route')->nullable();
            $table->text('permission_fail_full_url')->nullable();
            $table->unsignedInteger('hits')->default(1);
            $table->timestamps();

            $table->index(['permission_fail_status', 'permission_fail_current_route'], 'perm_fail_status_route_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_fails');
    }
};
