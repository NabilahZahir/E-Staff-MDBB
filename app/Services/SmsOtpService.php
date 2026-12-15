<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class SmsOtpService
{
    /**
     * Determine whether a real SMS gateway has been configured.
     */
    public function isConfigured(): bool
    {
        $driver = (string) config('services.sms.driver', 'twilio');

        if ($driver === 'twilio') {
            return filled(config('services.sms.twilio_sid'))
                && filled(config('services.sms.twilio_token'))
                && filled(config('services.sms.twilio_from'));
        }

        if ($driver === 'webhook') {
            return filled(config('services.sms.webhook_url'));
        }

        return false;
    }

    /**
     * Return a user-facing description of the required SMS gateway configuration.
     */
    public function configurationMessage(): string
    {
        return __('Penghantaran SMS memerlukan konfigurasi gerbang SMS sebenar (TWILIO_SID, TWILIO_AUTH_TOKEN dan TWILIO_FROM atau SMS_WEBHOOK_URL dalam fail .env).');
    }

    /**
     * Send an OTP SMS using the configured SMS gateway.
     *
     * @throws RuntimeException When no real SMS gateway is configured or delivery fails.
     */
    public function sendOtp(string $phoneNumber, string $code): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException($this->configurationMessage());
        }

        $driver = (string) config('services.sms.driver', 'twilio');
        $message = __('Kod pengesahan e-Staff MDBB anda ialah :code. Sah selama 5 minit.', ['code' => $code]);

        if ($driver === 'twilio') {
            $sid = (string) config('services.sms.twilio_sid');
            $token = (string) config('services.sms.twilio_token');
            $from = (string) config('services.sms.twilio_from');

            $response = Http::withBasicAuth($sid, $token)
                ->asForm()
                ->timeout(15)
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                    'To' => $phoneNumber,
                    'From' => $from,
                    'Body' => $message,
                ]);

            if (! $response->successful()) {
                throw new RuntimeException(__('Penghantaran kod pengesahan SMS gagal melalui gerbang SMS. Sila semak konfigurasi SMS atau gunakan e-mel rasmi.'));
            }

            return;
        }

        if ($driver === 'webhook') {
            $request = Http::timeout(15);
            $webhookToken = config('services.sms.webhook_token');
            if (filled($webhookToken)) {
                $request = $request->withToken((string) $webhookToken);
            }

            $response = $request->post((string) config('services.sms.webhook_url'), [
                'to' => $phoneNumber,
                'message' => $message,
            ]);

            if (! $response->successful()) {
                throw new RuntimeException(__('Penghantaran kod pengesahan SMS gagal melalui gerbang SMS webhook.'));
            }
        }
    }
}
