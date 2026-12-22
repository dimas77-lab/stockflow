<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_roles', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('roles_id')->constrained('roles', 'id', 'perm_role_role_fk')->cascadeOnDelete();
            $table->foreignUlid('permission_accesses_id')->constrained('permission_accesses', 'id', 'perm_role_access_fk')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['roles_id', 'permission_accesses_id'], 'perm_role_role_access_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_roles');
    }
};
