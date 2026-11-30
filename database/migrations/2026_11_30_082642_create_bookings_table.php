<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('provider_service_id')
                ->constrained('provider_services')
                ->restrictOnDelete();

            $table->foreignId('provider_service_price_id')
                ->constrained('provider_service_prices')
                ->restrictOnDelete();

            // Snapshot paket harga saat booking dibuat
            $table->string('package_name', 100);
            $table->unsignedInteger('duration_value');
            $table->enum('duration_unit', ['day', 'week', 'month']);
            $table->unsignedBigInteger('price');

            // Jadwal dan lokasi layanan
            $table->dateTime('scheduled_at');
            $table->text('service_address');
            $table->text('customer_note')->nullable();

            // Status booking
            $table->string('status', 30)
                ->default('pending_provider');

            $table->timestamps();

            $table->index(
                ['customer_id', 'status'],
                'bookings_customer_status_index'
            );

            $table->index(
                ['provider_service_id', 'status'],
                'bookings_service_status_index'
            );

            $table->index('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
