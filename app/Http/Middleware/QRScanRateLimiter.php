<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class QRScanRateLimiter
{
    /**
     * Handle an incoming request untuk QR Scanner
     * 
     * Rate limiting: 
     * - Max 30 scan per menit per IP
     * - Max 5 scan untuk ID pelanggan yang sama dalam 2 menit
     * 
     * Mencegah abuse/spam scanning
     */
    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();
        $idPelanggan = trim((string) $request->input('id_pelanggan', ''));

        try {
            $cache = Cache::store('file');

            // Rate limit per IP: Max 60 request per menit
            $ipKey = 'qr_scan_ip_' . sha1((string) $ip);
            $ipCount = (int) $cache->get($ipKey, 0);

            if ($ipCount >= 60) {
                Log::warning('QR Scanner rate limit exceeded', [
                    'ip' => $ip,
                    'id_pelanggan' => $idPelanggan,
                    'count' => $ipCount,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Terlalu banyak permintaan. Silakan tunggu beberapa saat.',
                ], 429);
            }

            $cache->put($ipKey, $ipCount + 1, now()->addMinute());

            // Rate limit per pelanggan: Max 15 scan dalam 2 menit
            if ($idPelanggan !== '') {
                $pelangganKey = 'qr_scan_pelanggan_' . sha1(mb_strtolower($idPelanggan));
                $pelangganCount = (int) $cache->get($pelangganKey, 0);

                if ($pelangganCount >= 15) {
                    Log::warning('QR Scanner pelanggan rate limit exceeded', [
                        'ip' => $ip,
                        'id_pelanggan' => $idPelanggan,
                        'count' => $pelangganCount,
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'QR code pelanggan ini terlalu sering di-scan. Silakan tunggu sebentar.',
                    ], 429);
                }

                $cache->put($pelangganKey, $pelangganCount + 1, now()->addMinutes(2));
            }
        } catch (\Throwable $e) {
            // Jangan blokir proses scan jika penyimpanan cache bermasalah
            Log::warning('QR Scanner rate limiter cache unavailable: ' . $e->getMessage());
        }
        
        return $next($request);
    }
}
