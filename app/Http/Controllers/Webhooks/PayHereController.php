<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Domain\Payments\Actions\HandlePaymentNotification;
use App\Domain\Payments\Exceptions\InvalidPaymentNotification;
use App\Domain\Payments\Exceptions\InvalidPaymentSignature;
use App\Domain\Payments\Exceptions\UnknownPayment;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * PayHere's notify_url. Exempt from CSRF: the signature protects it. A bad
 * signature is refused with 400 and changes nothing.
 */
final class PayHereController extends Controller
{
    public function __invoke(Request $request, HandlePaymentNotification $handle): Response
    {
        try {
            $handle->handle('payhere', $request->post());
        } catch (InvalidPaymentSignature|InvalidPaymentNotification|UnknownPayment) {
            return response('', 400);
        }

        return response('', 200);
    }
}
