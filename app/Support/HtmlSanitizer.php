<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    /** @var array<int, string> */
    private const ALLOWED_TAGS = [
        'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'strike',
        'h2', 'h3', 'ul', 'ol', 'li', 'blockquote', 'a', 'div', 'span',
    ];

    /**
     * Sanitize rich-text HTML using a strict tag & attribute allowlist (OWASP XSS prevention).
     */
    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        // Plain text without HTML tags: wrap lines in <p>
        if ($html === strip_tags($html)) {
            $paragraphs = array_filter(
                array_map('trim', preg_split("/\r\n|\n|\r/", $html) ?: []),
                fn (string $p): bool => $p !== ''
            );

            return implode('', array_map(fn (string $p): string => '<p>'.e($p).'</p>', $paragraphs));
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="tb-sanitize-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('tb-sanitize-root');
        if (! $root) {
            return '<p>'.e(strip_tags($html)).'</p>';
        }

        self::sanitizeNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private static function sanitizeNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! ($child instanceof DOMElement)) {
                continue;
            }

            $tag = strtolower($child->tagName);

            // Completely drop dangerous elements and their inner contents
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'form'], true)) {
                $node->removeChild($child);

                continue;
            }

            // Recurse first
            self::sanitizeNode($child);

            // Unwrap disallowed non-dangerous tags (keep text)
            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            // Strip all attributes except safe href (on <a>) and safe text-align style
            $attrsToRemove = [];
            foreach ($child->attributes as $attr) {
                $name = strtolower($attr->nodeName);
                $val = trim($attr->nodeValue);

                if ($tag === 'a' && $name === 'href') {
                    if (! preg_match('/^(https?:\/\/|mailto:|\/)/i', $val)) {
                        $attrsToRemove[] = $attr->nodeName;
                    }
                } elseif ($name === 'style' && preg_match('/^text-align\s*:\s*(left|center|right|justify)\s*;?$/i', $val, $m)) {
                    $child->setAttribute('style', 'text-align: '.strtolower($m[1]).';');
                } else {
                    $attrsToRemove[] = $attr->nodeName;
                }
            }

            foreach ($attrsToRemove as $attrName) {
                $child->removeAttribute($attrName);
            }

            if ($tag === 'a' && $child->hasAttribute('href')) {
                $child->setAttribute('rel', 'noopener noreferrer');
                $child->setAttribute('target', '_blank');
            }
        }
    }
}

