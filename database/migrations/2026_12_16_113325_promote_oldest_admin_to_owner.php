<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Admins existed before the main-admin role. If there is no main admin yet, the oldest
     * admin becomes it, so nobody is locked out of /admin/team. Does nothing on a fresh database.
     */
    public function up(): void
    {
        if (DB::table('users')->where('role', 'owner')->exists()) {
            return;
        }

        $oldestAdmin = DB::table('users')->where('role', 'admin')->orderBy('created_at')->orderBy('id')->value('id');

        if ($oldestAdmin !== null) {
            DB::table('users')->where('id', $oldestAdmin)->update(['role' => 'owner']);
        }
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'owner')->update(['role' => 'admin']);
    }
};
