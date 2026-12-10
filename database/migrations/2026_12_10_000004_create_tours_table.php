<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_email');
            $table->date('tour_date');
            $table->string('pickup_address');
            $table->string('destination_address');
            $table->json('route_points');
            $table->decimal('route_distance_km', 8, 2);
            $table->unsignedInteger('estimated_duration_minutes');
            $table->decimal('base_fee_tnd', 8, 2);
            $table->decimal('price_per_km_tnd', 8, 3);
            $table->decimal('total_price_tnd', 10, 2);
            $table->string('status')->default('pending')->index();
            $table->timestamps();

            $table->index(['car_id', 'tour_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tours');
    }
};
