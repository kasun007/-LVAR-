<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Catalogue\Queries\LowStockQuery;
use App\Domain\Reports\Queries\OverviewQuery;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\LowStockResource;
use App\Http\Resources\Admin\OrderRowResource;
use App\Models\ContactMessage;
use App\Models\Order;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** The admin overview (picture 08). */
final class OverviewController extends Controller
{
    public function __invoke(OverviewQuery $overview, LowStockQuery $lowStock): Response
    {
        Gate::authorize('viewAny', Order::class);

        $figures = $overview->handle();

        return Inertia::render('admin/overview', [
            'figures' => [
                'salesToday' => $figures['salesToday']->format(),
                'ordersToPack' => $figures['ordersToPack'],
                'averageOrder' => $figures['averageOrder']->format(),
                'lowStock' => $lowStock->count(),
                'unreadMessages' => ContactMessage::query()->whereNull('read_at')->count(),
            ],
            'recentOrders' => OrderRowResource::collection(Order::query()->latest('id')->limit(8)->get())->resolve(),
            'lowStock' => LowStockResource::collection($lowStock->handle(6))->resolve(),
        ]);
    }
}
