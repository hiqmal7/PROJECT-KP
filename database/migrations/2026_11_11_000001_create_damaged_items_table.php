<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('damaged_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_movement_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('type', 10);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('stock_before');
            $table->unsignedInteger('stock_after');
            $table->string('notes', 255);
            $table->timestamps();

            $table->index('type');
            $table->index('created_at');
        });

        DB::table('stock_movements')
            ->whereIn('type', ['rusak', 'hilang'])
            ->orderBy('id')
            ->chunkById(200, function ($movements) {
                $rows = $movements->map(fn ($movement) => [
                    'product_id' => $movement->product_id,
                    'user_id' => $movement->user_id,
                    'stock_movement_id' => $movement->id,
                    'type' => $movement->type,
                    'quantity' => $movement->quantity,
                    'stock_before' => $movement->stock_before,
                    'stock_after' => $movement->stock_after,
                    'notes' => $movement->note ?: 'Data lama',
                    'created_at' => $movement->created_at,
                    'updated_at' => $movement->updated_at ?? $movement->created_at,
                ])->all();

                DB::table('damaged_items')->insert($rows);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('damaged_items');
    }
};
