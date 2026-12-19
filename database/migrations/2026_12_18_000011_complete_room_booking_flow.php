<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->string('location', 150)->nullable();
            $table->string('facilities', 300)->nullable();
        });
        Schema::table('room_bookings', function (Blueprint $table) {
            $table->string('needs', 300)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('prepared_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('prepared_at')->nullable();
            $table->foreignId('completed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->string('return_condition', 20)->nullable();
            $table->string('completion_notes', 300)->nullable();
            $table->string('move_note', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('room_bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropConstrainedForeignId('prepared_by_user_id');
            $table->dropConstrainedForeignId('completed_by_user_id');
            $table->dropColumn(['needs', 'approved_at', 'prepared_at', 'completed_at', 'return_condition', 'completion_notes', 'move_note']);
        });
        Schema::table('rooms', fn (Blueprint $table) => $table->dropColumn(['location', 'facilities']));
    }
};
