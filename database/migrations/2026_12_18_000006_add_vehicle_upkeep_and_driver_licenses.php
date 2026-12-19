<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->decimal('odometer', 12, 1)->default(0);
            $table->date('tax_due_on')->nullable();
            $table->date('stnk_expires_on')->nullable();
            $table->date('next_service_on')->nullable();
            $table->decimal('next_service_km', 12, 1)->nullable();
            $table->text('notes')->nullable();
        });
        Schema::table('vehicle_assignments', function (Blueprint $table) {
            $table->string('return_condition', 20)->nullable();
            $table->text('decline_reason')->nullable();
        });
        Schema::create('vehicle_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by_user_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 20);
            $table->date('spent_on');
            $table->decimal('odometer', 12, 1)->nullable();
            $table->decimal('cost', 15, 2);
            $table->string('receipt_number', 100)->nullable();
            $table->string('description', 300);
            $table->timestamps();
            $table->index(['vehicle_id', 'spent_on']);
        });
        Schema::create('driver_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('license_type', 10);
            $table->string('license_number', 50);
            $table->date('expires_on');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_licenses');
        Schema::dropIfExists('vehicle_expenses');
        Schema::table('vehicle_assignments', fn (Blueprint $table) => $table->dropColumn(['return_condition', 'decline_reason']));
        Schema::table('vehicles', fn (Blueprint $table) => $table->dropColumn(['odometer', 'tax_due_on', 'stnk_expires_on', 'next_service_on', 'next_service_km', 'notes']));
    }
};
