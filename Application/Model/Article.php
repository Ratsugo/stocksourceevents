<?php

namespace Ratsugo\StockSourceEvents\Application\Model;

use OxidEsales\Eshop\Core\DatabaseProvider;

class Article extends Article_parent
{
    public function save()
    {
        $articleId = (string) $this->getId();
        $previousStock = $articleId !== '' ? $this->getStoredStock($articleId) : null;

        $result = parent::save();
        if (!$result) {
            return $result;
        }

        $newArticleId = (string) $this->getId();
        if ($newArticleId === '') {
            return $result;
        }

        $currentStock = $this->getStoredStock($newArticleId);
        if ($currentStock === null) {
            return $result;
        }

        if ($previousStock === null || abs($previousStock - $currentStock) > 0.00001) {
            $this->publishStockEvent($newArticleId, 'save');
        }

        return $result;
    }

    public function reduceStock($dAmount, $blAllowNegativeStock = false)
    {
        $articleId = (string) $this->getId();
        $previousStock = $articleId !== '' ? $this->getStoredStock($articleId) : null;

        $affected = parent::reduceStock($dAmount, $blAllowNegativeStock);

        if ($articleId !== '') {
            $currentStock = $this->getStoredStock($articleId);
            if ($currentStock !== null && ($previousStock === null || abs($previousStock - $currentStock) > 0.00001)) {
                $this->publishStockEvent($articleId, 'reduce_stock');
            }
        }

        return $affected;
    }

    protected function getStoredStock(string $articleId): ?float
    {
        if ($articleId === '') {
            return null;
        }

        $db = DatabaseProvider::getDb();
        $value = $db->getOne(
            'SELECT oxstock FROM oxarticles WHERE oxid = ?',
            [$articleId]
        );
        if ($value === false || $value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }

    protected function publishStockEvent(string $articleId, string $reason): void
    {
        try {
            /** @var \Ratsugo\StockSourceEvents\Core\StockEventPublisher $publisher */
            $publisher = oxNew(\Ratsugo\StockSourceEvents\Core\StockEventPublisher::class);
            $publisher->publishForArticleId($articleId, $reason);
        } catch (\Throwable $e) {
            // Best effort: event errors must not block checkout/admin save.
        }
    }
}
