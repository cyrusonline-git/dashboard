<?php
/**
 * Minimale, afhankelijkheidsvrije Excel-export (.xlsx) — overgenomen uit de schade-app (Wim 04-12-2026).
 * xlsxMaak() geeft het pad van een tijdelijk .xlsx-bestand terug (of null zonder ZipArchive); App\Support\Xlsx stuurt het als download.
 *
 * xlsxDownload($bestandsnaam, $bladnaam, $kolommen, $rijen, $rijKleuren)
 *  - $kolommen  : [['titel' => 'Schade #', 'breedte' => 10, 'type' => 'tekst'|'datum'|'euro'|'getal'|'link'], ...]
 *                 'link' verwacht ['tekst' => 'Foto 1', 'url' => 'https://…'] of leeg (klikbare hyperlink, blauw onderstreept).
 *  - $rijen     : lijst van rijen; elke rij een lijst waarden in dezelfde volgorde als $kolommen.
 *                 'datum' verwacht een datum-string (Y-m-d[ H:i:s]) of leeg; 'euro'/'getal' een getal of leeg.
 *  - $rijKleuren: optioneel per rij-index 'rood' | 'geel' (lichte achtergrond, zoals de SLA op het dashboard).
 *
 * Kopregel: witte vette tekst op Boels-oranje, vastgezet, met autofilter.
 * Geen ZipArchive op de server? Dan valt de export terug op een CSV (;-gescheiden, UTF-8 BOM)
 * die Excel ook direct opent. Puur lezen/uitvoer: geen schrijfacties in de database.
 */

if (!function_exists('xlsxMaak')) {

function xlsxEsc($s): string
{
    // Verwijder tekens die in XML 1.0 niet zijn toegestaan (anders weigert Excel het bestand)
    $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string)$s);
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function xlsxKolomLetter(int $i): string
{
    $s = '';
    $i++;
    while ($i > 0) {
        $m = ($i - 1) % 26;
        $s = chr(65 + $m) . $s;
        $i = intdiv($i - 1, 26);
    }
    return $s;
}

/** Datum-string → Excel-serienummer (dagen sinds 1899-12-30), of null. */
function xlsxDatumSerie($waarde): ?float
{
    $waarde = trim((string)$waarde);
    if ($waarde === '') {
        return null;
    }
    $ts = strtotime($waarde);
    if ($ts === false) {
        return null;
    }
    $basis = gmmktime(0, 0, 0, 12, 30, 1899);
    $lokaal = gmmktime((int)date('H', $ts), (int)date('i', $ts), 0, (int)date('n', $ts), (int)date('j', $ts), (int)date('Y', $ts));
    return round(($lokaal - $basis) / 86400, 6);
}

