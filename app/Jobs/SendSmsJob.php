<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Queued SMS delivery through the sendSms() helper. When the gateway is not configured
 * the helper only logs, so this job never fails because of missing credentials.
 */
class SendSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public string $mobile, public string $message) {}

    public function handle(): void
    {
        sendSms($this->mobile, $this->message);
    }
}
