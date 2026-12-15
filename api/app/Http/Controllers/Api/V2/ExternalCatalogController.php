<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Catalog;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ExternalCatalogController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $source = (string) $request->query('source', 'openlibrary');
        $query = trim((string) $request->query('query', ''));

        if ($query === '') {
            return ApiResponse::error('EMPTY_QUERY', 'Masukkan ISBN atau kata kunci judul untuk mencari katalog eksternal.', 422);
        }

        if (! in_array($source, ['openlibrary', 'loc_sru', 'google_books'], true)) {
            return ApiResponse::error('INVALID_SOURCE', 'Sumber katalog eksternal tidak valid.', 422);
        }

        try {
            $items = match ($source) {
                'loc_sru' => $this->searchLocSru($query),
                'google_books' => $this->searchGoogleBooks($query),
                default => $this->searchOpenLibrary($query),
            };
        } catch (\Throwable $e) {
            return ApiResponse::error('EXTERNAL_FETCH_FAILED', 'Gagal menghubungi server katalog eksternal: '.$e->getMessage(), 502);
        }

        return ApiResponse::success([
            'source' => $source,
            'query' => $query,
            'items' => $items,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:500'],
            'sub_title' => ['nullable', 'string', 'max:500'],
            'author' => ['nullable', 'string', 'max:300'],
            'publisher' => ['nullable', 'string', 'max:300'],
            'publish_location' => ['nullable', 'string', 'max:200'],
            'publish_year' => ['nullable', 'string', 'max:20'],
            'isbn' => ['nullable', 'string', 'max:64'],
            'issn' => ['nullable', 'string', 'max:64'],
            'subject' => ['nullable', 'string', 'max:300'],
            'dewey_no' => ['nullable', 'string', 'max:64'],
            'call_number' => ['nullable', 'string', 'max:100'],
            'physical_pages' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'cover_url' => ['nullable', 'string', 'max:500'],
            'worksheet_id' => ['nullable', 'integer'],
            'marc_tags' => ['nullable', 'array'],
        ]);

        $bibid = 'INLIS-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        $controlNo = 'EXT-'.now()->format('YmdHis').'-'.random_int(100, 999);

        $attrs = [
            'ControlNumber' => $controlNo,
            'BIBID' => $bibid,
            'Title' => $data['title'],
            'SubTitle' => $data['sub_title'] ?? null,
            'Author' => $data['author'] ?? null,
            'Publisher' => $data['publisher'] ?? null,
            'PublishLocation' => $data['publish_location'] ?? null,
            'PublishYear' => $data['publish_year'] ?? null,
            'ISBN' => $data['isbn'] ?? null,
            'ISSN' => $data['issn'] ?? null,
            'Subject' => $data['subject'] ?? null,
            'DeweyNo' => $data['dewey_no'] ?? null,
            'CallNumber' => $data['call_number'] ?? ($data['dewey_no'] ?? null),
            'PhysicalPages' => $data['physical_pages'] ?? null,
            'Notes' => $data['notes'] ?? null,
            'CoverURL' => $data['cover_url'] ?? null,
            'Worksheet_id' => $data['worksheet_id'] ?? 1,
            'WorkflowStatus' => Catalog::STATUS_CATALOGING,
            'IsOPAC' => false,
        ];

        $marcTags = ! empty($data['marc_tags']) && is_array($data['marc_tags'])
            ? $data['marc_tags']
            : Catalog::buildDefaultMarcTags($attrs);

        $attrs['MarcTags'] = $marcTags;

        $catalog = Catalog::create($attrs);

        return ApiResponse::success([
            'id' => $catalog->ID,
            'bibid' => $catalog->BIBID,
            'title' => $catalog->Title,
        ], 'Katalog eksternal berhasil disalin ke antrean katalogisasi', 201);
    }

    private function isIsbn(string $query): bool
    {
        $clean = preg_replace('/[\s-]+/', '', $query);

        return (bool) preg_match('/^(97[89])?\d{9}[\dXx]$/', (string) $clean);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function searchOpenLibrary(string $query): array
    {
        if ($this->isIsbn($query)) {
            $isbn = preg_replace('/[\s-]+/', '', $query);
            $resp = Http::timeout(10)->get('https://openlibrary.org/api/books', [
                'bibkeys' => "ISBN:{$isbn}",
                'format' => 'json',
                'jscmd' => 'data',
            ])->throw()->json();

            $entry = $resp["ISBN:{$isbn}"] ?? null;
            if (! is_array($entry)) {
                return [];
            }

            return [[
                'source' => 'OpenLibrary (ISBN)',
                'title' => (string) ($entry['title'] ?? ''),
                'sub_title' => $entry['subtitle'] ?? null,
                'author' => collect($entry['authors'] ?? [])->pluck('name')->filter()->implode('; ') ?: null,
                'publisher' => collect($entry['publishers'] ?? [])->pluck('name')->filter()->first(),
                'publish_location' => collect($entry['publish_places'] ?? [])->pluck('name')->filter()->first(),
                'publish_year' => isset($entry['publish_date']) ? (preg_match('/\d{4}/', (string) $entry['publish_date'], $m) ? $m[0] : (string) $entry['publish_date']) : null,
                'isbn' => $isbn,
                'subject' => collect($entry['subjects'] ?? [])->pluck('name')->filter()->take(3)->implode(', ') ?: null,
                'dewey_no' => collect($entry['classifications']['dewey_decimal_class'] ?? [])->first(),
                'physical_pages' => isset($entry['number_of_pages']) ? $entry['number_of_pages'].' hlm.' : null,
                'cover_url' => $entry['cover']['medium'] ?? $entry['cover']['small'] ?? null,
                'marc_tags' => null,
            ]];
        }

        $resp = Http::timeout(10)->get('https://openlibrary.org/search.json', [
            'q' => $query,
            'limit' => 8,
        ])->throw()->json();

        return collect($resp['docs'] ?? [])->take(8)->map(function ($doc) {
            $coverId = $doc['cover_i'] ?? null;

            return [
                'source' => 'OpenLibrary',
                'title' => (string) ($doc['title'] ?? ''),
                'sub_title' => null,
                'author' => collect($doc['author_name'] ?? [])->take(2)->implode('; ') ?: null,
                'publisher' => collect($doc['publisher'] ?? [])->first(),
                'publish_location' => collect($doc['publish_place'] ?? [])->first(),
                'publish_year' => isset($doc['first_publish_year']) ? (string) $doc['first_publish_year'] : null,
                'isbn' => collect($doc['isbn'] ?? [])->first(),
                'subject' => collect($doc['subject'] ?? [])->take(3)->implode(', ') ?: null,
                'dewey_no' => collect($doc['ddc'] ?? [])->first(),
                'physical_pages' => isset($doc['number_of_pages_median']) ? $doc['number_of_pages_median'].' hlm.' : null,
                'cover_url' => $coverId ? "https://covers.openlibrary.org/b/id/{$coverId}-M.jpg" : null,
                'marc_tags' => null,
            ];
        })->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function searchGoogleBooks(string $query): array
    {
        $q = $this->isIsbn($query)
            ? 'isbn:'.preg_replace('/[\s-]+/', '', $query)
            : $query;

        $resp = Http::timeout(10)->get('https://www.googleapis.com/books/v1/volumes', [
            'q' => $q,
            'maxResults' => 8,
        ])->throw()->json();

        return collect($resp['items'] ?? [])->map(function ($item) {
            $info = $item['volumeInfo'] ?? [];
            $isbn = collect($info['industryIdentifiers'] ?? [])
                ->sortByDesc(fn ($id) => ($id['type'] ?? '') === 'ISBN_13' ? 2 : 1)
                ->pluck('identifier')
                ->first();

            $pubDate = (string) ($info['publishedDate'] ?? '');
            $year = preg_match('/\d{4}/', $pubDate, $m) ? $m[0] : ($pubDate ?: null);
            $thumb = $info['imageLinks']['thumbnail'] ?? $info['imageLinks']['smallThumbnail'] ?? null;

            return [
                'source' => 'Google Books',
                'title' => (string) ($info['title'] ?? ''),
                'sub_title' => $info['subtitle'] ?? null,
                'author' => collect($info['authors'] ?? [])->implode('; ') ?: null,
                'publisher' => $info['publisher'] ?? null,
                'publish_location' => null,
                'publish_year' => $year,
                'isbn' => $isbn,
                'subject' => collect($info['categories'] ?? [])->implode(', ') ?: null,
                'dewey_no' => null,
                'physical_pages' => isset($info['pageCount']) ? $info['pageCount'].' hlm.' : null,
                'cover_url' => is_string($thumb) ? str_replace('http://', 'https://', $thumb) : null,
                'marc_tags' => null,
            ];
        })->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function searchLocSru(string $query): array
    {
        $cql = $this->isIsbn($query)
            ? 'bath.isbn="'.preg_replace('/[\s-]+/', '', $query).'"'
            : 'dc.title="'.$query.'"';

        $xmlString = Http::timeout(12)->get('https://lx2.loc.gov/sru/lcdb', [
            'version' => '1.1',
            'operation' => 'searchRetrieve',
            'maximumRecords' => 8,
            'recordSchema' => 'marcxml',
            'query' => $cql,
        ])->throw()->body();

        $xml = @simplexml_load_string($xmlString);
        if (! $xml) {
            return [];
        }

        $xml->registerXPathNamespace('srw', 'http://www.loc.gov/zing/srw/');
        $xml->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');

        $records = $xml->xpath('//marc:record') ?: [];
        $items = [];

        foreach ($records as $record) {
            $record->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
            $marcTags = [];
            $fields = [];

            foreach ($record->xpath('marc:datafield') ?: [] as $df) {
                $tag = (string) ($df['tag'] ?? '');
                $ind1 = (string) ($df['ind1'] ?? ' ');
                $ind2 = (string) ($df['ind2'] ?? ' ');
                $subParts = [];

                $df->registerXPathNamespace('marc', 'http://www.loc.gov/MARC21/slim');
                foreach ($df->xpath('marc:subfield') ?: [] as $sf) {
                    $code = (string) ($sf['code'] ?? 'a');
                    $val = trim((string) $sf);
                    if ($val !== '') {
                        $subParts[] = "\${$code} {$val}";
                        $fields[$tag][$code][] = $val;
                    }
                }

                if ($tag !== '' && $subParts !== []) {
                    $marcTags[] = [
                        'tag' => $tag,
                        'ind1' => $ind1,
                        'ind2' => $ind2,
                        'value' => implode(' ', $subParts),
                    ];
                }
            }

            $title = trim((string) ($fields['245']['a'][0] ?? ''), ' /:');
            if ($title === '') {
                continue;
            }

            $pubTag = isset($fields['264']) ? '264' : '260';

            $items[] = [
                'source' => 'Library of Congress (SRU MARCXML)',
                'title' => $title,
                'sub_title' => isset($fields['245']['b'][0]) ? trim((string) $fields['245']['b'][0], ' /:') : null,
                'author' => isset($fields['100']['a'][0]) ? trim((string) $fields['100']['a'][0], ' ,.') : null,
                'publisher' => isset($fields[$pubTag]['b'][0]) ? trim((string) $fields[$pubTag]['b'][0], ' ,;') : null,
                'publish_location' => isset($fields[$pubTag]['a'][0]) ? trim((string) $fields[$pubTag]['a'][0], ' :;') : null,
                'publish_year' => isset($fields[$pubTag]['c'][0]) ? trim((string) $fields[$pubTag]['c'][0], ' .c[]') : null,
                'isbn' => isset($fields['020']['a'][0]) ? preg_replace('/\s*\(.*$/', '', (string) $fields['020']['a'][0]) : null,
                'subject' => isset($fields['650']['a'][0]) ? trim((string) $fields['650']['a'][0], ' .') : null,
                'dewey_no' => isset($fields['082']['a'][0]) ? trim((string) $fields['082']['a'][0], ' /') : null,
                'physical_pages' => isset($fields['300']['a'][0]) ? trim((string) $fields['300']['a'][0], ' ;:') : null,
                'cover_url' => null,
                'marc_tags' => $marcTags,
            ];
        }

        return $items;
    }
}
