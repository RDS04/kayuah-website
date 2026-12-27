<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('offline_maps')) {
            Schema::create('offline_maps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('area_id', 120);
                $table->string('name', 180);
                $table->string('detail', 255);
                $table->double('size_mb')->default(0);
                $table->dateTime('downloaded_at');
                $table->timestamp('created_at')->useCurrent();
                $table->unique(['user_id', 'area_id'], 'uq_offline_user_area');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_maps');
    }
};
