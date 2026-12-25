<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

class MaterialHtmlSanitizer
{
    private const DROP_ELEMENTS = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'input',
        'button', 'textarea', 'select', 'option', 'svg', 'math', 'meta',
        'link', 'base', 'noscript', 'template',
    ];

    private const ALLOWED_TAGS = [
        'p', 'br', 'div', 'span', 'h1', 'h2', 'h3', 'h4',
        'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'sub', 'sup',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'hr',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'a', 'img', 'figure', 'figcaption',
    ];

    private const ALLOWED_CLASSES = [
        'csbi-callout',
        'csbi-callout-info',
        'csbi-callout-tip',
        'csbi-callout-warn',
        'csbi-callout-title',
        'csbi-table',
        'csbi-table-wrap',
        'csbi-editor-img',
        'csbi-align-left',
        'csbi-align-center',
        'csbi-align-right',
        'csbi-img-sm',
        'csbi-img-md',
        'csbi-img-lg',
        'csbi-img-full',
    ];

    public function looksLikeHtml(?string $value): bool
    {
        return is_string($value) && preg_match('/<[a-zA-Z][\w:-]*(?:\s[^>]*)?>/', $value) === 1;
    }

    public function sanitize(?string $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        if (! $this->looksLikeHtml($trimmed)) {
            return $trimmed;
        }

        $previousErrorSetting = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__csbi_root">'.$trimmed.'</div></body></html>';
        $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorSetting);

        $root = $doc->getElementById('__csbi_root');
        if (! $root) {
            return null;
        }

        $this->sanitizeChildren($root, $doc);

        $html = '';
        foreach ($root->childNodes as $child) {
            $html .= $doc->saveHTML($child);
        }

        $html = trim($html);
        if (! $this->hasMeaningfulContent($html)) {
            return null;
        }

        return $html;
    }

    public function toDisplayHtml(?string $body, bool $studentContext = false): string
    {
        if (! is_string($body) || trim($body) === '') {
            return '';
        }

        if (! $this->looksLikeHtml($body)) {
            return '<div class="csbi-plain-body whitespace-pre-wrap">'.nl2br(e($body), false).'</div>';
        }

        $sanitized = $this->sanitize($body);
        if ($sanitized === null) {
            return '';
        }

        if ($studentContext) {
            $sanitized = str_replace('/admin/materi/editor-gambar/', '/siswa/materi/editor-gambar/', $sanitized);
        }

        return $this->wrapTablesForDisplay($sanitized);
    }

    public function toEditorHtml(?string $body): string
    {
        if (! is_string($body) || trim($body) === '') {
            return '';
        }

        if (! $this->looksLikeHtml($body)) {
            $paragraphs = preg_split("/\r\n\r\n|\n\n|\r\r/", trim($body)) ?: [trim($body)];

            return collect($paragraphs)
                ->map(fn (string $p): string => '<p>'.nl2br(e(trim($p)), false).'</p>')
                ->implode('');
        }

        $sanitized = $this->sanitize($body) ?? '';

        return str_replace('/siswa/materi/editor-gambar/', '/admin/materi/editor-gambar/', $sanitized);
    }

    public function excerpt(?string $body, int $limit = 100): string
    {
        if (! is_string($body) || trim($body) === '') {
            return '';
        }

        if (! $this->looksLikeHtml($body)) {
            return (string) str($body)->squish()->limit($limit);
        }

        $spaced = preg_replace('/<\/(?:p|div|h[1-4]|li|tr|blockquote|pre)>|<br\s*\/?>|<hr\s*\/?>/i', ' ', $body) ?? $body;
        $text = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return (string) str($text)->squish()->limit($limit);
    }

    /**
     * Extract stored local filenames referenced inside sanitized HTML body.
     *
     * @return list<string>
     */
    public function extractEditorImageFiles(?string $body): array
    {
        if (! is_string($body) || $body === '') {
            return [];
        }

        if (! preg_match_all('~/(?:admin|siswa)/materi/editor-gambar/([A-Za-z0-9._-]+)~', $body, $matches)) {
            return [];
        }

        return array_values(array_unique($matches[1]));
    }

    private function sanitizeChildren(DOMNode $parent, DOMDocument $doc): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $node) {
            if ($node instanceof DOMText) {
                continue;
            }

            if (! $node instanceof DOMElement) {
                $parent->removeChild($node);
                continue;
            }

            $tag = strtolower($node->tagName);

            if (in_array($tag, self::DROP_ELEMENTS, true)) {
                $parent->removeChild($node);
                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                $this->sanitizeChildren($node, $doc);
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            if ($tag === 'div' && in_array('csbi-table-wrap', preg_split('/\s+/', trim($node->getAttribute('class'))) ?: [], true)) {
                $this->sanitizeChildren($node, $doc);
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            $this->sanitizeAttributes($node, $tag);

            if ($tag === 'img' && ! $node->hasAttribute('src')) {
                $parent->removeChild($node);
                continue;
            }

            $this->sanitizeChildren($node, $doc);
        }
    }

    private function sanitizeAttributes(DOMElement $node, string $tag): void
    {
        $existing = [];
        foreach ($node->attributes as $attr) {
            $existing[$attr->name] = $attr->value;
        }

        foreach (array_keys($existing) as $name) {
            $node->removeAttribute($name);
        }

        if ($tag === 'a') {
            $href = trim((string) ($existing['href'] ?? ''));
            if ($this->isSafeLinkHref($href)) {
                $node->setAttribute('href', $href);
                if (preg_match('~^https?://~i', $href)) {
                    $node->setAttribute('target', '_blank');
                    $node->setAttribute('rel', 'noopener noreferrer');
                }
            }
            if (! empty($existing['title'])) {
                $node->setAttribute('title', mb_substr(trim((string) $existing['title']), 0, 200));
            }
        }

        if ($tag === 'img') {
            $src = $this->normalizeImageSrc((string) ($existing['src'] ?? ''));
            if ($src !== null) {
                $node->setAttribute('src', $src);
                $node->setAttribute('alt', mb_substr(trim((string) ($existing['alt'] ?? '')), 0, 255));
                $node->setAttribute('loading', 'lazy');
            }
        }

        if (in_array($tag, ['td', 'th'], true)) {
            foreach (['colspan', 'rowspan'] as $spanAttr) {
                $val = (int) ($existing[$spanAttr] ?? 0);
                if ($val >= 2 && $val <= 20) {
                    $node->setAttribute($spanAttr, (string) $val);
                }
            }
        }

        if (! empty($existing['class'])) {
            $tokens = preg_split('/\s+/', trim((string) $existing['class'])) ?: [];
            $safeClasses = array_values(array_intersect($tokens, self::ALLOWED_CLASSES));
            if ($safeClasses !== []) {
                $node->setAttribute('class', implode(' ', array_unique($safeClasses)));
            }
        }

        if (! empty($existing['style'])) {
            $safeStyle = $this->sanitizeStyle((string) $existing['style'], $tag);
            if ($safeStyle !== '') {
                $node->setAttribute('style', $safeStyle);
            }
        }
    }

    private function isSafeLinkHref(string $href): bool
    {
        if ($href === '') {
            return false;
        }

        if (str_starts_with($href, '#') || (str_starts_with($href, '/') && ! str_starts_with($href, '//'))) {
            return true;
        }

        return preg_match('~^(?:https?://|mailto:)~i', $href) === 1;
    }

    private function normalizeImageSrc(string $src): ?string
    {
        $src = trim($src);
        if ($src === '') {
            return null;
        }

        if (preg_match('~^/(?:admin|siswa)/materi/editor-gambar/([A-Za-z0-9._-]+)$~', $src, $match)) {
            return '/admin/materi/editor-gambar/'.$match[1];
        }

        if (preg_match('~^https://[^\s"\'<>]+$~i', $src)) {
            return $src;
        }

        return null;
    }

    private function sanitizeStyle(string $rawStyle, string $tag): string
    {
        if (preg_match('/url\s*\(|expression\s*\(|@import|javascript:/i', $rawStyle)) {
            return '';
        }

        $safe = [];
        foreach (explode(';', $rawStyle) as $declaration) {
            if (! str_contains($declaration, ':')) {
                continue;
            }
            [$prop, $val] = array_map('trim', explode(':', $declaration, 2));
            $prop = strtolower($prop);
            $valClean = preg_replace('/\s+/', ' ', $val) ?? '';

            $allowed = match ($prop) {
                'text-align' => preg_match('/^(left|center|right|justify)$/i', $valClean) === 1,
                'color', 'background-color' => preg_match('/^(transparent|#[0-9a-f]{3,8}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\))$/i', $valClean) === 1,
                'font-size' => preg_match('/^(?:(?:1[0-9]|2[0-9]|3[0-6])px|(?:0\.[7-9]\d*|1(?:\.\d+)?|2(?:\.[0-5]\d*)?)rem|small|medium|large|x-large)$/i', $valClean) === 1,
                'font-weight' => preg_match('/^(normal|bold|[1-9]00)$/i', $valClean) === 1,
                'font-style' => preg_match('/^(normal|italic)$/i', $valClean) === 1,
                'text-decoration' => preg_match('/^(none|underline|line-through)$/i', $valClean) === 1,
                'width' => $tag === 'img' || $tag === 'table' || $tag === 'td' || $tag === 'th'
                    ? preg_match('/^(?:100|[1-9]?\d)%$|^(?:[1-9]\d{1,2}|1[0-2]\d{2})px$/i', $valClean) === 1
                    : false,
                'margin-left' => preg_match('/^\d{1,3}px$/i', $valClean) === 1,
                default => false,
            };

            if ($allowed) {
                $safe[$prop] = $prop.': '.$valClean;
            }
        }

        return implode('; ', $safe);
    }

    private function hasMeaningfulContent(string $html): bool
    {
        if ($html === '') {
            return false;
        }

        if (preg_match('/<(?:img|table|hr)\b/i', $html) === 1) {
            return true;
        }

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\x{00A0}\s]+/u', '', $text) ?? '';

        return $text !== '';
    }

    private function wrapTablesForDisplay(string $html): string
    {
        return preg_replace('/(<table\b[^>]*>.*?<\/table>)/is', '<div class="csbi-table-wrap">$1</div>', $html) ?? $html;
    }
}
