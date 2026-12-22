<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permission_accesses', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('parent_permission_accesses_id')
                ->nullable()
                ->constrained('permission_accesses', 'id', 'perm_acc_parent_fk')
                ->nullOnDelete();
            $table->string('permission_access_route_name');
            $table->string('permission_access_name');
            $table->unsignedInteger('permission_access_child_number')->default(0);
            $table->string('permission_access_full_route_name')->nullable()->unique('perm_acc_full_route_uq');
            $table->string('permission_access_full_name')->nullable();
            $table->timestamps();

            $table->index('parent_permission_accesses_id', 'perm_acc_parent_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_accesses');
    }
};
