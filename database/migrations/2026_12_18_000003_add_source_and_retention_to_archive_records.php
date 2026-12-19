<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('archive_records', function (Blueprint $table) {
            $table->string('source_type')->nullable()->after('description');
            $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            $table->date('retention_until')->nullable()->after('record_date');
            $table->string('disposal_reference', 120)->nullable()->after('physical_location');
            $table->dateTime('disposed_at')->nullable()->after('disposal_reference');
            $table->foreignId('disposed_by_user_id')->nullable()->after('disposed_at')
                ->constrained('users')->nullOnDelete();
            $table->unique(['source_type', 'source_id']);
        });

        $records = DB::table('archive_records')
            ->join('archive_classifications', 'archive_classifications.id', '=', 'archive_records.archive_classification_id')
            ->whereNotNull('retention_active_months')
            ->get(['archive_records.id', 'record_date', 'archive_records.created_at', 'retention_active_months']);
        foreach ($records as $record) {
            DB::table('archive_records')->where('id', $record->id)->update([
                'retention_until' => Carbon::parse($record->record_date ?? $record->created_at)
                    ->addMonthsNoOverflow($record->retention_active_months)->toDateString(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('archive_records', function (Blueprint $table) {
            $table->dropUnique(['source_type', 'source_id']);
            $table->dropConstrainedForeignId('disposed_by_user_id');
            $table->dropColumn(['source_type', 'source_id', 'retention_until', 'disposal_reference', 'disposed_at']);
        });
    }
};
