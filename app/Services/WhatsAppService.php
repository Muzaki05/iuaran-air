<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppService
{
    public function normalizePhone(string $phone): string
    {
        $cleaned = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($cleaned, '0')) {
            return '62' . substr($cleaned, 1);
        }

        if (str_starts_with($cleaned, '8')) {
            return '62' . $cleaned;
        }

        return $cleaned;
    }

    public function sendMessage(string $targetPhone, string $message): array
    {
        $token = config('services.fonnte.token');
        $enabled = config('services.fonnte.enabled', true);

        if (! $enabled) {
            return [
                'success' => false,
                'message' => 'Notifikasi WhatsApp sedang dinonaktifkan.',
                'raw' => null,
            ];
        }

        if (empty($token)) {
            return [
                'success' => false,
                'message' => 'Token Fonnte belum diatur pada konfigurasi.',
                'raw' => null,
            ];
        }

        $formattedTarget = $this->normalizePhone($targetPhone);

        try {
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->timeout(15)->post('https://api.fonnte.com/send', [
                'target' => $formattedTarget,
                'message' => $message,
                'countryCode' => '62',
            ]);

            $data = $response->json() ?? [];
            $isSuccess = $response->successful() && (($data['status'] ?? false) === true || ($data['status'] ?? null) === 'true');

            return [
                'success' => $isSuccess,
                'message' => $data['reason'] ?? ($isSuccess ? 'Pesan berhasil dikirim.' : 'Gagal mengirim pesan WhatsApp.'),
                'raw' => $data,
            ];
        } catch (Throwable $e) {
            Log::error('Fonnte WhatsApp error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi gangguan koneksi ke layanan WhatsApp.',
                'raw' => null,
            ];
        }
    }
}