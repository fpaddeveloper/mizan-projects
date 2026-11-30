<?php

namespace App\Campaigns;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Keeps only the formatting the app can show from the admin's rich text editor:
 * headings, paragraphs, bold, italic, strikethrough, lists, quotes, code blocks,
 * stat boxes (<dl>, one "Label: Value" per line) and web links. Every other tag is unwrapped (its text stays) and every attribute
 * except a link's http(s) address is dropped, so nothing in it can run.
 */
class RichText
{
    private const KEEP = [
        'p', 'div', 'br', 'h1', 'h2', 'h3', 'strong', 'b', 'em', 'i', 'u', 'del', 's',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'dl', 'a',
    ];

    // Removed together with everything inside them
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math', 'head', 'title', 'figure', 'img'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $doc->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }
        self::cleanChildren($body);

        $out = '';
        foreach ($body->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return self::isBlank($out) ? '' : trim($out);
    }

    /** True when there is no text to show, e.g. "<div><br></div>". */
    public static function isBlank(?string $html): bool
    {
        return trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5), " \t\n\r\0\x0B\u{A0}") === '';
    }

    private static function cleanChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof DOMElement) {
                self::cleanElement($node);
            } elseif ($node->nodeType !== XML_TEXT_NODE) {
                // Comments, processing instructions, CDATA
                $parent->removeChild($node);
            }
        }
    }

    private static function cleanElement(DOMElement $el): void
    {
        $tag = strtolower($el->tagName);
        if (in_array($tag, self::DROP, true)) {
            $el->parentNode->removeChild($el);

            return;
        }

        self::cleanChildren($el);

        if (! in_array($tag, self::KEEP, true)) {
            // Keep the text, lose the tag
            while ($el->firstChild) {
                $el->parentNode->insertBefore($el->firstChild, $el);
            }
            $el->parentNode->removeChild($el);

            return;
        }

        $href = $tag === 'a' ? self::safeUrl($el->getAttribute('href')) : null;
        foreach (iterator_to_array($el->attributes) as $attr) {
            $el->removeAttribute($attr->nodeName);
        }
        if ($href !== null) {
            $el->setAttribute('href', $href);
        }
    }

    /** Only http(s) links; anything else (javascript:, data:, relative) is dropped. */
    public static function safeUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || strlen($url) > 2048 || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        return in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true) ? $url : null;
    }
}
