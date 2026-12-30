<?php

declare(strict_types=1);

function savingValidation(array $input): array
{
    $errors = [];

    if (!in_array($input['type'] ?? null, ['setor', 'tarik'], true)) {
        $errors['type'] = 'Tipe harus "setor" atau "tarik".';
    }

    $jumlah = $input['amount'] ?? null;
    if (!is_numeric($jumlah) || (int) $jumlah <= 0 || (float) $jumlah !== (float) (int) $jumlah) {
        $errors['jumlah'] = 'Jumlah harus berupa angka bulat lebih dari 0.';
    }

    $keterangan = is_string($input['description'] ?? null) ? trim($input['description']) : '';
    if ($keterangan === '') {
        $errors['description'] = 'Keterangan wajib diisi.';
    } elseif (mb_strlen($keterangan) > 150) {
        $errors['description'] = 'Keterangan maksimal 150 karakter.';
    }

    $tanggal = is_string($input['date'] ?? null) ? $input['date'] : '';
    $date = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$date || $date->format('Y-m-d') !== $tanggal) {
        $errors['date'] = 'Tanggal harus berformat YYYY-MM-DD.';
    }

    return $errors;
}

function clearInput(array $input): array
{
    return [
        'type'       => $input['type'],
        'amount'     => (int) $input['amount'],
        'description' => trim($input['description']),
        'date'    => $input['date'],
    ];
}
