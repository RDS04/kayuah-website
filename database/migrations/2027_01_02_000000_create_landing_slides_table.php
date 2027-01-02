<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('landing_slides')) {
            Schema::create('landing_slides', function (Blueprint $table) {
                $table->id();
                $table->string('title', 180);
                $table->string('subtitle', 320)->nullable();
                $table->string('image_path', 255);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_slides');
    }
};
