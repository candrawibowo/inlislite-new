<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class CheckLegacyInlisDb extends Command
{
    protected $signature = 'inlis:check-legacy-db';
    protected $description = 'Cek koneksi dan ketersediaan tabel inti pada database MySQL inlislite3 legacy';

    public function handle(): int
    {
        $config = config('database.connections.inlislite_legacy');
        $this->info('Memeriksa koneksi MySQL legacy: '.($config['host'] ?? '').':'.($config['port'] ?? '').'/'.($config['database'] ?? ''));

        try {
            DB::connection('inlislite_legacy')->getPdo();
        } catch (Throwable $e) {
            $this->error('Gagal terhubung ke MySQL legacy: '.$e->getMessage());

            return self::FAILURE;
        }

        $tables = ['users', 'members', 'collections', 'catalogs', 'collectionloans', 'collectionloanitems', 'pelanggaran', 'bacaditempat'];
        $rows = [];
        foreach ($tables as $table) {
            try {
                $count = DB::connection('inlislite_legacy')->table($table)->count();
                $rows[] = [$table, 'OK', (string) $count];
            } catch (Throwable) {
                $rows[] = [$table, 'MISSING', '-'];
            }
        }

        $this->table(['Tabel Legacy', 'Status', 'Jumlah Baris'], $rows);

        return self::SUCCESS;
    }
}
