<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supply_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_request_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->decimal('quantity', 18, 3);
            $table->decimal('balance_after', 18, 3);
            $table->string('note', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('asset_loans', function (Blueprint $table) {
            $table->dateTime('issued_at')->nullable()->after('status');
            $table->string('return_condition', 25)->nullable()->after('returned_at');
            $table->string('return_note', 500)->nullable()->after('return_condition');
        });

        // Saldo yang sudah ada menjadi baris pertama kartu stok.
        foreach (DB::table('supply_items')->get(['id', 'current_stock']) as $item) {
            DB::table('stock_transactions')->insert([
                'supply_item_id' => $item->id, 'type' => 'opening', 'quantity' => $item->current_stock,
                'balance_after' => $item->current_stock, 'note' => 'Saldo saat kartu stok mulai dipakai',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('asset_loans', function (Blueprint $table) {
            $table->dropColumn(['issued_at', 'return_condition', 'return_note']);
        });
        Schema::dropIfExists('stock_transactions');
    }
};
