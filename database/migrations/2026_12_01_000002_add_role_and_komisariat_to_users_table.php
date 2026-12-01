<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('komisariat_id')
                ->nullable()
                ->after('id')
                ->constrained('komisariats')
                ->nullOnDelete();
            $table->string('role', 30)
                ->default(UserRole::Member->value)
                ->after('email')
                ->index();
            $table->string('member_code', 30)->nullable()->unique()->after('role');
            $table->string('phone', 20)->nullable()->after('member_code');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('komisariat_id');
            $table->dropColumn(['role', 'member_code', 'phone']);
        });
    }
};
