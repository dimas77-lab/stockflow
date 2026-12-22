<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_users', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('users_id')->constrained('users', 'id', 'perm_user_user_fk')->cascadeOnDelete();
            $table->foreignUlid('permission_accesses_id')->constrained('permission_accesses', 'id', 'perm_user_access_fk')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['users_id', 'permission_accesses_id'], 'perm_user_user_access_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_users');
    }
};
