<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corrections', function (Blueprint $table) {
            $table->id();
            $table->string('article_slug', 120)->index();
            $table->date('corrected_on')->index();
            $table->text('body');
            $table->foreignId('comment_id')->nullable()->constrained('comments')->nullOnDelete();
            $table->string('credit_name', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('corrections');
    }
};
