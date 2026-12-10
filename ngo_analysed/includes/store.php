<?php
/*
 * store.php  -  reads and writes the demo data file  data/store.json  (demo mode only).
 *
 *   storeLoad()   -> returns all data as an array (creates the file the first time)
 *   storeSave()   -> writes the array back to the file
 *   storeReset()  -> deletes the file, so the sample data is created again
 */
require_once __DIR__ . '/seed_data.php';

function storePath(): string
{
    return dirname(__DIR__) . '/data/store.json';
}

function storeSave(array $data): void
{
    $file = storePath();
    $dir  = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (@file_put_contents($file, $json, LOCK_EX) === false) {
        die('The folder "data" must be writable so the demo can save notes and reports.');
    }
}

function storeLoad(): array
{
    $file = storePath();
    if (is_file($file)) {
        $data = json_decode((string)file_get_contents($file), true);
        if (is_array($data)) {
            return $data;
        }
    }
    $data = seedData();          // first run (or a broken file): start from the sample data
    storeSave($data);
    return $data;
}

function storeReset(): void
{
    if (is_file(storePath())) {
        @unlink(storePath());
    }
}
