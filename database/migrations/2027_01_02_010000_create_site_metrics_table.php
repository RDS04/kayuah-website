<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('site_metrics')) {
            Schema::create('site_metrics', function (Blueprint $table) {
                $table->string('metric_key', 64)->primary();
                $table->unsignedBigInteger('metric_value')->default(0);
                $table->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_metrics');
    }
};
