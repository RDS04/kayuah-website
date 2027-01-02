<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_feedbacks')) {
            Schema::create('app_feedbacks', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('city', 120)->nullable();
                $table->unsignedTinyInteger('rating');
                $table->text('message');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_feedbacks');
    }
};
