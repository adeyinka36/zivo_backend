<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('slug')->unique();
                $table->string('name');
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('business_category')) {
            Schema::create('business_category', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('creator_id')->constrained('creators')->cascadeOnDelete();
                $table->foreignUuid('category_id')->constrained('categories')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['creator_id', 'category_id']);
            });
        }

        if (! Schema::hasTable('user_not_interested')) {
            Schema::create('user_not_interested', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignUuid('media_id')->constrained('media')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['user_id', 'media_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_not_interested');
        Schema::dropIfExists('business_category');
        Schema::dropIfExists('categories');
    }
};
