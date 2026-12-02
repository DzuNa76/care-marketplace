<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_cancellation_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('booking_id')
                ->constrained('bookings')
                ->restrictOnDelete();

            // Pihak yang mengajukan pembatalan.
            $table->foreignId('requester_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Alasan pengajuan pembatalan.
            $table->text('reason');

            // pending, approved, rejected, escalated.
            $table->string('status', 30)->default('pending');

            // Batas waktu pihak lainnya memberikan tanggapan.
            $table->dateTime('response_deadline');

            // Tanggapan pihak lainnya.
            $table->foreignId('responded_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('response_reason')->nullable();
            $table->dateTime('responded_at')->nullable();

            // Keputusan admin jika permintaan diteruskan.
            $table->foreignId('admin_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('admin_notes')->nullable();
            $table->dateTime('admin_decided_at')->nullable();

            $table->timestamps();

            $table->index(
                ['booking_id', 'status'],
                'cancellation_booking_status_index'
            );

            $table->index(
                ['status', 'response_deadline'],
                'cancellation_status_deadline_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_cancellation_requests');
    }
};
