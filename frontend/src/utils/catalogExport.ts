import type { CatalogDetail, MarcTag } from '@/types/api'

export type CatalogExportFormat =
  | 'marc_utf8'
  | 'marc_xml'
  | 'mods'
  | 'dc_rdf'
  | 'dc_oai'
  | 'dc_srw'

export const CATALOG_EXPORT_FORMATS: ReadonlyArray<{
  key: CatalogExportFormat
  label: string
  extension: string
  mime: string
}> = [
  { key: 'marc_utf8', label: 'Format MARC Unicode/UTF-8', extension: 'mrc.txt', mime: 'text/plain;charset=utf-8' },
  { key: 'marc_xml', label: 'Format MARC XML', extension: 'marc.xml', mime: 'application/xml;charset=utf-8' },
  { key: 'mods', label: 'Format MODS', extension: 'mods.xml', mime: 'application/xml;charset=utf-8' },
  { key: 'dc_rdf', label: 'Format Dublin Core (RDF)', extension: 'dc.rdf', mime: 'application/rdf+xml;charset=utf-8' },
  { key: 'dc_oai', label: 'Format Dublin Core (OAI)', extension: 'dc-oai.xml', mime: 'application/xml;charset=utf-8' },
  { key: 'dc_srw', label: 'Format Dublin Core (SRW)', extension: 'dc-srw.xml', mime: 'application/xml;charset=utf-8' },
]

