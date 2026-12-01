<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('division', 30)->nullable()->after('komisariat_id')->index();
        });

        Schema::table('events', function (Blueprint $table) {
            $table->string('division', 30)->nullable()->after('komisariat_id')->index();
            $table->boolean('is_division_only')->default(false)->after('is_all_komisariats');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('division');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['division', 'is_division_only']);
        });
    }
};
