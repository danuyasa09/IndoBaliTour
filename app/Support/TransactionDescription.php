<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class TransactionDescription
{
    public static function sanitize(string $html): string
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', LIBXML_HTML_NODEFDTD | LIBXML_NONET);
            $body = $document->getElementsByTagName('body')->item(0);
            if (!$body) {
                return '';
            }
            self::clean($body);

            return implode('', array_map(fn ($node) => $document->saveHTML($node), iterator_to_array($body->childNodes)));
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private static function clean(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if (!$node instanceof DOMElement) {
                if ($node->nodeType !== XML_TEXT_NODE) {
                    $parent->removeChild($node);
                }
                continue;
            }
            $tag = strtolower($node->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template'], true)) {
                $parent->removeChild($node);
                continue;
            }
            self::clean($node);
            if (!in_array($tag, ['div', 'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'ul', 'ol', 'li', 'blockquote', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'a', 'img', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'span'], true)) {
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }
            foreach (iterator_to_array($node->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                $urlAttribute = ($tag === 'a' && $name === 'href') || ($tag === 'img' && $name === 'src');
                $safeUrl = preg_match('~^https?://~i', $attribute->value) || preg_match('~^/(?!/)~', $attribute->value);
                if (!(in_array($name, ['title', 'alt'], true) || ($urlAttribute && $safeUrl))) {
                    $node->removeAttribute($attribute->name);
                }
            }
            if ($tag === 'a') {
                $node->setAttribute('target', '_blank');
                $node->setAttribute('rel', 'noopener noreferrer');
            }
            if ($tag === 'img') {
                $node->setAttribute('style', 'max-width:100%;height:auto');
            }
        }
    }

    public static function plain(string $html): string
    {
        $text = html_entity_decode(strip_tags(preg_replace('~</(?:p|div|li|tr)>|<br\s*/?>~i', ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(str_replace("\u{00A0}", ' ', $text));
    }
}
