<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->char('phone', 11)->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role', 16)->index();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('slug', 160)->unique();
            // MySQL's unique indexes allow multiple NULLs. Use 0 for the root scope.
            $table->unsignedBigInteger('parent_scope')->storedAs('COALESCE(parent_id, 0)');
            $table->unique(['parent_scope', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
        Schema::dropIfExists('users');
    }
};
