<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class WordDocumentHtmlImporter
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const HIGHLIGHT_MAP = [
        'yellow' => '#fef08a',
        'green' => '#bbf7d0',
        'cyan' => '#bae6fd',
        'magenta' => '#fbcfe8',
        'blue' => '#bfdbfe',
        'red' => '#fecaca',
        'lightgray' => '#e2e8f0',
        'darkgray' => '#cbd5e1',
    ];

    public function __construct(private MaterialHtmlSanitizer $sanitizer) {}

    public function import(string $docxPath): string
    {
        $zip = new ZipArchive;
        if ($zip->open($docxPath) !== true) {
            throw ValidationException::withMessages(['document' => 'File DOCX tidak valid atau rusak.']);
        }

        try {
            $docXpath = $this->readXml($zip, 'word/document.xml');
            $rels = $this->readRelationships($zip);
            $styles = $this->readHeadingStyles($zip);
            $imageBudget = 20 * 1024 * 1024;
            $storedImages = [];

            $body = $docXpath->query('/*[local-name()="document"]/*[local-name()="body"]')->item(0);
            if (! $body) {
                throw ValidationException::withMessages(['document' => 'Isi dokumen Word tidak ditemukan.']);
            }

            $htmlParts = [];
            $pendingListTag = null;
            $pendingListItems = [];

            $flushList = static function () use (&$pendingListTag, &$pendingListItems, &$htmlParts): void {
                if ($pendingListTag !== null && $pendingListItems !== []) {
                    $htmlParts[] = '<'.$pendingListTag.'>'.implode('', $pendingListItems).'</'.$pendingListTag.'>';
                }
                $pendingListTag = null;
                $pendingListItems = [];
            };

            foreach ($body->childNodes as $child) {
                if (! $child instanceof DOMElement) {
                    continue;
                }

                $localName = $child->localName;
                if ($localName === 'p') {
                    $parsed = $this->parseParagraph($child, $docXpath, $rels, $styles, $zip, $imageBudget, $storedImages);
                    if ($parsed['list'] !== null) {
                        if ($pendingListTag !== null && $pendingListTag !== $parsed['list']) {
                            $flushList();
                        }
                        $pendingListTag = $parsed['list'];
                        if ($parsed['inner'] !== '') {
                            $pendingListItems[] = '<li>'.$parsed['inner'].'</li>';
                        }
                        continue;
                    }

                    $flushList();
                    if ($parsed['html'] !== '') {
                        $htmlParts[] = $parsed['html'];
                    }
                } elseif ($localName === 'tbl') {
                    $flushList();
                    $tableHtml = $this->parseTable($child, $docXpath, $rels, $styles, $zip, $imageBudget, $storedImages);
                    if ($tableHtml !== '') {
                        $htmlParts[] = $tableHtml;
                    }
                }
            }

            $flushList();

            $result = $this->sanitizer->sanitize(implode('', $htmlParts));
            if ($result === null) {
                throw ValidationException::withMessages(['document' => 'Dokumen Word kosong atau tidak memiliki teks/gambar yang dapat diimpor.']);
            }

            return $result;
        } finally {
            $zip->close();
        }
    }

    private function readXml(ZipArchive $zip, string $entry): DOMXPath
    {
        $xml = $zip->getFromName($entry, 8000001);
        $doc = new DOMDocument;
        if (! $xml || strlen($xml) > 8000000 || str_contains($xml, '<!DOCTYPE') || ! @$doc->loadXML($xml, LIBXML_NONET)) {
            throw ValidationException::withMessages(['document' => 'Struktur dokumen DOCX tidak dapat dibaca.']);
        }

        return new DOMXPath($doc);
    }

    /**
     * @return array<string, string>
     */
    private function readRelationships(ZipArchive $zip): array
    {
        if ($zip->locateName('word/_rels/document.xml.rels') === false) {
            return [];
        }

        $xpath = $this->readXml($zip, 'word/_rels/document.xml.rels');
        $rels = [];
        foreach ($xpath->query('//*[local-name()="Relationship"]') as $rel) {
            if ($rel instanceof DOMElement) {
                $rels[$rel->getAttribute('Id')] = $rel->getAttribute('Target');
            }
        }

        return $rels;
    }

    /**
     * @return array<string, string>
     */
    private function readHeadingStyles(ZipArchive $zip): array
    {
        if ($zip->locateName('word/styles.xml') === false) {
            return [];
        }

        $xpath = $this->readXml($zip, 'word/styles.xml');
        $map = [];
        foreach ($xpath->query('//*[local-name()="style"]') as $style) {
            if (! $style instanceof DOMElement) {
                continue;
            }
            $styleId = $style->getAttributeNS(self::W_NS, 'styleId') ?: $style->getAttribute('w:styleId');
            $nameNode = $xpath->query('./*[local-name()="name"]/@*[local-name()="val"]', $style)->item(0);
            $name = strtolower((string) ($nameNode?->nodeValue ?? $styleId));
            $tag = match (true) {
                str_contains($name, 'heading 1') || $name === 'title' || strtolower($styleId) === 'heading1' => 'h1',
                str_contains($name, 'heading 2') || str_contains($name, 'subtitle') || strtolower($styleId) === 'heading2' => 'h2',
                str_contains($name, 'heading 3') || strtolower($styleId) === 'heading3' => 'h3',
                str_contains($name, 'heading 4') || strtolower($styleId) === 'heading4' => 'h4',
                default => null,
            };
            if ($tag && $styleId !== '') {
                $map[$styleId] = $tag;
            }
        }

        return $map;
    }

    /**
     * @param  array<string, string>  $rels
     * @param  array<string, string>  $styles
     * @param  array<string, string>  $storedImages
     * @return array{list: ?string, inner: string, html: string}
     */
    private function parseParagraph(
        DOMElement $p,
        DOMXPath $xpath,
        array $rels,
        array $styles,
        ZipArchive $zip,
        int &$imageBudget,
        array &$storedImages,
    ): array {
        $styleVal = (string) ($xpath->query('./*[local-name()="pPr"]/*[local-name()="pStyle"]/@*[local-name()="val"]', $p)->item(0)?->nodeValue ?? '');
        $alignVal = strtolower((string) ($xpath->query('./*[local-name()="pPr"]/*[local-name()="jc"]/@*[local-name()="val"]', $p)->item(0)?->nodeValue ?? ''));
        $isList = $xpath->query('./*[local-name()="pPr"]/*[local-name()="numPr"]', $p)->length > 0;

        $inner = $this->parseInlineNodes($p, $xpath, $rels, $zip, $imageBudget, $storedImages);
        if (trim(strip_tags($inner)) === '' && ! str_contains($inner, '<img')) {
            return ['list' => $isList ? 'ul' : null, 'inner' => '', 'html' => ''];
        }

        if ($isList) {
            return ['list' => 'ul', 'inner' => $inner, 'html' => ''];
        }

        $tag = $styles[$styleVal] ?? match (strtolower($styleVal)) {
            'heading1', '1', 'title' => 'h1',
            'heading2', '2', 'subtitle' => 'h2',
            'heading3', '3' => 'h3',
            'heading4', '4' => 'h4',
            default => 'p',
        };

        $alignCss = match ($alignVal) {
            'center' => ' style="text-align: center"',
            'right' => ' style="text-align: right"',
            'both', 'distribute' => ' style="text-align: justify"',
            default => '',
        };

        return ['list' => null, 'inner' => $inner, 'html' => "<{$tag}{$alignCss}>{$inner}</{$tag}>"];
    }

    /**
     * @param  array<string, string>  $rels
     * @param  array<string, string>  $styles
     * @param  array<string, string>  $storedImages
     */
    private function parseTable(
        DOMElement $table,
        DOMXPath $xpath,
        array $rels,
        array $styles,
        ZipArchive $zip,
        int &$imageBudget,
        array &$storedImages,
    ): string {
        $rowsHtml = [];
        $rowIndex = 0;

        foreach ($xpath->query('./*[local-name()="tr"]', $table) as $tr) {
            if (! $tr instanceof DOMElement) {
                continue;
            }
            $cellsHtml = [];
            $cellTag = $rowIndex === 0 ? 'th' : 'td';

            foreach ($xpath->query('./*[local-name()="tc"]', $tr) as $tc) {
                if (! $tc instanceof DOMElement) {
                    continue;
                }
                $spanNode = $xpath->query('./*[local-name()="tcPr"]/*[local-name()="gridSpan"]/@*[local-name()="val"]', $tc)->item(0);
                $colspan = $spanNode ? (int) $spanNode->nodeValue : 1;
                $colspanAttr = $colspan > 1 ? ' colspan="'.min($colspan, 20).'"' : '';

                $cellParts = [];
                foreach ($xpath->query('./*[local-name()="p"]', $tc) as $p) {
                    if ($p instanceof DOMElement) {
                        $parsed = $this->parseParagraph($p, $xpath, $rels, $styles, $zip, $imageBudget, $storedImages);
                        if ($parsed['inner'] !== '') {
                            $cellParts[] = $parsed['inner'];
                        }
                    }
                }
                $cellsHtml[] = "<{$cellTag}{$colspanAttr}>".implode('<br>', $cellParts)."</{$cellTag}>";
            }

            if ($cellsHtml !== []) {
                $rowsHtml[] = '<tr>'.implode('', $cellsHtml).'</tr>';
                $rowIndex++;
            }
        }

        return $rowsHtml === [] ? '' : '<table class="csbi-table"><tbody>'.implode('', $rowsHtml).'</tbody></table>';
    }

    /**
     * @param  array<string, string>  $rels
     * @param  array<string, string>  $storedImages
     */
    private function parseInlineNodes(
        DOMElement $container,
        DOMXPath $xpath,
        array $rels,
        ZipArchive $zip,
        int &$imageBudget,
        array &$storedImages,
    ): string {
        $html = '';
        foreach ($container->childNodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            if ($node->localName === 'r') {
                $html .= $this->parseRun($node, $xpath, $rels, $zip, $imageBudget, $storedImages);
            } elseif ($node->localName === 'hyperlink') {
                $relId = $node->getAttribute('r:id') ?: $node->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
                $target = $rels[$relId] ?? '';
                $linkInner = '';
                foreach ($xpath->query('./*[local-name()="r"]', $node) as $run) {
                    if ($run instanceof DOMElement) {
                        $linkInner .= $this->parseRun($run, $xpath, $rels, $zip, $imageBudget, $storedImages);
                    }
                }
                if ($linkInner !== '' && preg_match('~^https?://~i', $target)) {
                    $html .= '<a href="'.e($target).'" target="_blank" rel="noopener noreferrer">'.$linkInner.'</a>';
                } else {
                    $html .= $linkInner;
                }
            }
        }

        return $html;
    }

    /**
     * @param  array<string, string>  $rels
     * @param  array<string, string>  $storedImages
     */
    private function parseRun(
        DOMElement $run,
        DOMXPath $xpath,
        array $rels,
        ZipArchive $zip,
        int &$imageBudget,
        array &$storedImages,
    ): string {
        $content = '';

        foreach ($run->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }
            if ($child->localName === 't') {
                $content .= e($child->textContent);
            } elseif ($child->localName === 'tab') {
                $content .= ' ';
            } elseif ($child->localName === 'br') {
                $content .= '<br>';
            } elseif ($child->localName === 'drawing' || $child->localName === 'pict') {
                foreach ($xpath->query('.//*[local-name()="blip"]/@*[local-name()="embed"]', $child) as $embed) {
                    $src = $this->storeDocxImage($rels[$embed->nodeValue] ?? '', $zip, $imageBudget, $storedImages);
                    if ($src !== null) {
                        $content .= '<img src="'.e($src).'" alt="" class="csbi-editor-img">';
                    }
                }
            }
        }

        if ($content === '') {
            return '';
        }

        $rPr = $xpath->query('./*[local-name()="rPr"]', $run)->item(0);
        if (! $rPr instanceof DOMElement) {
            return $content;
        }

        $styles = [];
        $color = (string) ($xpath->query('./*[local-name()="color"]/@*[local-name()="val"]', $rPr)->item(0)?->nodeValue ?? '');
        if (preg_match('/^[0-9a-fA-F]{6}$/', $color) && strtoupper($color) !== '000000' && strtoupper($color) !== 'AUTO') {
            $styles[] = 'color: #'.strtolower($color);
        }

        $highlight = strtolower((string) ($xpath->query('./*[local-name()="highlight"]/@*[local-name()="val"]', $rPr)->item(0)?->nodeValue ?? ''));
        if (isset(self::HIGHLIGHT_MAP[$highlight])) {
            $styles[] = 'background-color: '.self::HIGHLIGHT_MAP[$highlight];
        }

        if ($styles !== []) {
            $content = '<span style="'.implode('; ', $styles).'">'.$content.'</span>';
        }

        $vertAlign = (string) ($xpath->query('./*[local-name()="vertAlign"]/@*[local-name()="val"]', $rPr)->item(0)?->nodeValue ?? '');
        if ($vertAlign === 'superscript') {
            $content = '<sup>'.$content.'</sup>';
        } elseif ($vertAlign === 'subscript') {
            $content = '<sub>'.$content.'</sub>';
        }

        if ($this->hasFlag($xpath, $rPr, 'strike')) {
            $content = '<s>'.$content.'</s>';
        }
        $underlineVal = (string) ($xpath->query('./*[local-name()="u"]/@*[local-name()="val"]', $rPr)->item(0)?->nodeValue ?? '');
        if ($xpath->query('./*[local-name()="u"]', $rPr)->length > 0 && $underlineVal !== 'none') {
            $content = '<u>'.$content.'</u>';
        }
        if ($this->hasFlag($xpath, $rPr, 'i')) {
            $content = '<em>'.$content.'</em>';
        }
        if ($this->hasFlag($xpath, $rPr, 'b')) {
            $content = '<strong>'.$content.'</strong>';
        }

        return $content;
    }

    private function hasFlag(DOMXPath $xpath, DOMElement $rPr, string $flag): bool
    {
        $node = $xpath->query('./*[local-name()="'.$flag.'"]', $rPr)->item(0);
        if (! $node instanceof DOMElement) {
            return false;
        }
        $val = $node->getAttributeNS(self::W_NS, 'val') ?: $node->getAttribute('w:val');

        return $val !== '0' && strtolower($val) !== 'false';
    }

    /**
     * @param  array<string, string>  $storedImages
     */
    private function storeDocxImage(string $target, ZipArchive $zip, int &$imageBudget, array &$storedImages): ?string
    {
        if ($target === '' || ! str_starts_with($target, 'media/')) {
            return null;
        }

        if (isset($storedImages[$target])) {
            return $storedImages[$target];
        }

        $bytes = $zip->getFromName('word/'.$target, min($imageBudget + 1, 5 * 1024 * 1024 + 1));
        if (! is_string($bytes) || $bytes === '' || strlen($bytes) > 5 * 1024 * 1024 || ($imageBudget - strlen($bytes)) < 0) {
            return null;
        }

        $info = @getimagesizefromstring($bytes);
        $ext = match ($info['mime'] ?? '') {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => null,
        };
        if ($ext === null || max($info[0], $info[1]) > 5000) {
            return null;
        }

        $imageBudget -= strlen($bytes);
        $fileName = (string) Str::uuid().'.'.$ext;
        if (! Storage::disk('local')->put('materi/editor-images/'.$fileName, $bytes)) {
            return null;
        }

        return $storedImages[$target] = '/admin/materi/editor-gambar/'.$fileName;
    }
}
