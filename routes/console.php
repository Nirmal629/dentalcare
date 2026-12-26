<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('messages:simulate')->environments(['local', 'testing'])->everyMinute()->withoutOverlapping(5);

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('appointments:send-follow-up-reminders')
    ->dailyAt('09:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

Schedule::command('consultations:dispatch-summaries')
    ->hourly()
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

Artisan::command('deployment:check', function () {
    $connection = config('database.default');
    $checks = [
        'Production environment' => app()->environment('production'),
        'Debug disabled' => config('app.debug') === false,
        'Application key configured' => filled(config('app.key')),
        'HTTPS application URL' => parse_url(config('app.url'), PHP_URL_SCHEME) === 'https' && parse_url(config('app.url'), PHP_URL_HOST),
        'Secure session cookies' => config('session.secure') && config('session.http_only')
            && in_array(config('session.same_site'), ['lax', 'strict'], true),
        'Encrypted sessions' => config('session.encrypt'),
        'Persistent session backend' => in_array(config('session.driver'), ['database', 'redis'], true),
        'MySQL credentials configured' => $connection === 'mysql' && filled(config("database.connections.$connection.password")),
        'Asynchronous queue' => in_array(config('queue.connections.'.config('queue.default').'.driver'), ['database', 'redis', 'sqs', 'beanstalkd'], true),
        'Outbound mail transport' => in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['smtp', 'ses', 'postmark', 'resend', 'mailgun'], true),
    ];
    $failed = 0;
    foreach ($checks as $label => $ok) {
        if (! $ok) {
            $this->error('FAIL - '.$label);
            $failed++;
        } else {
            $this->line('PASS - '.$label);
        }
    }

    return $failed ? 1 : 0;
})->purpose('Check deployment configuration without contacting external services');

Artisan::command('orders:release-expired', function(){
    \App\Models\PatientOrder::whereStatus('pending')->where('reserved_until','<',now())->eachById(function($order){
        try {
            app(\App\Services\OrderCheckout::class)->transition($order->id,'expired');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            if($e->getStatusCode()!==409) throw $e;
        }
    });
})->purpose('Release stock reserved by expired patient orders');

Schedule::command('orders:release-expired')->everyMinute()->withoutOverlapping(5);
