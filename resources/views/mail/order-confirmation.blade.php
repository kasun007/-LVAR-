<x-mail::message>
# Thank you for your order

Your order number is **{{ $order->number }}**.

<x-mail::table>
| Item | Quantity | Price |
| :--- | :------: | ----: |
@foreach ($order->items as $item)
| {{ $item->name }}, {{ $item->colour }}, size {{ $item->size }} | {{ $item->quantity }} | {{ $item->total()->format() }} |
@endforeach
| Delivery | | {{ $order->shipping()->format() }} |
| **Total** | | **{{ $order->total()->format() }}** |
</x-mail::table>

**Delivering to**
{{ $order->name }}
{{ $order->line_1 }}@if ($order->line_2), {{ $order->line_2 }}@endif

{{ $order->city }}, {{ $order->district }}

<x-mail::button :url="$url">
View your order
</x-mail::button>

{{ config('store.name') }}
</x-mail::message>
