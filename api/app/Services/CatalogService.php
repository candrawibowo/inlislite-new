<?php

namespace App\Services;

use App\Models\AcquisitionProposal;
use App\Models\Catalog;
use App\Models\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CatalogService
{
    public function generateControlNumber(): string
    {
        return 'INLIS'.date('YmdHis').str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
    }

    public function generateBibId(): string
    {
        $next = (int) Catalog::max('ID') + 1;
        do {
            $bibId = 'BIB-'.date('Y').'-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $next++;
        } while (Catalog::where('BIBID', $bibId)->exists());

        return $bibId;
    }

    public function generateBarcode(): string
    {
        $next = Collection::max('ID') + 1;
        do {
            $barcode = 'B'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (Collection::where('NomorBarcode', $barcode)->exists());

        return $barcode;
    }

    public function acquireProposal(AcquisitionProposal $proposal, int $copies = 1): array
    {
        if ($proposal->Status === AcquisitionProposal::STATUS_ACQUIRED) {
            throw new RuntimeException('PROPOSAL_ALREADY_ACQUIRED:Usulan ini sudah diproses menjadi akuisisi.');
        }

        return DB::transaction(function () use ($proposal, $copies) {
            $attrs = [
                'ControlNumber' => $this->generateControlNumber(),
                'BIBID' => $this->generateBibId(),
                'Title' => $proposal->Title,
                'Author' => $proposal->Author,
                'Publisher' => $proposal->Publisher,
                'PublishYear' => $proposal->PublishYear,
                'ISBN' => $proposal->ISBN,
                'WorkflowStatus' => Catalog::STATUS_DRAFT,
                'IsOPAC' => false,
            ];
            $attrs['MarcTags'] = Catalog::buildDefaultMarcTags($attrs);

            $catalog = Catalog::create($attrs);

            $createdCollections = [];
            $count = max(1, min($copies, 20));
            for ($i = 0; $i < $count; $i++) {
                $barcode = $this->generateBarcode();
                $createdCollections[] = Collection::create([
                    'NomorBarcode' => $barcode,
                    'NoInduk' => 'IND-'.date('Y').'-'.substr($barcode, 1),
                    'Title' => $catalog->Title,
                    'Author' => $catalog->Author,
                    'CallNumber' => $catalog->CallNumber ?? 'DRAFT',
                    'Catalog_id' => $catalog->ID,
                    'Status_id' => Collection::STATUS_AVAILABLE,
                    'LoanDurationDays' => 7,
                ]);
            }

            $proposal->update([
                'Status' => AcquisitionProposal::STATUS_ACQUIRED,
                'Catalog_id' => $catalog->ID,
            ]);

            return [
                'proposal' => $proposal,
                'catalog' => $catalog,
                'collections' => $createdCollections,
            ];
        });
    }

    public function publishCatalog(Catalog $catalog): Catalog
    {
        if (empty(trim((string) $catalog->Title)) || empty(trim((string) $catalog->CallNumber))) {
            throw new RuntimeException('INCOMPLETE_METADATA:Judul dan Call Number wajib diisi sebelum publish ke Siap Layan.');
        }

        return DB::transaction(function () use ($catalog) {
            $catalog->update([
                'WorkflowStatus' => Catalog::STATUS_READY,
                'IsOPAC' => true,
            ]);

            Collection::where('Catalog_id', $catalog->ID)->update([
                'Title' => $catalog->Title,
                'Author' => $catalog->Author,
                'CallNumber' => $catalog->CallNumber,
                'QuarantinedAt' => null,
            ]);

            return $catalog->fresh(['collections', 'digitalFiles']);
        });
    }

    public function batchAction(string $action, array $ids): int
    {
        return DB::transaction(function () use ($action, $ids) {
            $catalogs = Catalog::whereIn('ID', $ids)->get();
            $affected = 0;

            foreach ($catalogs as $catalog) {
                match ($action) {
                    'send_to_cataloging' => $catalog->update([
                        'WorkflowStatus' => Catalog::STATUS_CATALOGING,
                    ]),
                    'opac_show' => (function () use ($catalog, &$affected) {
                        if ($catalog->WorkflowStatus !== Catalog::STATUS_QUARANTINE) {
                            $catalog->update(['IsOPAC' => true]);
                            $affected++;
                        }
                    })(),
                    'opac_hide' => (function () use ($catalog, &$affected) {
                        $catalog->update(['IsOPAC' => false]);
                        $affected++;
                    })(),
                    'quarantine' => (function () use ($catalog) {
                        $catalog->update([
                            'WorkflowStatus' => Catalog::STATUS_QUARANTINE,
                            'IsOPAC' => false,
                        ]);
                        Collection::where('Catalog_id', $catalog->ID)->update(['QuarantinedAt' => now()]);
                    })(),
                    'restore' => (function () use ($catalog) {
                        $catalog->update([
                            'WorkflowStatus' => Catalog::STATUS_CATALOGING,
                        ]);
                        Collection::where('Catalog_id', $catalog->ID)->update(['QuarantinedAt' => null]);
                    })(),
                    'delete_permanent' => (function () use ($catalog, &$affected) {
                        if ($catalog->WorkflowStatus !== Catalog::STATUS_QUARANTINE) {
                            return;
                        }
                        Collection::where('Catalog_id', $catalog->ID)->delete();
                        $catalog->digitalFiles()->delete();
                        $catalog->delete();
                        $affected++;
                    })(),
                    'publish' => (function () use ($catalog, &$affected) {
                        if (! empty($catalog->CallNumber)) {
                            $catalog->update([
                                'WorkflowStatus' => Catalog::STATUS_READY,
                                'IsOPAC' => true,
                            ]);
                            $affected++;
                        }
                    })(),
                    default => throw new RuntimeException("INVALID_ACTION:Aksi {$action} tidak dikenali."),
                };
                if (! in_array($action, ['opac_show', 'opac_hide', 'delete_permanent', 'publish'], true)) {
                    $affected++;
                }
            }

            return $affected;
        });
    }

    public function suggestAuthority(string $query): array
    {
        $dictionary = [
            ['subject' => 'Ilmu Komputer & Pemrograman', 'dewey' => '005.1', 'sample_call' => '005.1'],
            ['subject' => 'Basis Data & Arsitektur Data', 'dewey' => '005.74', 'sample_call' => '005.74'],
            ['subject' => 'Ilmu Perpustakaan & Informasi', 'dewey' => '020', 'sample_call' => '020'],
            ['subject' => 'Perpustakaan Digital & Metadata', 'dewey' => '025.04', 'sample_call' => '025.04'],
            ['subject' => 'Manajemen & Bisnis', 'dewey' => '658', 'sample_call' => '658'],
            ['subject' => 'Sastra Indonesia', 'dewey' => '899.2213', 'sample_call' => '899.2213'],
            ['subject' => 'Sejarah Indonesia', 'dewey' => '959.8', 'sample_call' => '959.8'],
        ];

        $q = mb_strtolower(trim($query));
        if ($q === '') {
            return $dictionary;
        }

        return array_values(array_filter(
            $dictionary,
            fn (array $item) => str_contains(mb_strtolower($item['subject']), $q)
                || str_contains(mb_strtolower($item['dewey']), $q)
        ));
    }
}
