<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('category', 20)->default('operational');
            $table->string('item_code', 30)->nullable();
            $table->unsignedSmallInteger('engine_cc')->nullable();
            $table->string('color', 40)->nullable();
            $table->string('chassis_number', 50)->nullable();
            $table->string('engine_number', 50)->nullable();
            $table->string('bpkb_number', 50)->nullable();
            $table->string('equipment', 500)->nullable();
            $table->decimal('annual_budget', 15, 2)->nullable();
            $table->decimal('km_per_liter', 5, 2)->nullable();
        });
        Schema::table('vehicle_expenses', function (Blueprint $table) {
            $table->foreignId('vehicle_assignment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('vendor', 150)->nullable();
            $table->string('materials', 300)->nullable();
            $table->string('fuel_type', 30)->nullable();
            $table->decimal('liters', 8, 2)->nullable();
            $table->string('no_receipt_reason', 300)->nullable();
            $table->string('status', 20)->default('verified')->index();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('rejection_reason', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehicle_assignment_id');
            $table->dropConstrainedForeignId('verified_by_user_id');
            $table->dropIndex(['status']);
            $table->dropColumn(['vendor', 'materials', 'fuel_type', 'liters', 'no_receipt_reason', 'status', 'verified_at', 'rejection_reason']);
        });
        Schema::table('vehicles', fn (Blueprint $table) => $table->dropColumn(['category', 'item_code', 'engine_cc', 'color', 'chassis_number', 'engine_number', 'bpkb_number', 'equipment', 'annual_budget', 'km_per_liter']));
    }
};
