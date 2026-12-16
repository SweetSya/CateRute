<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kitchens', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 160)->unique();
            $table->string('order_mode', 20)->default('hybrid');
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('logo_path')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('timezone', 50)->default('Asia/Jakarta');
            $table->time('cutoff_time')->default('20:00:00');
            $table->unsignedSmallInteger('default_max_boxes_per_zone')->default(20);
            $table->unsignedSmallInteger('default_max_stops_per_zone')->default(15);
            $table->decimal('default_max_cluster_radius_km', 5, 2)->default(5.00);
            $table->string('default_label_format', 30)->default('thermal_58');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kitchens');
    }
};
