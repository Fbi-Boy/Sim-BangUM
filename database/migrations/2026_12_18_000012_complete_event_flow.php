<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('basis', 200)->nullable();
            $table->string('leader', 150)->nullable();
            $table->string('dress_code', 150)->nullable();
            $table->unsignedSmallInteger('attendee_count')->nullable();
            $table->string('needs', 300)->nullable();
            $table->foreignId('room_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('room_booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->unsignedSmallInteger('actual_attendees')->nullable();
            $table->text('report_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
        });
        Schema::table('event_tasks', function (Blueprint $table) {
            $table->string('result_notes', 300)->nullable();
            $table->foreignId('completed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::create('event_guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('position', 150);
            $table->unsignedTinyInteger('seating_rank');
            $table->string('attendance', 20)->default('invited');
            $table->timestamps();
            $table->index(['event_id', 'seating_rank']);
        });

        // Kegiatan lama dibuat sebelum ada persetujuan dan sudah berjalan, jadi tidak diminta disetujui ulang.
        DB::table('events')->where('status', 'planned')->update(['status' => 'approved']);
    }

    public function down(): void
    {
        DB::table('events')->where('status', 'approved')->update(['status' => 'planned']);
        Schema::dropIfExists('event_guests');
        Schema::table('event_tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('completed_by_user_id');
            $table->dropColumn('result_notes');
        });
        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('room_id');
            $table->dropConstrainedForeignId('room_booking_id');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['basis', 'leader', 'dress_code', 'attendee_count', 'needs', 'approved_at', 'rejection_reason', 'actual_attendees', 'report_notes', 'completed_at']);
        });
    }
};
