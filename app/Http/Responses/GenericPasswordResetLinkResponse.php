<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

class GenericPasswordResetLinkResponse implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public const MESSAGE = 'Se existir uma conta com este e-mail, você receberá um link para recuperar o acesso.';

    public function __construct(public string $status = '') {}

    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['message' => self::MESSAGE]);
        }

        return back()
            ->with('email_submitted', trim((string) $request->input('email')))
            ->with('status', self::MESSAGE);
    }
}
