<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('site_metric_events')) {
            Schema::create('site_metric_events', function (Blueprint $table) {
                $table->id();
                $table->string('metric_key', 64);
                $table->string('visitor_key', 120);
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['metric_key', 'visitor_key'], 'uq_metric_visitor');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_metric_events');
    }
};
