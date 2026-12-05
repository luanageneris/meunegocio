<?php

namespace App\Http\Responses;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\RedirectResponse;

class PasswordResetServiceUnavailableResponse implements Responsable
{
    public function toResponse($request): RedirectResponse
    {
        return back()->with(
            'service_error',
            'O serviço de envio de e-mails está temporariamente indisponível. Tente novamente mais tarde.',
        );
    }
}
