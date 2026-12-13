<?php

namespace App\Jobs;

use App\Models\Message;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendWhatsApp implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $messageId) {}

    public function handle(): void
    {
        $message = Message::find($this->messageId);
        if (! $message || $message->status === 'terkirim') {
            return;
        }

        if (! $message->phone) {
            $message->update(['status' => 'gagal', 'error' => 'Nomor orang tua belum diisi.']);

            return;
        }

        // Tanpa penyedia yang diatur, pesan TIDAK dikirim: hanya dicatat di log
        if (config('services.whatsapp.driver') !== 'fonnte') {
            Log::info("WhatsApp (simulasi) ke {$message->phone}: {$message->body}");
            $message->update(['status' => 'simulasi', 'error' => null, 'sent_at' => now()]);

            return;
        }

        try {
            $response = Http::timeout(20)->asForm()
                ->withHeaders(['Authorization' => (string) config('services.whatsapp.token')])
                ->post('https://api.fonnte.com/send', ['target' => $message->phone, 'message' => $message->body]);

            $ok = $response->successful() && $response->json('status') === true;
            $message->update($ok
                ? ['status' => 'terkirim', 'error' => null, 'sent_at' => now()]
                : ['status' => 'gagal', 'error' => mb_substr((string) ($response->json('reason') ?? "HTTP {$response->status()}"), 0, 250)]);
        } catch (Throwable $e) {
            $message->update(['status' => 'gagal', 'error' => mb_substr($e->getMessage(), 0, 250)]);
        }
    }
}
