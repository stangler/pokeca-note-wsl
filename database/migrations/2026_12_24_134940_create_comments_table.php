<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->string('article_slug', 120)->index();
            $table->string('nickname', 30)->nullable();
            $table->text('body');
            $table->boolean('credit_ok')->default(false);
            $table->string('status', 20)->default('pending')->index();
            $table->boolean('has_url')->default(false);
            $table->text('reply')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
