<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Catalog extends Model
{
    public const STATUS_DRAFT = 'AKUISISI_DRAFT';
    public const STATUS_CATALOGING = 'KATALOGISASI';
    public const STATUS_READY = 'SIAP_LAYAN';
    public const STATUS_QUARANTINE = 'KARANTINA';

    public const WORKSHEET_OPTIONS = [
        [
            'id' => 1,
            'label' => 'Monograf (Buku, dll)',
            'short_label' => 'Monograf',
            'is_serial' => false,
        ],
        [
            'id' => 2,
            'label' => 'Terbitan Berkala (Surat kabar, Majalah, dll)',
            'short_label' => 'Terbitan Berkala',
            'is_serial' => true,
        ],
        [
            'id' => 3,
            'label' => 'Laporan Magang (Karya Akademik)',
            'short_label' => 'Laporan Magang',
            'is_serial' => false,
        ],
        [
            'id' => 4,
            'label' => 'Skripsi (Karya Akademik S1)',
            'short_label' => 'Skripsi',
            'is_serial' => false,
        ],
        [
            'id' => 5,
            'label' => 'Tesis (Karya Akademik S2)',
            'short_label' => 'Tesis',
            'is_serial' => false,
        ],
        [
            'id' => 6,
            'label' => 'Disertasi (Karya Akademik S3)',
            'short_label' => 'Disertasi',
            'is_serial' => false,
        ],
    ];

    public const WORKSHEET_MAP = [
        1 => 'Monograf (Buku, dll)',
        2 => 'Terbitan Berkala (Surat kabar, Majalah, dll)',
        3 => 'Laporan Magang (Karya Akademik)',
        4 => 'Skripsi (Karya Akademik S1)',
        5 => 'Tesis (Karya Akademik S2)',
        6 => 'Disertasi (Karya Akademik S3)',
    ];

    public static function resolveWorksheetId(int|string|null $value): int
    {
        if (is_int($value)) {
            return array_key_exists($value, self::WORKSHEET_MAP) ? $value : 1;
        }

        if ($value === null) {
            return 1;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return 1;
        }

        if (ctype_digit($trimmed)) {
            $id = (int) $trimmed;

            return array_key_exists($id, self::WORKSHEET_MAP) ? $id : 1;
        }

        $normalized = mb_strtolower($trimmed);

        foreach (self::WORKSHEET_OPTIONS as $option) {
            if (
                $normalized === mb_strtolower($option['label'])
                || $normalized === mb_strtolower($option['short_label'])
            ) {
                return $option['id'];
            }
        }

        return match (true) {
            str_starts_with($normalized, 'monograf') => 1,
            str_starts_with($normalized, 'terbitan berkala'), str_starts_with($normalized, 'serial') => 2,
            str_starts_with($normalized, 'laporan magang') => 3,
            str_starts_with($normalized, 'skripsi') => 4,
            str_starts_with($normalized, 'tesis') => 5,
            str_starts_with($normalized, 'disertasi') => 6,
            default => 1,
        };
    }

    public function getWorksheetLabelAttribute(): string
    {
        return self::WORKSHEET_MAP[(int) ($this->Worksheet_id ?: 1)] ?? self::WORKSHEET_MAP[1];
    }

    protected $table = 'catalogs';
    protected $primaryKey = 'ID';

    public const CREATED_AT = 'CreateDate';
    public const UPDATED_AT = 'UpdateDate';

    protected $fillable = [
        'ControlNumber',
        'BIBID',
        'Title',
        'TitlePrefix',
        'SubTitle',
        'ResponsibilityStatement',
        'FormerTitle',
        'Author',
        'AuthorType',
        'AdditionalAuthor',
        'AdditionalAuthorType',
        'Publisher',
        'PublishLocation',
        'PublishYear',
        'CurrentFrequency',
        'FormerFrequency',
        'PhysicalPages',
        'IllustrationInfo',
        'Dimensions',
        'AccompanyingMaterial',
        'ISBN',
        'ISSN',
        'Subject',
        'SubjectType',
        'DeweyNo',
        'CallNumber',
        'NoteType',
        'Notes',
        'OnlineLocation',
        'Worksheet_id',
        'WorkflowStatus',
        'IsOPAC',
        'CoverURL',
        'MarcTags',
    ];

    protected $casts = [
        'Worksheet_id' => 'integer',
        'IsOPAC' => 'boolean',
        'MarcTags' => 'array',
    ];

    public function collections(): HasMany
    {
        return $this->hasMany(Collection::class, 'Catalog_id', 'ID');
    }

    public function digitalFiles(): HasMany
    {
        return $this->hasMany(CatalogFile::class, 'Catalog_id', 'ID');
    }

    public static function buildDefaultMarcTags(array $attrs): array
    {
        $tags = [];
        if (! empty($attrs['ISBN'])) {
            $tags[] = ['tag' => '020', 'ind1' => ' ', 'ind2' => ' ', 'value' => '$a '.$attrs['ISBN']];
        }
        if (! empty($attrs['ISSN'])) {
            $tags[] = ['tag' => '022', 'ind1' => ' ', 'ind2' => ' ', 'value' => '$a '.$attrs['ISSN']];
        }
        if (! empty($attrs['DeweyNo'])) {
            $tags[] = ['tag' => '082', 'ind1' => '0', 'ind2' => '4', 'value' => '$a '.$attrs['DeweyNo']];
        }
        if (! empty($attrs['Author'])) {
            $tags[] = ['tag' => '100', 'ind1' => '1', 'ind2' => ' ', 'value' => '$a '.$attrs['Author']];
        }

        $titleParts = ['$a '.($attrs['Title'] ?? '')];
        if (! empty($attrs['SubTitle'])) {
            $titleParts[] = '$b '.$attrs['SubTitle'];
        }
        if (! empty($attrs['ResponsibilityStatement'])) {
            $titleParts[] = '$c '.$attrs['ResponsibilityStatement'];
        }
        $tags[] = ['tag' => '245', 'ind1' => '1', 'ind2' => '0', 'value' => implode(' ', $titleParts)];

        $pubParts = [];
        if (! empty($attrs['PublishLocation'])) {
            $pubParts[] = '$a '.$attrs['PublishLocation'];
        }
        if (! empty($attrs['Publisher'])) {
            $pubParts[] = '$b '.$attrs['Publisher'];
        }
        if (! empty($attrs['PublishYear'])) {
            $pubParts[] = '$c '.$attrs['PublishYear'];
        }
        if (! empty($pubParts)) {
            $tags[] = ['tag' => '260', 'ind1' => ' ', 'ind2' => ' ', 'value' => implode(' ', $pubParts)];
        }

        $physParts = [];
        if (! empty($attrs['PhysicalPages'])) {
            $physParts[] = '$a '.$attrs['PhysicalPages'];
        }
        if (! empty($attrs['IllustrationInfo'])) {
            $physParts[] = '$b '.$attrs['IllustrationInfo'];
        }
        if (! empty($attrs['Dimensions'])) {
            $physParts[] = '$c '.$attrs['Dimensions'];
        }
        if (! empty($attrs['AccompanyingMaterial'])) {
            $physParts[] = '$e '.$attrs['AccompanyingMaterial'];
        }
        if (! empty($physParts)) {
            $tags[] = ['tag' => '300', 'ind1' => ' ', 'ind2' => ' ', 'value' => implode(' ', $physParts)];
        }

        if (! empty($attrs['Notes'])) {
            $noteType = strtolower((string) ($attrs['NoteType'] ?? ''));
            $noteTag = (str_contains($noteType, 'ringkas') || str_contains($noteType, 'abstrak')) ? '520' : '500';
            $tags[] = ['tag' => $noteTag, 'ind1' => ' ', 'ind2' => ' ', 'value' => '$a '.$attrs['Notes']];
        }

        if (! empty($attrs['Subject'])) {
            $tags[] = ['tag' => '650', 'ind1' => ' ', 'ind2' => '4', 'value' => '$a '.$attrs['Subject']];
        }

        if (! empty($attrs['OnlineLocation'])) {
            $tags[] = ['tag' => '856', 'ind1' => '4', 'ind2' => '0', 'value' => '$u '.$attrs['OnlineLocation']];
        }

        return $tags;
    }
}
