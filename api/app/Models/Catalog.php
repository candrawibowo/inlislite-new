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
        if (! empty($attrs['DeweyNo'])) {
            $tags[] = ['tag' => '082', 'ind1' => '0', 'ind2' => '4', 'value' => '$a '.$attrs['DeweyNo']];
        }
        if (! empty($attrs['Author'])) {
            $tags[] = ['tag' => '100', 'ind1' => '1', 'ind2' => ' ', 'value' => '$a '.$attrs['Author']];
        }
        $tags[] = ['tag' => '245', 'ind1' => '1', 'ind2' => '0', 'value' => '$a '.($attrs['Title'] ?? '')];
        if (! empty($attrs['Publisher']) || ! empty($attrs['PublishYear'])) {
            $loc = $attrs['PublishLocation'] ?? 'Jakarta';
            $pub = $attrs['Publisher'] ?? '-';
            $year = $attrs['PublishYear'] ?? date('Y');
            $tags[] = ['tag' => '260', 'ind1' => ' ', 'ind2' => ' ', 'value' => "\$a {$loc} : \$b {$pub}, \$c {$year}."];
        }
        if (! empty($attrs['Subject'])) {
            $tags[] = ['tag' => '650', 'ind1' => ' ', 'ind2' => '4', 'value' => '$a '.$attrs['Subject']];
        }

        return $tags;
    }
}
