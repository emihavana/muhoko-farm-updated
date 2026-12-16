<?php

// Save as: app/Services/WhatsAppService.php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    // Logo file. Put muhoko-logo.jpg in:  public/images/muhoko-logo.jpg
    private function logoPath(): string
    {
        return public_path('images/muhoko-logo.jpg');
    }

    // Same API, but the /send-media route instead of /send-text
    private function mediaUrl(): string
    {
        return config('services.whatsapp.media_url')
            ?: str_replace('/send-text', '/send-media', config('services.whatsapp.url'));
    }

    /**
     * Send a text message to one number.
     */
    public function send(string $to, string $message): bool
    {
        try {
            $response = Http::withToken(config('services.whatsapp.key'))
                ->timeout(20)
                ->post(config('services.whatsapp.url'), [
                    'to'      => $to,
                    'message' => $message,
                ]);

            if (! $response->successful()) {
                Log::warning('WhatsApp send failed', [
                    'to'     => $to,
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('WhatsApp send error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send an image (with caption) to one number.
     */
    public function sendImage(string $to, string $path, string $caption = ''): bool
    {
        try {
            $response = Http::withToken(config('services.whatsapp.key'))
                ->timeout(40)
                ->post($this->mediaUrl(), [
                    'to'       => $to,
                    'type'     => 'image',
                    'base64'   => base64_encode(file_get_contents($path)),
                    'mimetype' => 'image/jpeg',
                    'fileName' => basename($path),
                    'caption'  => $caption,
                ]);

            if (! $response->successful()) {
                Log::warning('WhatsApp image send failed', [
                    'to'     => $to,
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('WhatsApp image send error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Text-only message to every number in FARM_NOTICE_NUMBERS.
     */
    public function notifyOwners(string $message): void
    {
        foreach ($this->numbers() as $number) {
            $this->send($number, $message);
        }
    }

    /**
     * Logo + message to every number.
     * Caption limit is 1024 characters, so:
     *  - short message  -> one WhatsApp message (logo with the text as caption)
     *  - long message   -> logo with a short caption, then the full text
     * If the logo file is missing it falls back to text only.
     */
    public function notifyOwnersWithLogo(string $message): void
    {
        $logo = $this->logoPath();

        foreach ($this->numbers() as $number) {
            if (! is_file($logo)) {
                $this->send($number, $message);
                continue;
            }

            if (mb_strlen($message) <= 1000) {
                if (! $this->sendImage($number, $logo, $message)) {
                    $this->send($number, $message); // fall back to text
                }
            } else {
                $this->sendImage($number, $logo, "🐄 *MUHOKO DAIRY FARM*\n_Fresh Milk_");
                $this->send($number, $message);
            }
        }
    }

    private function numbers(): array
    {
        return array_filter(array_map('trim', config('services.whatsapp.numbers', [])));
    }
}