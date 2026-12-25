<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Messages sent through the contact form (PAGE-4). */
final class MessageController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Order::class);

        return Inertia::render('admin/messages', [
            'messages' => ContactMessage::query()->latest('id')->limit(100)->get()->map(fn (ContactMessage $message): array => [
                'id' => $message->id,
                'name' => $message->name,
                'email' => $message->email,
                'phone' => $message->phone,
                'message' => $message->message,
                'read' => $message->read_at !== null,
                'at' => $message->created_at->setTimezone((string) config('store.timezone'))->format('j M Y, g:i a'),
            ])->all(),
        ]);
    }

    public function read(int $message): RedirectResponse
    {
        Gate::authorize('viewAny', Order::class);

        ContactMessage::query()->findOrFail($message)->forceFill(['read_at' => now()])->save();

        return back();
    }
}
