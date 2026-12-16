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
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kitchen_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dispatch_batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dispatch_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('source_type', 20);
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subscription_time_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('daily_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('time_slot_id')->constrained()->restrictOnDelete();
            $table->date('delivery_date');
            $table->unsignedSmallInteger('sequence_number')->nullable();
            $table->decimal('polar_angle_deg', 6, 2)->nullable();
            $table->decimal('distance_from_prev_km', 6, 2)->nullable();
            $table->string('menu_name_snapshot', 120)->nullable();
            $table->unsignedSmallInteger('portions')->default(1);
            $table->boolean('is_standard_menu')->default(true);
            $table->json('dietary_tags_snapshot')->nullable();
            $table->string('dietary_notes_snapshot', 255)->nullable();
            $table->string('customer_name_snapshot', 150);
            $table->string('customer_phone_snapshot', 30);
            $table->text('address_snapshot');
            $table->string('short_address_snapshot', 150)->nullable();
            $table->string('landmark_snapshot', 255)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('status', 20)->default('scheduled');
            $table->timestamp('delivered_at')->nullable();
            $table->foreignId('delivered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('delivery_notes', 255)->nullable();
            $table->string('proof_photo_path')->nullable();
            $table->timestamps();

            $table->unique(['dispatch_batch_id', 'subscription_time_slot_id'], 'deliveries_batch_sub_slot_unique');
            $table->unique(['dispatch_batch_id', 'daily_order_id'], 'deliveries_batch_daily_order_unique');
            $table->index(['kitchen_id', 'delivery_date', 'time_slot_id'], 'deliveries_kitchen_date_slot_idx');
            $table->index(['dispatch_zone_id', 'sequence_number']);
            $table->index(['kitchen_id', 'source_type', 'delivery_date']);
            $table->index(['kitchen_id', 'status', 'delivery_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
