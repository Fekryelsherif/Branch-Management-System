<?php

namespace App\Listeners;

use App\Events\SaleCreated;
use App\Notifications\NewSaleNotification;

/**
 * Target/challenge progress and commission are updated inside the sale
 * transaction in SalesController, because exceeding a target quantity must
 * roll the whole sale back. This listener therefore only notifies the
 * employee's branch manager; it must not touch progress again or sales
 * would be counted twice.
 */
class UpdateChallengeAndTargetProgress
{
    public function handle(SaleCreated $event): void
    {
        $sale = $event->sale;
        $manager = $sale->employee?->branchManager;

        if ($manager) {
            $manager->notify(new NewSaleNotification($sale));
        }
    }
}
