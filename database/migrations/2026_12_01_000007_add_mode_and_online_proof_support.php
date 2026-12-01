<?php

use App\Enums\EventMode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('mode', 20)->default(EventMode::Offline->value)->after('level')->index();
            $table->string('meeting_url')->nullable()->after('location');
            $table->boolean('require_proof')->default(false)->after('is_division_only');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->string('proof_path')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['mode', 'meeting_url', 'require_proof']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn('proof_path');
        });
    }
};
