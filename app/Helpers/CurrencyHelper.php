<?php

namespace App\Helpers;

use App\Services\FirebaseService;
use Illuminate\Support\Facades\Cache;

/**
 * Currency utilities — the single server-side source of truth for the store
 * currency and price formatting. Replaces the old global helpers.php functions
 * (app_currency() / formatPrice()).
 *
 *   CurrencyHelper::activeCurrency()            → active currency array
 *   CurrencyHelper::formatPrice($amount, $c)  → formatted price string
 */
class CurrencyHelper
{
    /**
     * The active store currency — read ONCE from Firestore and cached, so no
     * page/blade has to fetch it itself. Shape:
     *   ['symbol' => '$', 'decimal_degits' => 2, 'symbolAtRight' => false, 'code' => 'USD']
     */
    public static function activeCurrency(): array
    {
        $default = ['symbol' => '$', 'decimal_degits' => 2, 'symbolAtRight' => false, 'code' => ''];

        return Cache::remember('app_active_currency', 3600, function () use ($default) {
            try {
                $rows = app(FirebaseService::class)->query('currencies', [['isActive', 'EQUAL', true]], 1);
                $c = $rows[0] ?? null;
                if ($c) {
                    return [
                        'symbol'         => $c['symbol'] ?? $default['symbol'],
                        'decimal_degits' => (int) ($c['decimal_degits'] ?? $default['decimal_degits']),
                        'symbolAtRight'  => filter_var($c['symbolAtRight'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        'code'           => $c['code'] ?? '',
                    ];
                }
            } catch (\Throwable $e) {
                // fall through to default
            }

            return $default;
        });
    }

    /**
     * Format an amount with the active currency (symbol position + decimals all
     * come from settings). Pass an explicit $currency (e.g. an order's stored
     * currencyData) to override the active one; an empty/absent value falls back
     * to self::activeCurrency(). Returns a clean string like "$78.40" or "78.40 kr".
     */
    public static function formatPrice($amount, ?array $currency = null): string
    {
        $c = (!empty($currency) && !empty($currency['symbol'])) ? $currency : self::activeCurrency();

        $symbol        = $c['symbol'] ?? '';
        $decimals      = (int) ($c['decimal_degits'] ?? 2);
        $symbolAtRight = filter_var($c['symbolAtRight'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $formatted = number_format((float) $amount, $decimals);

        return $symbolAtRight ? $formatted . $symbol : $symbol . $formatted;
    }
}
