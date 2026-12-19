<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bmd_assets', function (Blueprint $table) {
            $table->string('group_code', 5)->nullable()->after('asset_id')->index();
            $table->string('item_code', 20)->nullable()->after('group_code')->index();
            $table->json('details')->nullable()->after('name');
            $table->string('acquisition_method', 30)->nullable()->after('category');
            $table->date('acquired_on')->nullable()->after('acquisition_method');
            $table->string('acquisition_document', 150)->nullable()->after('acquired_on');
            $table->boolean('is_capitalized')->nullable()->after('acquisition_value');
            $table->foreignId('organizational_unit_id')->nullable()->after('is_capitalized')->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->after('organizational_unit_id')->constrained()->nullOnDelete();
            $table->string('holder_name', 150)->nullable()->after('room_id');
            $table->date('last_inventoried_on')->nullable()->after('bmd_status');
        });

        Schema::create('bmd_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bmd_asset_id')->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->string('group_code', 5)->nullable();
            $table->date('transaction_date');
            $table->string('document_number', 150)->nullable();
            $table->string('description', 500)->nullable();
            $table->decimal('cost', 18, 2)->nullable();
            $table->decimal('value_change', 18, 2)->default(0);
            $table->tinyInteger('quantity_change')->default(0);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['transaction_date', 'group_code']);
        });

        foreach (DB::table('bmd_assets')->get() as $asset) {
            DB::table('bmd_transactions')->insert([
                'bmd_asset_id' => $asset->id, 'type' => 'acquisition',
                'transaction_date' => $asset->year_acquired ? $asset->year_acquired.'-12-31' : substr($asset->created_at, 0, 10),
                'description' => 'Data lama sebelum penyesuaian standar BMD',
                'value_change' => $asset->acquisition_value ?? 0, 'quantity_change' => 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bmd_transactions');
        Schema::table('bmd_assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organizational_unit_id');
            $table->dropConstrainedForeignId('room_id');
            $table->dropIndex(['group_code']);
            $table->dropIndex(['item_code']);
            $table->dropColumn(['group_code', 'item_code', 'details', 'acquisition_method', 'acquired_on', 'acquisition_document',
                'is_capitalized', 'holder_name', 'last_inventoried_on']);
        });
    }
};
