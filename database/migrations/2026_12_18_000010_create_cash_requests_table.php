<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 30)->unique();
            $table->foreignId('requester_user_id')->constrained('users')->restrictOnDelete();
            $table->string('kind', 20);
            $table->string('purpose', 300);
            $table->string('basis', 200);
            $table->decimal('amount', 15, 2);
            $table->date('needed_on')->nullable();
            $table->string('status', 20)->default('submitted')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->date('paid_on')->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->foreignId('paid_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->decimal('used_amount', 15, 2)->nullable();
            $table->string('report_notes', 300)->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->date('settled_on')->nullable();
            $table->string('settlement_reference', 100)->nullable();
            $table->foreignId('settled_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        DB::table('roles')->insertOrIgnore(['code' => 'bendahara', 'name' => 'Bendahara Pengeluaran', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_requests');
    }
};
