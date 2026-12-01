<?php

use App\Enums\EventStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('level', ['korwil', 'komisariat', 'divisi'])->index();
            $table->foreignId('komisariat_id')
                ->nullable()
                ->constrained('komisariats')
                ->cascadeOnDelete();
            $table->boolean('is_all_komisariats')->default(true);
            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('location')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('token_code', 12)->nullable()->unique();
            $table->enum('status', ['draft', 'open', 'closed'])
                ->default(EventStatus::Open->value)
                ->index();
            $table->timestamps();

            $table->index(['level', 'komisariat_id', 'status']);
        });

        Schema::create('event_komisariat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('komisariat_id')->constrained('komisariats')->cascadeOnDelete();
            $table->unique(['event_id', 'komisariat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_komisariat');
        Schema::dropIfExists('events');
    }
};
