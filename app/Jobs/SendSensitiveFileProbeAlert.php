<?php

namespace App\Jobs;

use App\Mail\SensitiveFileProbeAlertMail;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendSensitiveFileProbeAlert
{
    use Dispatchable;

    public function __construct(
        public string $cacheKey,
        public string $category,
        public string $method,
        public ?string $ipAddress,
        public Carbon $attemptedAt,
    ) {}

    public function handle(): void
    {
        try {
            Mail::to(config('mail.security_email'))->send(new SensitiveFileProbeAlertMail(
                $this->category,
                $this->method,
                $this->ipAddress,
                $this->attemptedAt,
            ));
        } catch (Throwable $exception) {
            report($exception);
            Cache::forget($this->cacheKey);
        }
    }
}
