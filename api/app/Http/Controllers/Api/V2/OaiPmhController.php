<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Catalog;
use DOMDocument;
use DOMElement;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class OaiPmhController extends Controller
{
    private const REPOSITORY_IDENTIFIER = 'ioprilibrary.inlislite';
    private const PAGE_SIZE = 50;

    public function handle(Request $request): Response
    {
        $verb = trim((string) $request->input('verb', ''));
        $baseUrl = $request->url();
        if (strtolower((string) $request->header('x-forwarded-proto', '')) === 'https' && str_starts_with($baseUrl, 'http://')) {
            $baseUrl = 'https://' . substr($baseUrl, 7);
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;

        $root = $doc->createElementNS('http://www.openarchives.org/OAI/2.0/', 'OAI-PMH');
        $root->setAttributeNS(
            'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation',
            'http://www.openarchives.org/OAI/2.0/ http://www.openarchives.org/OAI/2.0/OAI-PMH.xsd'
        );
        $doc->appendChild($root);

        $responseDate = $doc->createElement('responseDate', gmdate('Y-m-d\TH:i:s\Z'));
        $root->appendChild($responseDate);

        $reqEl = $doc->createElement('request', $baseUrl);
        if ($verb !== '') {
            $reqEl->setAttribute('verb', $verb);
        }
        foreach (['identifier', 'metadataPrefix', 'from', 'until', 'set', 'resumptionToken'] as $param) {
            $val = $request->input($param);
            if (is_string($val) && $val !== '') {
                $reqEl->setAttribute($param, $val);
            }
        }
        $root->appendChild($reqEl);

        match ($verb) {
            'Identify' => $this->handleIdentify($doc, $root, $baseUrl),
            'ListMetadataFormats' => $this->handleListMetadataFormats($doc, $root, $request),
            'ListSets' => $this->handleListSets($doc, $root),
            'ListIdentifiers' => $this->handleListRecords($doc, $root, $request, true),
            'ListRecords' => $this->handleListRecords($doc, $root, $request, false),
            'GetRecord' => $this->handleGetRecord($doc, $root, $request),
            default => $this->appendError($doc, $root, 'badVerb', 'Value of the verb argument is not a legal OAI-PMH verb or is missing.'),
        };

        return response($doc->saveXML() ?: '', 200, [
            'Content-Type' => 'text/xml; charset=utf-8',
        ]);
    }

    private function handleIdentify(DOMDocument $doc, DOMElement $root, string $baseUrl): void
    {
        $earliest = Catalog::query()
            ->where('IsOPAC', true)
            ->where('WorkflowStatus', '!=', Catalog::STATUS_QUARANTINE)
            ->min('CreateDate');

        $earliestDate = $earliest
            ? Carbon::parse((string) $earliest)->utc()->format('Y-m-d\TH:i:s\Z')
            : '2024-01-01T00:00:00Z';

        $configuredMail = (string) config('mail.from.address', '');
        $adminEmail = ($configuredMail !== '' && $configuredMail !== 'hello@example.com')
            ? $configuredMail
            : 'admin@ioprilibrary.local';

        $identify = $doc->createElement('Identify');
        $identify->appendChild($doc->createElement('repositoryName', 'Iopri Library - INLISLite OAI-PMH Repository'));
        $identify->appendChild($doc->createElement('baseURL', $baseUrl));
        $identify->appendChild($doc->createElement('protocolVersion', '2.0'));
        $identify->appendChild($doc->createElement('adminEmail', $adminEmail));
        $identify->appendChild($doc->createElement('earliestDatestamp', $earliestDate));
        $identify->appendChild($doc->createElement('deletedRecord', 'no'));
        $identify->appendChild($doc->createElement('granularity', 'YYYY-MM-DDThh:mm:ssZ'));

        $description = $doc->createElement('description');
        $oaiId = $doc->createElementNS('http://www.openarchives.org/OAI/2.0/oai-identifier', 'oai-identifier');
        $oaiId->setAttributeNS(
            'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation',
            'http://www.openarchives.org/OAI/2.0/oai-identifier http://www.openarchives.org/OAI/2.0/oai-identifier.xsd'
        );
        $oaiId->appendChild($doc->createElement('scheme', 'oai'));
        $oaiId->appendChild($doc->createElement('repositoryIdentifier', self::REPOSITORY_IDENTIFIER));
        $oaiId->appendChild($doc->createElement('delimiter', ':'));
        $oaiId->appendChild($doc->createElement('sampleIdentifier', $this->formatIdentifier(1)));
        $description->appendChild($oaiId);
        $identify->appendChild($description);

        $root->appendChild($identify);
    }

    private function handleListMetadataFormats(DOMDocument $doc, DOMElement $root, Request $request): void
    {
        $identifier = trim((string) $request->input('identifier', ''));
        if ($identifier !== '' && ! $this->findCatalogByIdentifier($identifier)) {
            $this->appendError($doc, $root, 'idDoesNotExist', 'The value of the identifier argument is unknown or illegal in this repository.');

            return;
        }

        $list = $doc->createElement('ListMetadataFormats');

        $dc = $doc->createElement('metadataFormat');
        $dc->appendChild($doc->createElement('metadataPrefix', 'oai_dc'));
        $dc->appendChild($doc->createElement('schema', 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd'));
        $dc->appendChild($doc->createElement('metadataNamespace', 'http://www.openarchives.org/OAI/2.0/oai_dc/'));
        $list->appendChild($dc);

        $marc = $doc->createElement('metadataFormat');
        $marc->appendChild($doc->createElement('metadataPrefix', 'marcxml'));
        $marc->appendChild($doc->createElement('schema', 'http://www.loc.gov/standards/marcxml/schema/MARC21slim.xsd'));
        $marc->appendChild($doc->createElement('metadataNamespace', 'http://www.loc.gov/MARC21/slim'));
        $list->appendChild($marc);

        $root->appendChild($list);
    }

    private function handleListSets(DOMDocument $doc, DOMElement $root): void
    {
        $list = $doc->createElement('ListSets');
        $set = $doc->createElement('set');
        $set->appendChild($doc->createElement('setSpec', 'opac'));
        $set->appendChild($doc->createElement('setName', 'Koleksi OPAC Publik'));
        $list->appendChild($set);
        $root->appendChild($list);
    }

    private function handleGetRecord(DOMDocument $doc, DOMElement $root, Request $request): void
    {
        $identifier = trim((string) $request->input('identifier', ''));
        $prefix = trim((string) $request->input('metadataPrefix', ''));

        if ($identifier === '' || $prefix === '') {
            $this->appendError($doc, $root, 'badArgument', 'Missing required arguments identifier or metadataPrefix.');

            return;
        }

        if (! in_array($prefix, ['oai_dc', 'marcxml'], true)) {
            $this->appendError($doc, $root, 'cannotDisseminateFormat', 'Unsupported metadataPrefix.');

            return;
        }

        $catalog = $this->findCatalogByIdentifier($identifier);
        if (! $catalog) {
            $this->appendError($doc, $root, 'idDoesNotExist', 'Catalog identifier not found.');

            return;
        }

        $getRecord = $doc->createElement('GetRecord');
        $getRecord->appendChild($this->buildRecordElement($doc, $catalog, $prefix, false));
        $root->appendChild($getRecord);
    }

    private function handleListRecords(DOMDocument $doc, DOMElement $root, Request $request, bool $identifiersOnly): void
    {
        $token = trim((string) $request->input('resumptionToken', ''));
        $offset = 0;
        $prefix = trim((string) $request->input('metadataPrefix', ''));
        $from = trim((string) $request->input('from', ''));
        $until = trim((string) $request->input('until', ''));

        if ($token !== '') {
            $decoded = json_decode(base64_decode($token, true) ?: '', true);
            if (! is_array($decoded) || ! isset($decoded['offset'], $decoded['metadataPrefix'])) {
                $this->appendError($doc, $root, 'badResumptionToken', 'The value of the resumptionToken argument is invalid or expired.');

                return;
            }
            $offset = max((int) $decoded['offset'], 0);
            $prefix = (string) $decoded['metadataPrefix'];
            $from = (string) ($decoded['from'] ?? '');
            $until = (string) ($decoded['until'] ?? '');
        } else {
            if ($prefix === '') {
                $this->appendError($doc, $root, 'badArgument', 'Missing required argument metadataPrefix.');

                return;
            }
            if (! in_array($prefix, ['oai_dc', 'marcxml'], true)) {
                $this->appendError($doc, $root, 'cannotDisseminateFormat', 'Unsupported metadataPrefix. Supported: oai_dc, marcxml.');

                return;
            }
        }

        $query = Catalog::query()
            ->select([
                'ID',
                'BIBID',
                'Title',
                'SubTitle',
                'Author',
                'AdditionalAuthor',
                'Publisher',
                'PublishLocation',
                'PublishYear',
                'ISBN',
                'ISSN',
                'Subject',
                'DeweyNo',
                'CallNumber',
                'Notes',
                'MarcTags',
                'CreateDate',
                'UpdateDate',
            ])
            ->where('IsOPAC', true)
            ->where('WorkflowStatus', '!=', Catalog::STATUS_QUARANTINE);

        if ($from !== '') {
            try {
                $query->where('UpdateDate', '>=', Carbon::parse($from)->toDateTimeString());
            } catch (\Throwable) {
                $this->appendError($doc, $root, 'badArgument', 'Invalid from date format.');

                return;
            }
        }

        if ($until !== '') {
            try {
                $query->where('UpdateDate', '<=', Carbon::parse($until)->toDateTimeString());
            } catch (\Throwable) {
                $this->appendError($doc, $root, 'badArgument', 'Invalid until date format.');

                return;
            }
        }

        $total = (clone $query)->count();
        if ($total === 0) {
            $this->appendError($doc, $root, 'noRecordsMatch', 'No records match the request criteria.');

            return;
        }

        $records = $query->orderBy('ID')->offset($offset)->limit(self::PAGE_SIZE)->get();
        if ($records->isEmpty()) {
            $this->appendError($doc, $root, 'noRecordsMatch', 'No records match the request criteria.');

            return;
        }

        $container = $doc->createElement($identifiersOnly ? 'ListIdentifiers' : 'ListRecords');
        foreach ($records as $catalog) {
            $container->appendChild($this->buildRecordElement($doc, $catalog, $prefix, $identifiersOnly));
        }

        $nextOffset = $offset + $records->count();
        if ($nextOffset < $total) {
            $nextToken = base64_encode((string) json_encode([
                'offset' => $nextOffset,
                'metadataPrefix' => $prefix,
                'from' => $from,
                'until' => $until,
            ]));
            $tokenEl = $doc->createElement('resumptionToken', $nextToken);
            $tokenEl->setAttribute('completeListSize', (string) $total);
            $tokenEl->setAttribute('cursor', (string) $offset);
            $container->appendChild($tokenEl);
        } elseif ($offset > 0) {
            $tokenEl = $doc->createElement('resumptionToken');
            $tokenEl->setAttribute('completeListSize', (string) $total);
            $tokenEl->setAttribute('cursor', (string) $offset);
            $container->appendChild($tokenEl);
        }

        $root->appendChild($container);
    }

    private function buildRecordElement(DOMDocument $doc, Catalog $catalog, string $prefix, bool $headerOnly): DOMElement
    {
        $header = $doc->createElement('header');
        $header->appendChild($doc->createElement('identifier', $this->formatIdentifier((int) $catalog->ID)));
        $datestamp = $catalog->UpdateDate ?? $catalog->CreateDate ?? now();
        $header->appendChild($doc->createElement('datestamp', Carbon::parse((string) $datestamp)->utc()->format('Y-m-d\TH:i:s\Z')));
        $header->appendChild($doc->createElement('setSpec', 'opac'));

        if ($headerOnly) {
            return $header;
        }

        $record = $doc->createElement('record');
        $record->appendChild($header);

        $metadata = $doc->createElement('metadata');
        if ($prefix === 'marcxml') {
            $metadata->appendChild($this->buildMarcXml($doc, $catalog));
        } else {
            $metadata->appendChild($this->buildDublinCoreXml($doc, $catalog));
        }
        $record->appendChild($metadata);

        return $record;
    }

    private function buildDublinCoreXml(DOMDocument $doc, Catalog $catalog): DOMElement
    {
        $dc = $doc->createElementNS('http://www.openarchives.org/OAI/2.0/oai_dc/', 'oai_dc:dc');
        $dc->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:dc', 'http://purl.org/dc/elements/1.1/');
        $dc->setAttributeNS(
            'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation',
            'http://www.openarchives.org/OAI/2.0/oai_dc/ http://www.openarchives.org/OAI/2.0/oai_dc.xsd'
        );

        $fullTitle = trim((string) $catalog->Title.($catalog->SubTitle ? ' : '.$catalog->SubTitle : ''));
        if ($fullTitle !== '') {
            $dc->appendChild($this->textElement($doc, 'dc:title', $fullTitle));
        }
        if ($catalog->Author) {
            $dc->appendChild($this->textElement($doc, 'dc:creator', (string) $catalog->Author));
        }
        if ($catalog->AdditionalAuthor) {
            $dc->appendChild($this->textElement($doc, 'dc:contributor', (string) $catalog->AdditionalAuthor));
        }
        if ($catalog->Subject) {
            $dc->appendChild($this->textElement($doc, 'dc:subject', (string) $catalog->Subject));
        }
        if ($catalog->Notes) {
            $dc->appendChild($this->textElement($doc, 'dc:description', (string) $catalog->Notes));
        }
        if ($catalog->Publisher) {
            $pub = trim(($catalog->PublishLocation ? $catalog->PublishLocation.' : ' : '').$catalog->Publisher);
            $dc->appendChild($this->textElement($doc, 'dc:publisher', $pub));
        }
        if ($catalog->PublishYear) {
            $dc->appendChild($this->textElement($doc, 'dc:date', (string) $catalog->PublishYear));
        }
        $dc->appendChild($this->textElement($doc, 'dc:type', 'Text'));
        if ($catalog->ISBN) {
            $dc->appendChild($this->textElement($doc, 'dc:identifier', 'ISBN: '.$catalog->ISBN));
        }
        if ($catalog->ISSN) {
            $dc->appendChild($this->textElement($doc, 'dc:identifier', 'ISSN: '.$catalog->ISSN));
        }
        if ($catalog->BIBID) {
            $dc->appendChild($this->textElement($doc, 'dc:identifier', (string) $catalog->BIBID));
        }
        $dc->appendChild($this->textElement($doc, 'dc:language', 'ind'));

        return $dc;
    }

    private function buildMarcXml(DOMDocument $doc, Catalog $catalog): DOMElement
    {
        $marc = $doc->createElementNS('http://www.loc.gov/MARC21/slim', 'marc:record');
        $marc->setAttributeNS(
            'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation',
            'http://www.loc.gov/MARC21/slim http://www.loc.gov/standards/marcxml/schema/MARC21slim.xsd'
        );

        $marc->appendChild($doc->createElementNS('http://www.loc.gov/MARC21/slim', 'marc:leader', '00000nam a2200000 a 4500'));

        $ctrl = $doc->createElementNS('http://www.loc.gov/MARC21/slim', 'marc:controlfield', (string) ($catalog->BIBID ?: $catalog->ID));
        $ctrl->setAttribute('tag', '001');
        $marc->appendChild($ctrl);

        $tags = is_array($catalog->MarcTags) && $catalog->MarcTags !== []
            ? $catalog->MarcTags
            : Catalog::buildDefaultMarcTags($catalog->toArray());

        foreach ($tags as $t) {
            $tagCode = str_pad(preg_replace('/\D/', '', (string) ($t['tag'] ?? '')), 3, '0', STR_PAD_LEFT);
            $val = trim((string) ($t['value'] ?? ''));
            if ($tagCode === '000' || $val === '') {
                continue;
            }
            if ((int) $tagCode < 10) {
                $cf = $this->textElement($doc, 'marc:controlfield', $val, 'http://www.loc.gov/MARC21/slim');
                $cf->setAttribute('tag', $tagCode);
                $marc->appendChild($cf);
                continue;
            }

            $df = $doc->createElementNS('http://www.loc.gov/MARC21/slim', 'marc:datafield');
            $df->setAttribute('tag', $tagCode);
            $df->setAttribute('ind1', (string) ($t['ind1'] ?? ' '));
            $df->setAttribute('ind2', (string) ($t['ind2'] ?? ' '));

            if (preg_match_all('/\$([a-z0-9])\s*([^$]+)/i', $val, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $m) {
                    $sf = $this->textElement($doc, 'marc:subfield', trim($m[2]), 'http://www.loc.gov/MARC21/slim');
                    $sf->setAttribute('code', $m[1]);
                    $df->appendChild($sf);
                }
            } else {
                $sf = $this->textElement($doc, 'marc:subfield', $val, 'http://www.loc.gov/MARC21/slim');
                $sf->setAttribute('code', 'a');
                $df->appendChild($sf);
            }
            $marc->appendChild($df);
        }

        return $marc;
    }

    private function findCatalogByIdentifier(string $identifier): ?Catalog
    {
        $id = $identifier;
        $prefix = 'oai:'.self::REPOSITORY_IDENTIFIER.':catalog/';
        if (str_starts_with($identifier, $prefix)) {
            $id = substr($identifier, strlen($prefix));
        }

        if (! ctype_digit($id)) {
            return null;
        }

        return Catalog::query()
            ->where('IsOPAC', true)
            ->where('WorkflowStatus', '!=', Catalog::STATUS_QUARANTINE)
            ->find((int) $id);
    }

    private function formatIdentifier(int $id): string
    {
        return 'oai:'.self::REPOSITORY_IDENTIFIER.':catalog/'.$id;
    }

    private function textElement(DOMDocument $doc, string $name, string $value, ?string $namespace = null): DOMElement
    {
        $el = $namespace ? $doc->createElementNS($namespace, $name) : $doc->createElement($name);
        $el->appendChild($doc->createTextNode($value));

        return $el;
    }

    private function appendError(DOMDocument $doc, DOMElement $root, string $code, string $message): void
    {
        $err = $doc->createElement('error', $message);
        $err->setAttribute('code', $code);
        $root->appendChild($err);
    }
}
