<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LokasiGeocodingController extends Controller
{
    /**
     * Search Indonesian addresses through Nominatim.
     *
     * Requests are cached and globally limited to one uncached request per
     * second for this application, in line with the public Nominatim policy.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:200'],
        ], [
            'q.required' => 'Masukkan nama tempat atau alamat yang ingin dicari.',
            'q.min' => 'Masukkan minimal 3 karakter untuk mencari alamat.',
            'q.max' => 'Pencarian alamat maksimal 200 karakter.',
        ]);

        $query = trim($validated['q']);
        $cacheKey = 'geocoding.nominatim.'.sha1(Str::lower($query));
        $cached = Cache::get($cacheKey);

        if ($cached !== null) {
            return response()->json(['results' => $cached, 'cached' => true]);
        }

        // This is a single application-wide key, not a per-user key. It keeps
        // simultaneous admins from exceeding the public service rate limit.
        $rateLimitKey = 'nominatim-global:'.sha1((string) config('app.url'));

        if (RateLimiter::tooManyAttempts($rateLimitKey, 1)) {
            $wait = max(1, RateLimiter::availableIn($rateLimitKey));

            return response()->json([
                'message' => "Pencarian alamat sedang dibatasi. Coba lagi dalam {$wait} detik.",
            ], 429)->header('Retry-After', (string) $wait);
        }

        RateLimiter::hit($rateLimitKey, 1);

        try {
            $response = Http::acceptJson()
                ->withUserAgent(sprintf(
                    '%s/1.0 (%s)',
                    Str::slug((string) config('app.name', 'Enamul Energy'), '-'),
                    (string) config('app.url')
                ))
                ->withHeaders(['Accept-Language' => 'id'])
                ->timeout(12)
                ->get(config('services.openstreetmap.nominatim_search_url'), [
                    'format' => 'jsonv2',
                    'q' => $query,
                    'countrycodes' => 'id',
                    'limit' => 5,
                    'addressdetails' => 1,
                ]);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Layanan pencarian alamat tidak dapat dihubungi. Anda tetap bisa memilih titik pada peta atau memakai GPS.',
            ], 502);
        }

        if (! $response->successful()) {
            return response()->json([
                'message' => 'Layanan pencarian alamat sedang tidak tersedia. Silakan coba kembali atau pilih titik pada peta.',
            ], 502);
        }

        $results = collect($response->json())
            ->map(function (array $item): array {
                return [
                    'lat' => $item['lat'] ?? null,
                    'lon' => $item['lon'] ?? null,
                    'display_name' => $item['display_name'] ?? 'Lokasi tanpa nama',
                ];
            })
            ->filter(function (array $item): bool {
                return is_numeric($item['lat'])
                    && is_numeric($item['lon'])
                    && (float) $item['lat'] >= -90
                    && (float) $item['lat'] <= 90
                    && (float) $item['lon'] >= -180
                    && (float) $item['lon'] <= 180;
            })
            ->values()
            ->all();

        // Cache empty search results too, so repeating a miss does not call
        // the public geocoder again immediately.
        Cache::put($cacheKey, $results, now()->addDays(7));

        return response()->json(['results' => $results, 'cached' => false]);
    }
}
