<?php

require_once __DIR__ . '/cache.php';

function getAllSavings($search = null, $type = null)
{
    $cacheKey = 'savings:list:' . hash('sha256', json_encode([$search, $type], JSON_THROW_ON_ERROR));
    $cachedSavings = readCache($cacheKey);

    if ($cachedSavings['hit']) {
        return $cachedSavings['value'];
    } else {
        $where = [];
        $params = [];

        if ($search !== null) {
            $where[] = 'description LIKE :search';
            $params['search'] = "%{$search}%";
        }

        if ($type !== null) {
            $where[] = 'type = :type';
            $params['type'] = $type;
        }

        $sql = 'SELECT id, type, amount, description, date FROM savings'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY date DESC, id DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $savings = $stmt->fetchAll();

        writeCache($cacheKey, $savings, 30);
        return $savings;
    }
}

function createSaving(array $data): int
{
    $stmt = db()->prepare(
        'INSERT INTO savings (type, amount, description, date)
         VALUES (:type, :amount, :description, :date)'
    );
    $stmt->execute($data);
    invalidateCache();
    return (int) db()->lastInsertId();
}

function findSaving(int $id)
{
    return rememberCache('savings:item:' . $id, 30, static function () use ($id) {
        $stmt = db()->prepare('SELECT id, type, amount, description, date FROM savings WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    });
}

function deleteDataSaving(int $id): void
{
    $stmt = db()->prepare('DELETE FROM savings WHERE id = :id');
    $stmt->execute(['id' => $id]);
    invalidateCache();
}
