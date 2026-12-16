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
        Schema::create('daily_order_dietary_tag', function (Blueprint $table) {
            $table->foreignId('kitchen_id')->constrained()->cascadeOnDelete();
            $table->foreignId('daily_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dietary_tag_id')->constrained()->cascadeOnDelete();

            $table->primary(['daily_order_id', 'dietary_tag_id']);
            $table->index(['kitchen_id', 'dietary_tag_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_order_dietary_tag');
    }
};
