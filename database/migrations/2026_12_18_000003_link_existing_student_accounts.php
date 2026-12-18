<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $links = DB::table('users')
            ->join('students', DB::raw('LOWER(users.email)'), '=', DB::raw('LOWER(students.email)'))
            ->whereNull('users.student_id')
            ->where('users.role', '!=', 'admin')
            ->select('users.id as user_id', 'students.id as student_id')
            ->get();

        foreach ($links as $link) {
            DB::table('users')->where('id', $link->user_id)->update([
                'student_id' => $link->student_id,
                'role' => 'student',
            ]);
        }
    }

    public function down(): void
    {
        // Keep account links intact when rolling back this data migration.
    }
};
