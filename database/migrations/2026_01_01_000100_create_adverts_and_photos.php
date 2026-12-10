<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adverts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('body');
            $table->decimal('price', 10, 2)->index();
            $table->unsignedInteger('views')->default(0)->index();
            $table->string('status', 16);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'category_id', 'created_at', 'id']);
            $table->index(['category_id', 'created_at', 'id']);
            $table->index(['user_id', 'status']);
            $table->index(['created_at', 'id']);
        });

        Schema::create('advert_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advert_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->index(['advert_id', 'sort_order', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advert_photos');
        Schema::dropIfExists('adverts');
    }
};
