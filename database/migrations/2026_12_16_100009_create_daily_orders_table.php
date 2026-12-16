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
        Schema::create('daily_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kitchen_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('time_slot_id')->constrained()->restrictOnDelete();
            $table->date('order_date');
            $table->string('order_number', 30)->nullable();
            $table->string('menu_name', 120)->nullable();
            $table->unsignedSmallInteger('portions')->default(1);
            $table->string('dietary_notes', 255)->nullable();
            $table->text('address_override')->nullable();
            $table->string('short_address_override', 150)->nullable();
            $table->string('landmark_override', 255)->nullable();
            $table->decimal('latitude_override', 10, 7)->nullable();
            $table->decimal('longitude_override', 10, 7)->nullable();
            $table->unsignedBigInteger('total_price')->default(0);
            $table->string('status', 20)->default('confirmed');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['kitchen_id', 'order_number']);
            $table->index(['kitchen_id', 'order_date', 'time_slot_id', 'status'], 'daily_orders_kitchen_date_slot_status_idx');
            $table->index(['kitchen_id', 'customer_id', 'order_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_orders');
    }
};
