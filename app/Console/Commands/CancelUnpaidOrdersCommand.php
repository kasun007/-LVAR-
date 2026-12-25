<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Orders\Actions\CancelUnpaidOrders;
use Illuminate\Console\Command;

final class CancelUnpaidOrdersCommand extends Command
{
    protected $signature = 'orders:cancel-unpaid';

    protected $description = 'Cancel card orders unpaid after 30 minutes and return their stock';

    public function handle(CancelUnpaidOrders $cancel): int
    {
        $count = $cancel->handle((int) config('payments.unpaid_order_minutes'));
        $this->info("Cancelled {$count} unpaid ".($count === 1 ? 'order' : 'orders').'.');

        return self::SUCCESS;
    }
}