function xlsxMaak(string $bladnaam, array $kolommen, array $rijen, array $rijKleuren = []): ?string
{
    if (!class_exists('ZipArchive')) {
        return null;
    }

    // Stijlen: 0 standaard, 1 kop, daarna per achtergrond (geen/rood/geel) × type (tekst/datum/euro/getal)
    $types = ['tekst' => 0, 'datum' => 1, 'euro' => 2, 'getal' => 3];
    $achtergronden = ['' => 0, 'rood' => 1, 'geel' => 2];
    $stijl = function (string $type, string $kleur) use ($types, $achtergronden): int {
        return 2 + ($achtergronden[$kleur] ?? 0) * 4 + ($types[$type] ?? 0);
    };

    $links = [];   // [celref => url] voor kolommen van het type 'link'

    // --- sheet1.xml ---
    $laatsteKol = xlsxKolomLetter(count($kolommen) - 1);
    $laatsteRij = count($rijen) + 1;
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="15"/><cols>';
    foreach ($kolommen as $i => $kol) {
        $b = (float)($kol['breedte'] ?? 14);
        $sheet .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $b . '" customWidth="1"/>';
    }
    $sheet .= '</cols><sheetData>';

    $sheet .= '<row r="1">';
    foreach ($kolommen as $i => $kol) {
        $sheet .= '<c r="' . xlsxKolomLetter($i) . '1" s="1" t="inlineStr"><is><t>' . xlsxEsc($kol['titel']) . '</t></is></c>';
    }
    $sheet .= '</row>';

    foreach (array_values($rijen) as $ri => $rij) {
        $r = $ri + 2;
        $kleur = $rijKleuren[$ri] ?? '';
        $sheet .= '<row r="' . $r . '">';
        foreach ($kolommen as $i => $kol) {
            $type = $kol['type'] ?? 'tekst';
            $ref = xlsxKolomLetter($i) . $r;
            $s = $stijl($type, $kleur);
            $v = $rij[$i] ?? '';
            if ($type === 'datum') {
                $serie = xlsxDatumSerie($v);
                $sheet .= $serie === null ? '<c r="' . $ref . '" s="' . $s . '"/>' : '<c r="' . $ref . '" s="' . $s . '"><v>' . $serie . '</v></c>';
            } elseif ($type === 'link') {
                $url = is_array($v) ? trim((string)($v['url'] ?? '')) : '';
                $tekst = is_array($v) ? (string)($v['tekst'] ?? $url) : (string)$v;
                if ($url !== '' && preg_match('#^https?://#i', $url)) {
                    $links[$ref] = $url;
                    $sheet .= '<c r="' . $ref . '" s="14" t="inlineStr"><is><t xml:space="preserve">' . xlsxEsc($tekst) . '</t></is></c>';
                } else {
                    $sheet .= $tekst === '' ? '<c r="' . $ref . '" s="' . $s . '"/>'
                        : '<c r="' . $ref . '" s="' . $s . '" t="inlineStr"><is><t xml:space="preserve">' . xlsxEsc($tekst) . '</t></is></c>';
                }
            } elseif ($type === 'euro' || $type === 'getal') {
                if ($v === '' || $v === null) {
                    $sheet .= '<c r="' . $ref . '" s="' . $s . '"/>';
                } elseif (!is_numeric($v)) {
                    // Tekst in een bedragkolom (bv. "Wacht op bedrag"): als tekst tonen, rechts uitgelijnd blijft niet nodig
                    $sheet .= '<c r="' . $ref . '" s="' . $stijl('tekst', $kleur) . '" t="inlineStr"><is><t xml:space="preserve">' . xlsxEsc((string)$v) . '</t></is></c>';
                } else {
                    $sheet .= '<c r="' . $ref . '" s="' . $s . '"><v>' . (0 + $v) . '</v></c>';
                }
            } else {
                $t = (string)$v;
                $sheet .= $t === ''
                    ? '<c r="' . $ref . '" s="' . $s . '"/>'
                    : '<c r="' . $ref . '" s="' . $s . '" t="inlineStr"><is><t xml:space="preserve">' . xlsxEsc($t) . '</t></is></c>';
            }
        }
        $sheet .= '</row>';
    }
    $sheet .= '</sheetData>';
    $sheet .= '<autoFilter ref="A1:' . $laatsteKol . $laatsteRij . '"/>';
    $sheetRels = '';
    if ($links) {
        $sheet .= '<hyperlinks>';
        $sheetRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $n = 0;
        foreach ($links as $ref => $url) {
            $n++;
            $sheet .= '<hyperlink ref="' . $ref . '" r:id="rIdL' . $n . '"/>';
            $sheetRels .= '<Relationship Id="rIdL' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/hyperlink" Target="' . xlsxEsc($url) . '" TargetMode="External"/>';
        }
        $sheet .= '</hyperlinks>';
        $sheetRels .= '</Relationships>';
    }
    $sheet .= '<pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>';
    $sheet .= '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>';
    $sheet .= '</worksheet>';

    // --- styles.xml ---
    $fills = '<fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFF6600"/><bgColor indexed="64"/></patternFill></fill>'   // 2 oranje kop
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8D7DA"/><bgColor indexed="64"/></patternFill></fill>'   // 3 lichtrood
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFF3CD"/><bgColor indexed="64"/></patternFill></fill>';  // 4 lichtgeel
    $numFmtPerType = [0, 165, 164, 1]; // tekst, datum (dd-mm-jjjj), euro, geheel getal
    $xfs = '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>';
    foreach ([0, 3, 4] as $fillId) {
        foreach ($numFmtPerType as $fmt) {
            $xfs .= '<xf numFmtId="' . $fmt . '" fontId="0" fillId="' . $fillId . '" borderId="0" xfId="0"'
                . ($fmt ? ' applyNumberFormat="1"' : '') . ($fillId ? ' applyFill="1"' : '')
                . ' applyAlignment="1"><alignment vertical="top"/></xf>';
        }
    }
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<numFmts count="2"><numFmt numFmtId="164" formatCode="&quot;€&quot;\ #,##0.00"/><numFmt numFmtId="165" formatCode="dd\-mm\-yyyy"/></numFmts>'
        . '<fonts count="3"><font><sz val="11"/><name val="Calibri"/><family val="2"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font>'
        . '<font><u/><sz val="11"/><color rgb="FF0563C1"/><name val="Calibri"/><family val="2"/></font></fonts>'
        . '<fills count="5">' . $fills . '</fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="15">' . $xfs . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="top"/></xf></cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    $blad = xlsxEsc(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $bladnaam), 0, 31));
    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="' . $blad . '" sheetId="1" r:id="rId1"/></sheets>'
        . '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\'' . str_replace("'", "''", html_entity_decode($blad, ENT_QUOTES | ENT_XML1, 'UTF-8')) . '\'!$A$1:$' . $laatsteKol . '$' . $laatsteRij . '</definedName></definedNames>'
        . '</workbook>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
        . '</Types>';
    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
        . '</Relationships>';
    $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';
    $nu = gmdate('Y-m-d\TH:i:s\Z');
    $core = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
        . '<dc:title>' . $blad . '</dc:title><dc:creator>Boels Dashboard</dc:creator>'
        . '<dcterms:created xsi:type="dcterms:W3CDTF">' . $nu . '</dcterms:created>'
        . '<dcterms:modified xsi:type="dcterms:W3CDTF">' . $nu . '</dcterms:modified>'
        . '</cp:coreProperties>';

    $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
    $zip = new ZipArchive();
    if ($tmp === false || $zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
        if ($tmp) { @unlink($tmp); }
        return null;
    }
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('docProps/core.xml', $core);
    $zip->addFromString('xl/workbook.xml', $workbook);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
    $zip->addFromString('xl/styles.xml', $styles);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
    if ($sheetRels !== '') {
        $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $sheetRels);
    }
    $zip->close();

    return $tmp;
}

}
