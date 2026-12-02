<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->after('id');
            $table->string('type')->default('info')->after('message');
            $table->string('subject')->nullable()->after('type');
            $table->string('ip', 45)->nullable()->after('subject');

            $table->index('user_id');
            $table->index('type');
            $table->index('created_at');
        });

        // SQLite cannot add foreign keys to an existing table, so only MySQL/Postgres get it.
        if (DB::connection()->getDriverName() !== 'sqlite') {
            Schema::table('activity_logs', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            if (DB::connection()->getDriverName() !== 'sqlite') {
                $table->dropForeign(['user_id']);
            }

            $table->dropIndex(['user_id']);
            $table->dropIndex(['type']);
            $table->dropIndex(['created_at']);
            $table->dropColumn(['user_id', 'type', 'subject', 'ip']);
        });
    }
};
