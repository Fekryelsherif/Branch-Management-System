<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ENUM modification is MySQL-specific; SQLite stores status as a
        // plain string and needs no change.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE challenge_participants MODIFY COLUMN status ENUM('pending','accepted','rejected','in_progress','completed') DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE challenge_participants MODIFY COLUMN status ENUM('pending','accepted','rejected','completed') DEFAULT 'pending'");
        }
    }
};
