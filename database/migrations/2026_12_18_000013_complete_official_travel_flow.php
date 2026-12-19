<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('official_travel_requests', function (Blueprint $table) {
            $table->string('basis', 200)->nullable();
            $table->string('purpose_type', 20)->default('duty');
            $table->string('scope', 20)->default('outside');
            $table->string('province', 60)->nullable();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('assignment_number', 60)->nullable()->unique();
            $table->dateTime('actual_return_at')->nullable();
            $table->text('report_notes')->nullable();
            $table->timestamp('reported_at')->nullable();
        });
        Schema::table('official_travel_participants', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('position', 150)->nullable();
            $table->string('employee_number', 30)->nullable();
            $table->string('tier', 20)->nullable();
            $table->string('lodging_mode', 20)->nullable();
            foreach (['daily', 'transport', 'lodging', 'representation'] as $component) {
                $table->decimal("{$component}_amount", 15, 2)->default(0);
                $table->decimal("{$component}_used", 15, 2)->nullable();
            }
        });
        Schema::table('cash_requests', function (Blueprint $table) {
            $table->foreignId('official_travel_request_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cash_requests', fn (Blueprint $table) => $table->dropConstrainedForeignId('official_travel_request_id'));
        Schema::table('official_travel_participants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['position', 'employee_number', 'tier', 'lodging_mode', 'daily_amount', 'daily_used', 'transport_amount', 'transport_used', 'lodging_amount', 'lodging_used', 'representation_amount', 'representation_used']);
        });
        Schema::table('official_travel_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by_user_id');
            $table->dropColumn(['basis', 'purpose_type', 'scope', 'province', 'verified_at', 'assignment_number', 'actual_return_at', 'report_notes', 'reported_at']);
        });
    }
};
