<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outgoing_letters', function (Blueprint $table) {
            $table->string('recipient_name', 180)->nullable()->after('subject');
            $table->foreignId('incoming_letter_id')->nullable()->after('recipient_name')
                ->constrained('incoming_letters')->nullOnDelete();
            $table->dateTime('submitted_at')->nullable()->after('created_by_user_id');
            $table->foreignId('reviewed_by_user_id')->nullable()->after('submitted_at')
                ->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable()->after('reviewed_by_user_id');
            $table->text('review_note')->nullable()->after('reviewed_at');
        });

        // Surat lama yang sudah didisposisikan tetapi statusnya masih "registered".
        $topDispositions = DB::table('letter_dispositions')->whereNull('parent_disposition_id')
            ->where('status', '!=', 'cancelled')->get(['incoming_letter_id', 'status'])->groupBy('incoming_letter_id');
        foreach ($topDispositions as $letterId => $dispositions) {
            $done = $dispositions->every(fn ($d) => in_array($d->status, ['approved', 'completed'], true));
            DB::table('incoming_letters')->where('id', $letterId)->where('status', 'registered')
                ->update(['status' => $done ? 'completed' : 'in_process']);
        }
    }

    public function down(): void
    {
        Schema::table('outgoing_letters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('incoming_letter_id');
            $table->dropConstrainedForeignId('reviewed_by_user_id');
            $table->dropColumn(['recipient_name', 'submitted_at', 'reviewed_at', 'review_note']);
        });
    }
};