function escapeXml(raw: string | null | undefined): string {
  return String(raw ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&apos;')
}

function getEffectiveTags(catalog: CatalogDetail): MarcTag[] {
  if (Array.isArray(catalog.marc_tags) && catalog.marc_tags.length > 0) {
    return catalog.marc_tags
  }
  const tags: MarcTag[] = []
  if (catalog.control_number) {
    tags.push({ tag: '001', ind1: '', ind2: '', value: catalog.control_number })
  }
  if (catalog.isbn) {
    tags.push({ tag: '020', ind1: ' ', ind2: ' ', value: `$a ${catalog.isbn}` })
  }
  if (catalog.dewey_no) {
    tags.push({ tag: '082', ind1: '0', ind2: '4', value: `$a ${catalog.dewey_no}` })
  }
  if (catalog.author) {
    tags.push({ tag: '100', ind1: '1', ind2: ' ', value: `$a ${catalog.author}` })
  }
  tags.push({ tag: '245', ind1: '1', ind2: '0', value: `$a ${catalog.title}` })
  if (catalog.publisher || catalog.publish_year) {
    tags.push({
      tag: '260',
      ind1: ' ',
      ind2: ' ',
      value: `$b ${catalog.publisher ?? '-'}, $c ${catalog.publish_year ?? '-'}`,
    })
  }
  if (catalog.subject) {
    tags.push({ tag: '650', ind1: ' ', ind2: '4', value: `$a ${catalog.subject}` })
  }
  return tags
}

function parseSubfields(value: string): Array<{ code: string; text: string }> {
  const parts = value.split(/\$([a-z0-9])\s*/i)
  if (parts.length <= 1) {
    return [{ code: 'a', text: value.trim() }]
  }
  const result: Array<{ code: string; text: string }> = []
  for (let i = 1; i < parts.length; i += 2) {
    const code = parts[i]
    const text = (parts[i + 1] ?? '').trim()
    if (text) result.push({ code, text })
  }
  return result
}

function buildMarcUtf8(catalog: CatalogDetail): string {
  const tags = getEffectiveTags(catalog)
  const lines = [
    `BIBID: ${catalog.bibid}`,
    'LDR  00000nam a2200000 a 4500',
    ...tags.map((t) => {
      if (t.tag.startsWith('00')) {
        return `${t.tag}  ${t.value}`
      }
      const ind1 = (t.ind1 || ' ').charAt(0)
      const ind2 = (t.ind2 || ' ').charAt(0)
      return `${t.tag} ${ind1}${ind2} ${t.value}`
    }),
  ]
  return lines.join('\n')
}

function buildMarcXml(catalog: CatalogDetail): string {
  const tags = getEffectiveTags(catalog)
  const fieldsXml = tags
    .map((t) => {
      if (t.tag.startsWith('00')) {
        return `    <controlfield tag="${escapeXml(t.tag)}">${escapeXml(t.value)}</controlfield>`
      }
      const ind1 = escapeXml((t.ind1 || ' ').charAt(0))
      const ind2 = escapeXml((t.ind2 || ' ').charAt(0))
      const subfields = parseSubfields(t.value)
        .map((sf) => `      <subfield code="${escapeXml(sf.code)}">${escapeXml(sf.text)}</subfield>`)
        .join('\n')
      return `    <datafield tag="${escapeXml(t.tag)}" ind1="${ind1}" ind2="${ind2}">\n${subfields}\n    </datafield>`
    })
    .join('\n')

  return `<?xml version="1.0" encoding="UTF-8"?>
<collection xmlns="http://www.loc.gov/MARC21/slim">
  <record>
    <leader>00000nam a2200000 a 4500</leader>
${fieldsXml}
  </record>
</collection>`
}

function buildMods(catalog: CatalogDetail): string {
  return `<?xml version="1.0" encoding="UTF-8"?>
<mods xmlns="http://www.loc.gov/mods/v3" version="3.7">
  <titleInfo>
    <title>${escapeXml(catalog.title)}</title>
  </titleInfo>
  ${catalog.author ? `<name type="personal"><namePart>${escapeXml(catalog.author)}</namePart><role><roleTerm type="text">author</roleTerm></role></name>` : ''}
  <originInfo>
    ${catalog.publisher ? `<publisher>${escapeXml(catalog.publisher)}</publisher>` : ''}
    ${catalog.publish_year ? `<dateIssued>${escapeXml(catalog.publish_year)}</dateIssued>` : ''}
  </originInfo>
  ${catalog.subject ? `<subject><topic>${escapeXml(catalog.subject)}</topic></subject>` : ''}
  ${catalog.dewey_no ? `<classification authority="udc">${escapeXml(catalog.dewey_no)}</classification>` : ''}
  ${catalog.isbn ? `<identifier type="isbn">${escapeXml(catalog.isbn)}</identifier>` : ''}
  <identifier type="bibid">${escapeXml(catalog.bibid)}</identifier>
  ${catalog.call_number ? `<location><shelfLocator>${escapeXml(catalog.call_number)}</shelfLocator></location>` : ''}
</mods>`
}

function buildDcRdf(catalog: CatalogDetail): string {
  return `<?xml version="1.0" encoding="UTF-8"?>
<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" xmlns:dc="http://purl.org/dc/elements/1.1/">
  <rdf:Description rdf:about="urn:bibid:${escapeXml(catalog.bibid)}">
    <dc:title>${escapeXml(catalog.title)}</dc:title>
    ${catalog.author ? `<dc:creator>${escapeXml(catalog.author)}</dc:creator>` : ''}
    ${catalog.publisher ? `<dc:publisher>${escapeXml(catalog.publisher)}</dc:publisher>` : ''}
    ${catalog.publish_year ? `<dc:date>${escapeXml(catalog.publish_year)}</dc:date>` : ''}
    ${catalog.subject ? `<dc:subject>${escapeXml(catalog.subject)}</dc:subject>` : ''}
    ${catalog.isbn ? `<dc:identifier>ISBN: ${escapeXml(catalog.isbn)}</dc:identifier>` : ''}
    <dc:identifier>${escapeXml(catalog.bibid)}</dc:identifier>
    <dc:type>${escapeXml(catalog.worksheet_name ?? 'Monograf')}</dc:type>
  </rdf:Description>
</rdf:RDF>`
}

function buildDcOai(catalog: CatalogDetail): string {
  return `<?xml version="1.0" encoding="UTF-8"?>
<oai_dc:dc xmlns:oai_dc="http://www.openarchives.org/OAI/2.0/oai_dc/" xmlns:dc="http://purl.org/dc/elements/1.1/">
  <dc:title>${escapeXml(catalog.title)}</dc:title>
  ${catalog.author ? `<dc:creator>${escapeXml(catalog.author)}</dc:creator>` : ''}
  ${catalog.publisher ? `<dc:publisher>${escapeXml(catalog.publisher)}</dc:publisher>` : ''}
  ${catalog.publish_year ? `<dc:date>${escapeXml(catalog.publish_year)}</dc:date>` : ''}
  ${catalog.subject ? `<dc:subject>${escapeXml(catalog.subject)}</dc:subject>` : ''}
  ${catalog.isbn ? `<dc:identifier>ISBN: ${escapeXml(catalog.isbn)}</dc:identifier>` : ''}
  <dc:identifier>${escapeXml(catalog.bibid)}</dc:identifier>
  <dc:type>${escapeXml(catalog.worksheet_name ?? 'Monograf')}</dc:type>
</oai_dc:dc>`
}

function buildDcSrw(catalog: CatalogDetail): string {
  return `<?xml version="1.0" encoding="UTF-8"?>
<srw_dc:dc xmlns:srw_dc="info:srw/schema/1/dc-schema" xmlns:dc="http://purl.org/dc/elements/1.1/">
  <dc:title>${escapeXml(catalog.title)}</dc:title>
  ${catalog.author ? `<dc:creator>${escapeXml(catalog.author)}</dc:creator>` : ''}
  ${catalog.publisher ? `<dc:publisher>${escapeXml(catalog.publisher)}</dc:publisher>` : ''}
  ${catalog.publish_year ? `<dc:date>${escapeXml(catalog.publish_year)}</dc:date>` : ''}
  ${catalog.subject ? `<dc:subject>${escapeXml(catalog.subject)}</dc:subject>` : ''}
  ${catalog.isbn ? `<dc:identifier>ISBN: ${escapeXml(catalog.isbn)}</dc:identifier>` : ''}
  <dc:identifier>${escapeXml(catalog.bibid)}</dc:identifier>
  <dc:type>${escapeXml(catalog.worksheet_name ?? 'Monograf')}</dc:type>
</srw_dc:dc>`
}

export function downloadCatalogExport(catalog: CatalogDetail, format: CatalogExportFormat): void {
  const meta = CATALOG_EXPORT_FORMATS.find((f) => f.key === format)
  if (!meta) return

  let content = ''
  switch (format) {
    case 'marc_utf8':
      content = buildMarcUtf8(catalog)
      break
    case 'marc_xml':
      content = buildMarcXml(catalog)
      break
    case 'mods':
      content = buildMods(catalog)
      break
    case 'dc_rdf':
      content = buildDcRdf(catalog)
      break
    case 'dc_oai':
      content = buildDcOai(catalog)
      break
    case 'dc_srw':
      content = buildDcSrw(catalog)
      break
  }

  const safeBibid = (catalog.bibid || `katalog-${catalog.id}`).replace(/[^a-zA-Z0-9_-]/g, '_')
  const blob = new Blob([content], { type: meta.mime })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = `${safeBibid}.${meta.extension}`
  link.click()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}
