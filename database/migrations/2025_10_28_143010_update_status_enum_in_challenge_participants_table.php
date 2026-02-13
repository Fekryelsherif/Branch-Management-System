<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('challenge_participants', function (Blueprint $table) {
            // 👇 لو العمود من نوع ENUM استخدم الـ raw DB statement
            DB::statement("ALTER TABLE challenge_participants MODIFY COLUMN status ENUM('pending','accepted','rejected','in_progress','completed') DEFAULT 'pending'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('challenge_participants', function (Blueprint $table) {
           Schema::table('challenge_participants', function (Blueprint $table) {
            DB::statement("ALTER TABLE challenge_participants MODIFY COLUMN status ENUM('pending','accepted','rejected','completed') DEFAULT 'pending'");
        });
        });
    }
};