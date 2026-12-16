<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $notification = $request->validate([
            'order_id' => ['required', 'string'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required', 'numeric'],
            'signature_key' => ['required', 'string'],
            'transaction_status' => ['required', 'string'],
            'fraud_status' => ['nullable', 'string'],
            'transaction_id' => ['nullable', 'string'],
        ]);

        $serverKey = config('midtrans.server_key');

        if (! $serverKey) {
            return response()->json(['message' => 'Midtrans is not configured.'], 503);
        }

        $expectedSignature = hash(
            'sha512',
            $notification['order_id'].$notification['status_code'].$notification['gross_amount'].$serverKey,
        );

        if (! hash_equals($expectedSignature, $notification['signature_key'])) {
            return response()->json(['message' => 'Invalid notification signature.'], 403);
        }

        $result = DB::transaction(function () use ($notification) {
            $pembayaran = Pembayaran::with(['tagihan', 'tagihanTahunan'])
                ->where('midtrans_order_id', $notification['order_id'])
                ->lockForUpdate()
                ->first();

            if (! $pembayaran) {
                return 'not_found';
            }

            if ((float) $notification['gross_amount'] !== (float) $pembayaran->jumlah_bayar) {
                return 'amount_mismatch';
            }

            if ($pembayaran->metode !== 'qris') {
                return 'invalid_payment';
            }

            if ($pembayaran->jenis_pembayaran === 'tahunan') {
                $sumPivot = (float) $pembayaran->tagihanTahunan->sum('pivot.nominal_saat_bayar');
                if ($sumPivot !== (float) $pembayaran->jumlah_bayar) {
                    return 'amount_mismatch';
                }
            } elseif ((float) $notification['gross_amount'] !== (float) $pembayaran->tagihan->nominal) {
                return 'invalid_payment';
            }

            if ($pembayaran->status === 'berhasil') {
                return 'ok';
            }

            $transactionStatus = $notification['transaction_status'];

            if (
                $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && ($notification['fraud_status'] ?? null) === 'accept')
            ) {
                $pembayaran->update([
                    'status' => 'berhasil',
                    'waktu_bayar' => now(),
                    'midtrans_transaction_id' => $notification['transaction_id'] ?? null,
                ]);

                if ($pembayaran->jenis_pembayaran === 'tahunan') {
                    foreach ($pembayaran->tagihanTahunan as $tagihan) {
                        if (in_array($tagihan->status, ['belum_bayar', 'terlambat'], true)) {
                            $tagihan->update(['status' => 'lunas']);
                        }
                    }
                } else {
                    $pembayaran->tagihan->update(['status' => 'lunas']);
                }
            } elseif ($pembayaran->status === 'pending' && in_array($transactionStatus, [
                'deny',
                'cancel',
                'expire',
                'failure',
            ], true)) {
                $pembayaran->update([
                    'status' => 'gagal',
                    'midtrans_transaction_id' => $notification['transaction_id'] ?? null,
                ]);
            }

            return 'ok';
        });

        if ($result === 'not_found') {
            return response()->json(['message' => 'Payment order was not found.'], 404);
        }

        if ($result === 'amount_mismatch') {
            return response()->json(['message' => 'Payment amount does not match.'], 422);
        }

        if ($result === 'invalid_payment') {
            return response()->json(['message' => 'Invalid QRIS payment transaction.'], 422);
        }

        return response()->json(['status' => 'ok']);
    }
}
