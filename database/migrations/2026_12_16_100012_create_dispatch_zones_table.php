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
        Schema::create('dispatch_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kitchen_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dispatch_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('zone_number');
            $table->string('zone_code', 10);
            $table->unsignedSmallInteger('total_stops')->default(0);
            $table->unsignedSmallInteger('total_boxes')->default(0);
            $table->unsignedSmallInteger('delivered_stops')->default(0);
            $table->decimal('estimated_distance_km', 7, 2)->nullable();
            $table->boolean('is_manually_adjusted')->default(false);
            $table->string('status', 20)->default('pending');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['dispatch_batch_id', 'zone_number']);
            $table->index(['kitchen_id', 'courier_id', 'status']);
            $table->index(['kitchen_id', 'dispatch_batch_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dispatch_zones');
    }
};
