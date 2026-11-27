<?php

namespace App\Console\Commands;

use App\Services\EscrowBookingService;
use Illuminate\Console\Command;

class AutoReleaseEscrowBookings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'escrow:auto-release';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically complete eligible bookings and release escrow funds after 48 hours post-service without dispute.';

    /**
     * Execute the console command.
     */
    public function handle(EscrowBookingService $escrowService): int
    {
        $this->info('Scanning for eligible escrow-held bookings older than 48 hours...');

        $releasedCount = $escrowService->autoReleaseEscrow();

        $this->info("Successfully auto-released escrow for {$releasedCount} bookings.");

        return Command::SUCCESS;
    }
}
