<?php

declare(strict_types=1);

use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\PageSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->seed(PageSeeder::class));

it('PAGE-6 shows a customer their profile and order history', function (): void {
    $customer = User::factory()->create(['name' => 'Nethmi Perera']);
    Order::factory()->count(2)->create(['user_id' => $customer->id]);
    Order::factory()->create();

    $this->actingAs($customer)->get(route('account'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('storefront/account/index')
        ->where('profile.name', 'Nethmi Perera')
        ->has('orders', 2));
});

it('PAGE-6 saves the customer’s name and phone in one format', function (): void {
    $customer = User::factory()->create();

    $this->actingAs($customer)->put(route('account.update'), ['name' => 'Nethmi P', 'phone' => '077 123 4567'])->assertRedirect();

    expect($customer->fresh())->name->toBe('Nethmi P')->phone->toBe('+94771234567');
});

it('never lets a customer open another customer’s order', function (): void {
    $order = Order::factory()->create(['user_id' => User::factory()->create()->id]);

    $this->actingAs(User::factory()->create())->get(route('account.orders.show', $order->number))->assertForbidden();
});

it('sends a visitor to sign in for My Account', function (): void {
    $this->get(route('account'))->assertRedirect(route('login'));
});

it('PAGE-1 tells the brand story and design philosophy', function (): void {
    $this->get(route('pages.about'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('storefront/page')
        ->where('page.sections', fn ($sections) => collect($sections)->pluck('title')->all() === ['Our story', 'Our design philosophy']));
});

it('PAGE-7 groups common questions by topic', function (): void {
    $this->get(route('pages.faq'))->assertInertia(fn (Assert $page) => $page
        ->where('page.sections', fn ($sections) => collect($sections)->pluck('title')->all() === ['Orders', 'Payment', 'Delivery', 'Sizing and care']));
});

it('PAGE-8 shows the store policies, with the return policy marked as placeholder', function (): void {
    $this->get(route('pages.shipping-returns'))->assertInertia(fn (Assert $page) => $page
        ->where('page.placeholder', true)
        ->where('page.sections', fn ($sections) => collect($sections)->pluck('title')->all() === ['Shipping', 'Returns']));
});

it('PAGE-4 shows the business details and takes a message', function (): void {
    $this->get(route('pages.contact'))->assertInertia(fn (Assert $page) => $page->has('business.phone'));

    $this->post(route('pages.contact.send'), ['name' => 'Nethmi', 'email' => 'nethmi@example.com', 'phone' => '', 'message' => 'Do you make the shift dress in black?'])
        ->assertRedirect()
        ->assertSessionHas('status');

    expect(ContactMessage::query()->sole()->message)->toBe('Do you make the shift dress in black?');
});

it('PAGE-4 explains contact form mistakes beside their fields', function (): void {
    $this->post(route('pages.contact.send'), ['name' => '', 'email' => 'nope', 'message' => 'Hi'])
        ->assertSessionHasErrors(['name', 'email' => 'Enter an email address like name@example.com.', 'message' => 'Tell us a little more, so we can help.']);
});

it('PAGE-4 takes no more than three messages a minute', function (): void {
    $message = ['name' => 'N', 'email' => 'n@example.com', 'message' => 'A question about sizing.'];

    foreach (range(1, 3) as $attempt) {
        $this->post(route('pages.contact.send'), $message)->assertRedirect();
    }

    $this->post(route('pages.contact.send'), $message)->assertTooManyRequests();
});
