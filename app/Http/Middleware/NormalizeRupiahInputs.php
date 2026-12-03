<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeRupiahInputs
{
    /**
     * Daftar field nominal uang yang dinormalisasi dari format "Rp. 5.000.000" menjadi angka murni "5000000".
     *
     * @var array<int, string>
     */
    private const MONEY_FIELDS = [
        'honor_harian',
        'nominal_honor',
        'nominal_default',
        'nominal_per_sesi',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $updates = [];

        foreach (self::MONEY_FIELDS as $field) {
            if (! $request->has($field)) {
                continue;
            }

            $raw = $request->input($field);
            if (! is_string($raw)) {
                continue;
            }

            $trimmed = trim($raw);
            if ($trimmed === '') {
                continue;
            }

            // Hanya normalisasi jika mengandung prefix "Rp" atau pemisah ribuan titik (misal "Rp. 5.000.000" / "50.000")
            if (preg_match('/^rp\.?\s*[\d\.]+$/i', $trimmed) || preg_match('/^\d{1,3}(\.\d{3})+$/', $trimmed)) {
                $digits = preg_replace('/\D+/', '', $trimmed);
                if ($digits !== null && $digits !== '') {
                    $updates[$field] = ltrim($digits, '0') === '' ? '0' : ltrim($digits, '0');
                }
            }
        }

        if ($updates !== []) {
            $request->merge($updates);
        }

        return $next($request);
    }
}
