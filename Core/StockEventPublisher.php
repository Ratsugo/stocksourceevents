<?php

namespace Ratsugo\StockSourceEvents\Core;

use OxidEsales\Eshop\Core\DatabaseProvider;
use OxidEsales\Eshop\Core\Registry;

class StockEventPublisher extends \oxBase
{
    public function publishForArticleId(string $articleId, string $reason = 'unknown'): bool
    {
        $articleId = trim($articleId);
        if ($articleId === '') {
            return false;
        }

        $config = Registry::getConfig();
        $enabled = (bool) $config->getShopConfVar('blStockEventsEnabled', null, 'stocksourceevents');
        if (!$enabled) {
            return false;
        }

        $endpoint = trim((string) $config->getShopConfVar('sStockEventApiUrl', null, 'stocksourceevents'));
        if ($endpoint === '') {
            return false;
        }

        $row = $this->loadArticleRow($articleId);
        if (!is_array($row)) {
            return false;
        }

        $payload = [
            'event_id' => bin2hex(random_bytes(16)),
            'event_type' => 'stock_changed',
            'source_shop' => (string) $config->getShopURL(),
            'occurred_at' => gmdate('c'),
            'reason' => $reason,
            'article' => [
                'id' => (string) ($row['oxid'] ?? ''),
                'artnum' => (string) ($row['oxartnum'] ?? ''),
                'title' => (string) ($row['oxtitle'] ?? ''),
                'parent_id' => (string) ($row['oxparentid'] ?? ''),
                'stock' => (float) ($row['oxstock'] ?? 0),
                'active' => (int) ($row['oxactive'] ?? 0),
            ],
        ];

        return $this->send($endpoint, $payload);
    }

    protected function loadArticleRow(string $articleId): ?array
    {
        $db = DatabaseProvider::getDb(DatabaseProvider::FETCH_MODE_ASSOC);
        $query = 'SELECT oxid, oxartnum, oxtitle, oxparentid, oxstock, oxactive
                  FROM oxarticles
                  WHERE oxid = ?';
        $result = $db->select($query, [$articleId]);
        if (!$result || $result->count() < 1) {
            return null;
        }

        return (array) $result->fields;
    }

    protected function send(string $endpoint, array $payload): bool
    {
        if (!function_exists('curl_init')) {
            return false;
        }

        $config = Registry::getConfig();
        $apiKey = trim((string) $config->getShopConfVar('sStockEventApiKey', null, 'stocksourceevents'));
        $hmacSecret = trim((string) $config->getShopConfVar('sStockEventHmacSecret', null, 'stocksourceevents'));
        $timeout = (int) $config->getShopConfVar('iStockEventTimeout', null, 'stocksourceevents');
        if ($timeout < 2) {
            $timeout = 8;
        }

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json) || $json === '') {
            return false;
        }

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        if ($apiKey !== '') {
            $headers[] = 'Authorization: Bearer ' . $apiKey;
        }
        if ($hmacSecret !== '') {
            $headers[] = 'X-Stock-Signature: sha256=' . hash_hmac('sha256', $json, $hmacSecret);
        }

        $ch = curl_init($endpoint);
        if ($ch === false) {
            return false;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_TIMEOUT => $timeout,
        ]);

        curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $httpCode >= 200 && $httpCode < 300;
    }
}
