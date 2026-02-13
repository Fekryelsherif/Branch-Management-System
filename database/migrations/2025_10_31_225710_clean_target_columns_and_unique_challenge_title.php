<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 🗑️ مسح الأعمدة الزائدة
        Schema::table('target_participant_services', function (Blueprint $table) {
            if (Schema::hasColumn('target_participant_services', 'target_services')) {
                    $table->dropColumn('target_services');
                }
            if (Schema::hasColumn('target_participant_services', 'achieved_services')) {
                    $table->dropColumn('achieved_services');
                }
        });

        Schema::table('target_services', function (Blueprint $table) {
            if (Schema::hasColumn('target_services', 'sold')) {
                   $table->dropColumn('sold');
            }

        });

        // ✅ جعل title في جدول challenges فريد
        Schema::table('challenges', function (Blueprint $table) {
            $table->string('title')->unique()->change();
        });
    }

    public function down(): void
    {
        Schema::table('target_participant_services', function (Blueprint $table) {
            
            $table->integer('target_services')->default(0);
            $table->integer('achieved_services')->default(0);
        });

        Schema::table('target_services', function (Blueprint $table) {
            $table->integer('sold')->default(0);
        });

        Schema::table('challenges', function (Blueprint $table) {
            $table->dropUnique(['title']);
        });
    }
};