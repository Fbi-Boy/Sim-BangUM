<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('photo_path')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('address', 500)->nullable();
            $table->string('bio', 500)->nullable();
            // Akun lama tidak dipaksa. Hanya akun yang dibuat Super Admin setelah ini yang ditandai.
            $table->boolean('must_complete_profile')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['photo_path', 'phone', 'gender', 'birth_place', 'birth_date', 'address', 'bio', 'must_complete_profile']));
    }
};
