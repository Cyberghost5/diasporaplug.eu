<?php

namespace App\Notifications\Concerns;

use App\Models\Booking;

trait FormatsBookingMail
{
    protected function formatMoney(float $amount, string $currency = 'EUR'): string
    {
        $symbols = [
            'EUR' => '€',
            'GBP' => '£',
            'USD' => '$',
            'NGN' => '₦',
            'GHS' => '₵',
        ];
        $symbol = $symbols[strtoupper($currency)] ?? strtoupper($currency) . ' ';

        return $symbol . number_format($amount, 2, '.', '');
    }

    protected function formatServiceTitle(Booking $booking): string
    {
        $title = $booking->service?->title ?? 'Booked Service';
        $qty = max(1, (int) ($booking->quantity ?? 1));

        return $qty > 1 ? "{$title} × {$qty}" : $title;
    }

    protected function formatScheduleDate(Booking $booking): string
    {
        return $booking->scheduled_start_at?->format('D, M j, Y g:i A') ?? 'TBD';
    }
}
