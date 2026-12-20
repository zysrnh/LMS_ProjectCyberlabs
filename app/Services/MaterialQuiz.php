<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class MaterialQuiz
{
    private function check(bool $ok, string $message): void
    {
        if (! $ok) {
            throw ValidationException::withMessages(['quiz' => $message]);
        }
    }

    public function validate(mixed $rows, bool $import = false): array
    {
        $this->check(is_array($rows) && array_is_list($rows) && count($rows) <= 50 && strlen(json_encode($rows, JSON_UNESCAPED_SLASHES)) <= 5000000, 'Maksimal 50 soal dan total gambar sekitar 3 MB.');
        $matches = [];
        $clean = [];
        foreach ($rows as $i => $row) {
            $error = 'Soal '.($i + 1).' · ';
            $type = $row['type'] ?? '';
            $this->check(in_array($type, ['PG', 'ESAI', 'PASANG'], true), $error.'Pilih jenis soal.');
            $parts = $row['parts'] ?? null;
            $this->check(is_array($parts) && array_is_list($parts) && count($parts) === 5, $error.'Format kolom tidak sesuai.');
            $choices = [];
            foreach ($parts as $j => &$part) {
                $text = $part['text'] ?? '';
                $image = $part['image'] ?? '';
                $this->check(is_string($text) && mb_strlen($text) <= 2000 && is_string($image), $error.'Teks maksimal 2.000 karakter.');
                if ($image !== '') {
                    $this->check((bool) preg_match('~^data:image/(png|jpeg|webp);base64,([a-zA-Z0-9+/=]+)$~D', $image, $m), $error.'Gunakan JPG, PNG atau WebP.');
                    $info = @getimagesizefromstring(base64_decode($m[2], true) ?: '');
                    $this->check($info && $info['mime'] === 'image/'.$m[1] && max($info[0], $info[1]) <= 5000, $error.'Gambar tidak valid atau terlalu besar.');
                }
                $part = ['text' => trim($text), 'image' => $image];
                if ($image || trim($text) !== '') {
                    $choices[] = $j;
                }
            }
            unset($part);
            $key = $row['key'] ?? '';
            $this->check(in_array(0, $choices), $error.'Isi pertanyaan atau gambar.');
            if ($type === 'PG') {
                $this->check(count($choices) >= 3 && in_array($key, ['A','B','C','D'], true) && in_array(ord($key)-64, $choices), $error.'Isi minimal dua pilihan dan kunci yang sesuai.');
            } elseif ($type === 'PASANG') {
                $this->check($parts[0]['image'] && $parts[1]['image'] && $choices === [0, 1], $error.'Isi gambar soal dan gambar pasangan di A saja.');
                $matches[] = $parts[1]['image'];
                $key = '';
            } else {
                $this->check($choices === [0], $error.'Kosongkan pilihan esai.');
                $key = '';
            }
            $clean[] = compact('type', 'parts', 'key');
        }
        $this->check(count(array_unique($matches)) === count($matches), 'Gambar pasangan di A harus berbeda.');
        $this->check($import || count($matches) !== 1, 'Tambahkan minimal dua pasang gambar.');
        return $clean;
    }

    public function import(string $path): array
    {
        $zip = new ZipArchive;
        $this->check($zip->open($path) === true, 'Pilih dokumen DOCX dari template.');
        $read = function (string $name) use ($zip) {
            $xml = $zip->getFromName($name, 2000001);
            $doc = new DOMDocument;
            $this->check($xml && strlen($xml) <= 2000000 && ! str_contains($xml, '<!DOCTYPE') && @$doc->loadXML($xml, LIBXML_NONET), 'Struktur DOCX tidak sesuai template.');
            return new DOMXPath($doc);
        };
        $rels = [];
        foreach ($read('word/_rels/document.xml.rels')->query('//*[local-name()="Relationship"]') as $rel) {
            $rels[$rel->getAttribute('Id')] = $rel->getAttribute('Target');
        }
        $doc = $read('word/document.xml');
        $rows = [];
        $budget = 3300000;
        foreach ($doc->query('(//*[local-name()="tbl"])[1]/*[local-name()="tr"][position()>1]') as $tr) {
            $cells = [];
            foreach ($doc->query('./*[local-name()="tc"]', $tr) as $cell) {
                $text = '';
                foreach ($doc->query('.//*[local-name()="t"]', $cell) as $node) {
                    $text .= $node->textContent;
                }
                $text = trim($text);
                $image = '';
                foreach ($doc->query('.//*[local-name()="blip"]/@*[local-name()="embed"]', $cell) as $id) {
                    $target = $rels[$id->value] ?? '';
                    $this->check(! $image && str_starts_with($target, 'media/'), 'Sisipkan satu gambar per sel.');
                    $bytes = $zip->getFromName('word/'.$target, $budget + 1);
                    $this->check($bytes && ($budget -= strlen($bytes)) >= 0, 'Total gambar maksimal sekitar 3 MB.');
                    $image = 'data:'.(@getimagesizefromstring($bytes)['mime'] ?? '').';base64,'.base64_encode($bytes);
                }
                $cells[] = compact('text', 'image');
            }
            if (! array_filter(array_column($cells, 'text'), 'strlen') && ! array_filter(array_column($cells, 'image'))) {
                continue;
            }
            $this->check(count($cells) === 7, 'Gunakan tujuh kolom sesuai template.');
            $rows[] = ['type' => strtoupper($cells[0]['text']), 'parts' => array_slice($cells, 1, 5), 'key' => strtoupper($cells[6]['text'])];
        }
        $this->check((bool) $rows, 'Tabel soal kosong. Gunakan template Word kuis materi.');
        return $this->validate($rows, true);
    }
}
