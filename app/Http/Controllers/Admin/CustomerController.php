<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Accounts\Queries\CustomerQuery;
use App\Domain\Shared\Money;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\OrderRowResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** ADM-10: customers' contact details and past orders. */
final class CustomerController extends Controller
{
    public function index(Request $request, CustomerQuery $customers): Response
    {
        Gate::authorize('viewAny', User::class);

        $page = $customers->handle($request->string('search')->toString());

        return Inertia::render('admin/customers/index', [
            'filters' => ['search' => $request->string('search')->toString()],
            'customers' => [
                'data' => collect($page->items())->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'orders' => (int) $user->getAttribute('orders_count'),
                    'spent' => Money::lkr((int) $user->getAttribute('spent_lkr'))->format(),
                    'url' => route('admin.customers.show', $user->id, absolute: false),
                ])->values()->all(),
                'links' => ['previous' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()],
                'total' => $page->total(),
            ],
        ]);
    }

    public function show(int $customer, CustomerQuery $customers): Response
    {
        Gate::authorize('view', User::class);

        $user = $customers->base()->findOrFail($customer);

        return Inertia::render('admin/customers/show', [
            'customer' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'since' => $user->created_at?->setTimezone((string) config('store.timezone'))->format('j M Y'),
                'orders' => (int) $user->getAttribute('orders_count'),
                'spent' => Money::lkr((int) $user->getAttribute('spent_lkr'))->format(),
            ],
            'orders' => OrderRowResource::collection($user->orders()->latest('id')->get())->resolve(),
        ]);
    }

    /** Asks for the password again first (DESIGN section 7, password.confirm). */
    public function export(CustomerQuery $customers): StreamedResponse
    {
        Gate::authorize('export', User::class);

        return response()->streamDownload(function () use ($customers): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['Name', 'Email', 'Phone', 'Orders', 'Spent (LKR)', 'Joined']);

            $customers->base()->orderBy('id')->chunk(500, function ($users) use ($out): void {
                foreach ($users as $user) {
                    fputcsv($out, [$user->name, $user->email, $user->phone, $user->getAttribute('orders_count'), (int) $user->getAttribute('spent_lkr'), $user->created_at?->format('Y-m-d')]);
                }
            });

            fclose($out);
        }, 'customers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
