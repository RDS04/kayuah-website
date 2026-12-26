<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('activities')) {
            Schema::create('activities', function (Blueprint $table) {
                $table->id();
                $table->integer('user_id');
                $table->string('title', 180);
                $table->string('sport_type', 40)->index();
                $table->dateTime('start_time')->index();
                $table->integer('duration_seconds')->default(0);
                $table->double('distance_meters')->default(0);
                $table->double('avg_speed_kmh')->default(0);
                $table->double('max_speed_kmh')->default(0);
                $table->double('elevation_gain_meters')->default(0);
                $table->integer('stopped_seconds')->default(0);
                $table->string('source', 40)->default('manual');
                $table->longText('points_json');
                $table->unsignedInteger('calories')->default(0);
                $table->unsignedInteger('max_elevation_m')->default(0);
                $table->timestamps();
            });
        } else {
            Schema::table('activities', function (Blueprint $table) {
                if (! Schema::hasColumn('activities', 'calories')) {
                    $table->unsignedInteger('calories')->default(0);
                }
                if (! Schema::hasColumn('activities', 'max_elevation_m')) {
                    $table->unsignedInteger('max_elevation_m')->default(0);
                }
                if (! Schema::hasColumn('activities', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
