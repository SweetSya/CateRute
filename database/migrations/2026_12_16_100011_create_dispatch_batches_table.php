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
        Schema::create('dispatch_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kitchen_id')->constrained()->cascadeOnDelete();
            $table->foreignId('time_slot_id')->constrained()->restrictOnDelete();
            $table->date('dispatch_date');
            $table->string('status', 20)->default('draft');
            $table->decimal('hub_latitude', 10, 7);
            $table->decimal('hub_longitude', 10, 7);
            $table->unsignedSmallInteger('max_boxes_per_zone');
            $table->unsignedSmallInteger('max_stops_per_zone');
            $table->decimal('max_cluster_radius_km', 5, 2);
            $table->unsignedSmallInteger('total_zones')->default(0);
            $table->unsignedSmallInteger('total_stops')->default(0);
            $table->unsignedSmallInteger('total_boxes')->default(0);
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['kitchen_id', 'dispatch_date', 'time_slot_id'], 'dispatch_batches_kitchen_date_slot_unique');
            $table->index(['kitchen_id', 'dispatch_date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dispatch_batches');
    }
};
