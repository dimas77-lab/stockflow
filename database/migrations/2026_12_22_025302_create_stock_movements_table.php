<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_id')->constrained('products', 'id', 'stock_mv_product_fk')->cascadeOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained('users', 'id', 'stock_mv_user_fk')->nullOnDelete();
            $table->string('type', 20);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('stock_before');
            $table->unsignedInteger('stock_after');
            $table->unsignedInteger('reserved_before');
            $table->unsignedInteger('reserved_after');
            $table->string('reference')->nullable()->index('stock_mv_reference_idx');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable()->index('stock_mv_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
