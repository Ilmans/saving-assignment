<?php


function readAllSavings()
{

    $type = in_array($t = queryParam('type'), ['setor', 'tarik'], true) ? $t : null;
    $search = queryParam('search');
    success(getAllSavings($search, $type));
}

function saveMoney(): never
{
    $input = readJson();

    if ($errors = savingValidation($input)) {
        fail('Data tidak valid.', 422, $errors);
    }
    $id = createSaving(clearInput($input));
    success(findSaving($id), 'Transaksi berhasil ditambahkan.', 201);
}

function deleteSaving($id)
{


    if (!is_array($data = findSaving($id))) {
        fail('Data tidak ditemukan.', 404);
    }
    deleteDataSaving($id);
    success(null, 'Transaksi berhasil dihapus.');
}
