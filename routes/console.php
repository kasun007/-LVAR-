<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Card orders unpaid after 30 minutes are cancelled and their stock
// returned (DESIGN section 5).
Schedule::command('orders:cancel-unpaid')->everyFiveMinutes()->withoutOverlapping();
