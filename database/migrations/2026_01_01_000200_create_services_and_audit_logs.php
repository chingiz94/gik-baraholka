<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advert_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advert_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->decimal('price', 10, 2);
            $table->foreignId('activated_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('disabled_at')->nullable();
            $table->foreignId('disabled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['advert_id', 'type', 'disabled_at', 'ends_at']);
            $table->index(['disabled_at', 'ends_at', 'starts_at']);
            $table->index(['created_at', 'type']);
        });

        Schema::create('advert_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advert_id')->constrained()->cascadeOnDelete();
            $table->foreignId('moderator_id')->constrained('users')->restrictOnDelete();
            $table->string('from_status', 16);
            $table->string('to_status', 16);
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['advert_id', 'created_at', 'id']);
        });

        Schema::create('export_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('moderator_id')->constrained('users')->restrictOnDelete();
            $table->json('filters');
            $table->unsignedInteger('row_count');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['created_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_logs');
        Schema::dropIfExists('advert_status_history');
        Schema::dropIfExists('advert_services');
    }
};
