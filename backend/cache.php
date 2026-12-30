<?php

declare(strict_types=1);

const CACHE_FILE_GUARD = "<?php http_response_code(404); exit; ?>\n";

function cacheDirectory(): string
{
    $directory = __DIR__ . DIRECTORY_SEPARATOR . 'cache';

    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Cache directory could not be created.');
    }

    return $directory;
}

function cacheGeneration(): string
{
    $path = cacheDirectory() . DIRECTORY_SEPARATOR . 'generation.php';

    if (!is_file($path)) {
        return 'initial';
    }

    $generation = file_get_contents($path);
    if ($generation === false) {
        throw new RuntimeException('Cache generation could not be read.');
    }

    if (!str_starts_with($generation, CACHE_FILE_GUARD)) {
        throw new RuntimeException('Cache generation file is invalid.');
    }

    return substr($generation, strlen(CACHE_FILE_GUARD));
}

function cacheEntryPath(string $key): string
{
    return cacheDirectory() . DIRECTORY_SEPARATOR . hash('sha256', cacheGeneration() . ':' . $key) . '.php';
}

function readCache(string $key): array
{
    $path = cacheEntryPath($key);

    if (!is_file($path)) {
        return ['hit' => false, 'value' => null];
    }

    $cached = file_get_contents($path);
    if ($cached === false) {
        throw new RuntimeException('Cache entry could not be read.');
    }

    if (!str_starts_with($cached, CACHE_FILE_GUARD)) {
        throw new RuntimeException('Cache entry file is invalid.');
    }

    $entry = json_decode(substr($cached, strlen(CACHE_FILE_GUARD)), true);
    if (is_array($entry) && ($entry['expires_at'] ?? 0) > time() && array_key_exists('value', $entry)) {
        return ['hit' => true, 'value' => $entry['value']];
    }

    if (!unlink($path) && is_file($path)) {
        throw new RuntimeException('Expired cache entry could not be removed.');
    }

    return ['hit' => false, 'value' => null];
}

function writeCache(string $key, mixed $value, int $ttl): void
{
    $encoded = json_encode([
        'expires_at' => time() + $ttl,
        'value' => $value,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($encoded === false) {
        throw new RuntimeException('Cache entry could not be encoded.');
    }

    $path = cacheEntryPath($key);
    $temporaryPath = $path . '.' . bin2hex(random_bytes(8)) . '.tmp.php';
    if (file_put_contents($temporaryPath, CACHE_FILE_GUARD . $encoded, LOCK_EX) === false) {
        throw new RuntimeException('Cache entry could not be written.');
    }

    if (!rename($temporaryPath, $path)) {
        unlink($temporaryPath);
        throw new RuntimeException('Cache entry could not be saved.');
    }
}

function rememberCache(string $key, int $ttl, callable $loader)
{
    $cached = readCache($key);
    if ($cached['hit']) {
        return $cached['value'];
    }

    $value = $loader();
    writeCache($key, $value, $ttl);
    return $value;
}

function invalidateCache(): void
{
    $path = cacheDirectory() . DIRECTORY_SEPARATOR . 'generation.php';
    $temporaryPath = $path . '.' . bin2hex(random_bytes(8)) . '.tmp.php';

    if (file_put_contents($temporaryPath, CACHE_FILE_GUARD . bin2hex(random_bytes(16)), LOCK_EX) === false) {
        throw new RuntimeException('Cache invalidation could not be written.');
    }

    if (!rename($temporaryPath, $path)) {
        unlink($temporaryPath);
        throw new RuntimeException('Cache could not be invalidated.');
    }
}
