<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('ministry', 30)->nullable()->after('division')->index();
        });

        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE events MODIFY COLUMN level VARCHAR(30) NOT NULL');
        } elseif ($driver === 'sqlite') {
            Schema::table('events', function (Blueprint $table) {
                $table->string('level_tmp', 30)->default('korwil')->after('description');
            });

            DB::statement('UPDATE events SET level_tmp = level');

            Schema::table('events', function (Blueprint $table) {
                $table->dropIndex('events_level_index');
                $table->dropIndex('events_level_komisariat_id_status_index');
                $table->dropColumn('level');
            });

            Schema::table('events', function (Blueprint $table) {
                $table->renameColumn('level_tmp', 'level');
            });

            Schema::table('events', function (Blueprint $table) {
                $table->index('level');
                $table->index(['level', 'komisariat_id', 'status']);
            });
        } else {
            Schema::table('events', function (Blueprint $table) {
                $table->string('level', 30)->change();
            });
        }

        Schema::table('events', function (Blueprint $table) {
            $table->string('ministry', 30)->nullable()->after('division')->index();
            $table->boolean('is_ministry_only')->default(false)->after('is_division_only');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('ministry');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['ministry', 'is_ministry_only']);
        });
    }
};
