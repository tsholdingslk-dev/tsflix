<?php
/**
 * Currency Service for TSFlix
 * Fetches and caches the USD to LKR exchange rate.
 */

class CurrencyService {
    private static $cacheFile = __DIR__ . '/../cache/currency_rate.json';
    private static $cacheDuration = 86400; // 24 hours in seconds
    private static $defaultRate = 300.00; // Fallback rate

    /**
     * Get the latest USD to LKR conversion rate.
     * Uses caching to minimize API hits.
     */
    public static function getExchangeRate() {
        // 1. Try to load from cache
        if (file_exists(self::$cacheFile)) {
            $cacheData = json_decode(file_get_contents(self::$cacheFile), true);
            $currentTime = time();

            if ($cacheData && isset($cacheData['rate']) && isset($cacheData['expiry'])) {
                if ($currentTime < $cacheData['expiry']) {
                    return floatval($cacheData['rate']);
                }
            }
        }

        // 2. Cache expired or not found - fetch from API
        try {
            $newRate = self::fetchFromApi();
            if ($newRate > 0) {
                self::updateCache($newRate);
                return $newRate;
            }
        } catch (Exception $e) {
            // Log error in production if needed
            error_log("Currency API Error: " . $e->getMessage());
        }

        // 3. Fallback to last known good rate if cache exists, otherwise default
        if (file_exists(self::$cacheFile)) {
            $cacheData = json_decode(file_get_contents(self::$cacheFile), true);
            if ($cacheData && isset($cacheData['rate'])) {
                return floatval($cacheData['rate']);
            }
        }

        return self::$defaultRate;
    }

    /**
     * Fetch the daily rate from the API.
     */
    private static function fetchFromApi() {
        if (!defined('CURRENCY_API_URL')) {
            throw new Exception("CURRENCY_API_URL not defined in config.php");
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, CURRENCY_API_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For local XAMPP environments
        
        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status === 200) {
            $data = json_decode($response, true);
            if ($data && isset($data['rates']['LKR'])) {
                return floatval($data['rates']['LKR']);
            }
        }

        throw new Exception("Failed to fetch rates from API (HTTP $status)");
    }

    /**
     * Update the local cache file.
     */
    private static function updateCache($rate) {
        $cacheData = [
            'rate' => $rate,
            'expiry' => time() + self::$cacheDuration,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        file_put_contents(self::$cacheFile, json_encode($cacheData));
    }
}
?>
