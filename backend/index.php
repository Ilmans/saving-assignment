<?php

declare(strict_types=1);


require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/queries.php';
require __DIR__ . '/services.php';
require __DIR__ . '/validation.php';

$config = require __DIR__ .  "/config.php";

applyCors($config['cors_origin']);

$method = $_SERVER['REQUEST_METHOD'];
$path = requestPath();

try {
    if ($path === "/api/savings") {
        match ($method) {
            'GET' => readAllSavings(),
            'POST' => saveMoney()
        };
    }

    if (preg_match('#^/api/saving/(\d+)$#', $path, $m)) {
        $id = (int) $m[1];

        match ($method) {
            'DELETE' => deleteSaving($id),
            default  => fail('Method tidak diizinkan.', 405),
        };
    }
} catch (\Throwable $th) {
    throw $th;
}
