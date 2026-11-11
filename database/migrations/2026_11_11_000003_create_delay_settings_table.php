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
        Schema::create('delay_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group_name', 50)->unique();
            $table->integer('delay_threshold_hours')->default(24);
            $table->decimal('low_max_hours', 5, 2)->default(6.00);
            $table->decimal('medium_max_hours', 5, 2)->default(24.00);
            $table->boolean('is_active')->default(true);
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delay_settings');
    }
};

