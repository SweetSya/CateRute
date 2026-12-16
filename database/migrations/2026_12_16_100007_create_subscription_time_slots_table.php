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
        Schema::create('subscription_time_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kitchen_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('time_slot_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('portions')->default(1);
            $table->unsignedSmallInteger('total_days');
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['subscription_id', 'time_slot_id'], 'sub_time_slots_sub_slot_unique');
            $table->index(['kitchen_id', 'time_slot_id', 'is_active', 'start_date', 'end_date'], 'sub_time_slots_kitchen_slot_active_dates_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_time_slots');
    }
};
