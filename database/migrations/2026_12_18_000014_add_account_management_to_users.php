<?php

use App\Support\RoleCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_number', 30)->nullable()->unique();
            $table->string('position', 150)->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('password_changed_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('deactivated_at')->nullable()->index();
        });

        foreach (DB::table('activity_logs')->where('action', 'auth.login')->whereNotNull('actor_user_id')->selectRaw('actor_user_id, max(created_at) as last_at')->groupBy('actor_user_id')->get() as $login) {
            DB::table('users')->where('id', $login->actor_user_id)->update(['last_login_at' => $login->last_at]);
        }
        DB::table('users')->update(['password_changed_at' => now()]);
        foreach (RoleCatalog::DESCRIPTIONS as $code => $description) {
            DB::table('roles')->where('code', $code)->whereNull('description')->update(['description' => $description]);
            DB::table('roles')->where('code', $code)->update(['is_system' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['employee_number', 'position', 'must_change_password', 'password_changed_at', 'last_login_at', 'deactivated_at']));
    }
};
