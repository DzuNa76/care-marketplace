<?php

namespace App\Console\Commands;

use App\Models\BookingCancellationRequest;
use Illuminate\Console\Command;

class EscalateExpiredCancellationRequests extends Command
{
    protected $signature = 'cancellations:escalate-expired';

    protected $description = 'Mengeskalasi permintaan pembatalan yang melewati batas waktu tanggapan';

    public function handle(): int
    {
        $updated = BookingCancellationRequest::query()
            ->where('status', BookingCancellationRequest::STATUS_PENDING)
            ->where('response_deadline', '<=', now())
            ->update([
                'status' => BookingCancellationRequest::STATUS_ESCALATED,
            ]);

        $this->info(
            "Berhasil mengeskalasi {$updated} permintaan pembatalan."
        );

        return self::SUCCESS;
    }
}
