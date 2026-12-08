<?php

use App\Jobs\SendSensitiveFileProbeAlert;
use App\Mail\SensitiveFileProbeAlertMail;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

test('anonymous sensitive file probes are blocked and alerted without query data', function () {
    Bus::fake();

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
        ->get('/nested/.env.production?token=segredo')
        ->assertNotFound()
        ->assertHeader('Cache-Control', 'no-store, private');

    Bus::assertDispatchedAfterResponse(SendSensitiveFileProbeAlert::class, function (SendSensitiveFileProbeAlert $job) {
        return $job->category === '.env'
            && $job->method === 'GET'
            && $job->ipAddress === '192.0.2.10'
            && ! str_contains(serialize($job), 'segredo');
    });
});

test('alerts are limited by ip and file category for ten minutes', function () {
    Bus::fake();

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->get('/.env')->assertNotFound();
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->get('/.env.local')->assertNotFound();
    Bus::assertDispatchedAfterResponseTimes(SendSensitiveFileProbeAlert::class, 1);

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->get('/.git/config')->assertNotFound();
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.11'])->get('/.env')->assertNotFound();
    Bus::assertDispatchedAfterResponseTimes(SendSensitiveFileProbeAlert::class, 3);

    $this->travel(10)->minutes();
    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->get('/.env')->assertNotFound();
    Bus::assertDispatchedAfterResponseTimes(SendSensitiveFileProbeAlert::class, 4);
});

test('recognized credential probes are blocked without alerting on unrelated paths', function () {
    Bus::fake();

    foreach (['/.aws/credentials', '/credentials.json', '/wp-config.php', '/%2eenv'] as $path) {
        $this->get($path)->assertNotFound();
    }

    $this->get('/login?file=.env')->assertOk();
    $this->get('/.environment')->assertNotFound();
    Bus::assertDispatchedAfterResponseTimes(SendSensitiveFileProbeAlert::class, 4);
});

test('an alert is sent to the configured developer after the response', function () {
    Mail::fake();
    config(['mail.security_email' => 'desenvolvedor@example.test']);

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.20'])
        ->get('/.env?token=segredo')->assertNotFound();
    app()->terminate();

    Mail::assertSent(SensitiveFileProbeAlertMail::class, function (SensitiveFileProbeAlertMail $mail) {
        return $mail->hasTo('desenvolvedor@example.test')
            && $mail->category === '.env'
            && $mail->ipAddress === '192.0.2.20'
            && ! str_contains($mail->render(), 'segredo');
    });
});

test('mail delivery failures are reported and allow a later retry', function () {
    $cacheKey = 'sensitive-file-probe:test';
    Cache::put($cacheKey, true, now()->addMinutes(10));
    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('Falha no envio'));

    (new SendSensitiveFileProbeAlert($cacheKey, '.env', 'GET', '192.0.2.10', now()))->handle();

    expect(Cache::has($cacheKey))->toBeFalse();
});

test('a scheduling failure leaves the probe blocked and allows a later retry', function () {
    Bus::shouldReceive('dispatchAfterResponse')->once()->andThrow(new RuntimeException('Falha ao agendar'));

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->get('/.env')->assertNotFound();

    $cacheKey = 'sensitive-file-probe:'.hash('sha256', '192.0.2.10|.env');
    expect(Cache::has($cacheKey))->toBeFalse();
});
