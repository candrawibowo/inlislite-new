<?php

namespace Tests\Feature\Api;

use App\Models\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OaiPmhTest extends TestCase
{
    use RefreshDatabase;

    public function test_oai_identify_and_metadata_formats(): void
    {
        $identify = $this->get('/oai?verb=Identify');
        $identify->assertStatus(200)
            ->assertHeader('Content-Type', 'text/xml; charset=utf-8');
        $this->assertStringContainsString('<repositoryName>Iopri Library - INLISLite OAI-PMH Repository</repositoryName>', $identify->getContent());
        $this->assertStringContainsString('<protocolVersion>2.0</protocolVersion>', $identify->getContent());

        $formats = $this->get('/api/v2/public/oai?verb=ListMetadataFormats');
        $formats->assertStatus(200);
        $this->assertStringContainsString('<metadataPrefix>oai_dc</metadataPrefix>', $formats->getContent());
        $this->assertStringContainsString('<metadataPrefix>marcxml</metadataPrefix>', $formats->getContent());
    }

    public function test_oai_list_records_dc_and_marcxml_and_get_record(): void
    {
        $catalog = Catalog::create([
            'ControlNumber' => 'CTRL-OAI-1',
            'BIBID' => 'INLIS-OAI-001',
            'Title' => 'Hukum & Ekonomi Perpustakaan',
            'Author' => 'Budi Santoso',
            'Publisher' => 'Pustaka Nasional',
            'PublishLocation' => 'Jakarta',
            'PublishYear' => '2025',
            'ISBN' => '978-602-0001-01-1',
            'Subject' => 'Perpustakaan',
            'DeweyNo' => '025',
            'CallNumber' => '025 BUD h',
            'Worksheet_id' => 1,
            'WorkflowStatus' => Catalog::STATUS_READY,
            'IsOPAC' => true,
            'MarcTags' => [
                ['tag' => '245', 'ind1' => '1', 'ind2' => '0', 'value' => '$a Hukum & Ekonomi Perpustakaan / $c Budi Santoso'],
                ['tag' => '100', 'ind1' => '1', 'ind2' => ' ', 'value' => '$a Budi Santoso'],
            ],
        ]);

        Catalog::create([
            'ControlNumber' => 'CTRL-OAI-2',
            'BIBID' => 'INLIS-OAI-002',
            'Title' => 'Hidden Quarantine Catalog',
            'Worksheet_id' => 1,
            'WorkflowStatus' => Catalog::STATUS_QUARANTINE,
            'IsOPAC' => false,
        ]);

        $dcResp = $this->get('/oai?verb=ListRecords&metadataPrefix=oai_dc');
        $dcResp->assertStatus(200);
        $this->assertStringContainsString('Hukum &amp; Ekonomi Perpustakaan', $dcResp->getContent());
        $this->assertStringNotContainsString('Hidden Quarantine Catalog', $dcResp->getContent());

        $marcResp = $this->get('/oai?verb=ListRecords&metadataPrefix=marcxml');
        $marcResp->assertStatus(200);
        $this->assertStringContainsString('marc:datafield tag="245"', $marcResp->getContent());
        $this->assertStringContainsString('marc:subfield code="a"', $marcResp->getContent());

        $getResp = $this->get('/oai?verb=GetRecord&metadataPrefix=oai_dc&identifier=oai:ioprilibrary.inlislite:catalog/'.$catalog->ID);
        $getResp->assertStatus(200);
        $this->assertStringContainsString('<dc:creator>Budi Santoso</dc:creator>', $getResp->getContent());

        $missing = $this->get('/oai?verb=GetRecord&metadataPrefix=oai_dc&identifier=oai:ioprilibrary.inlislite:catalog/999999');
        $missing->assertStatus(200);
        $this->assertStringContainsString('code="idDoesNotExist"', $missing->getContent());
    }

    public function test_oai_bad_verb_returns_oai_error(): void
    {
        $resp = $this->get('/oai?verb=UnknownVerb');
        $resp->assertStatus(200);
        $this->assertStringContainsString('code="badVerb"', $resp->getContent());
    }
}
