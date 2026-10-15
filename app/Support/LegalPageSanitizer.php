<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use RuntimeException;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class LegalPageSanitizer
{
    public function sanitize(string $html): string
    {
        $config = new HtmlSanitizerConfig;
        foreach ([
            'h2', 'h3', 'h4', 'p', 'ul', 'ol', 'li', 'strong', 'em',
            'blockquote', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th',
            'td', 'br', 'hr',
        ] as $element) {
            $config = $config->allowElement($element);
        }

        $config = $config
            ->allowElement('a', ['href', 'title', 'rel'])
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks();

        $cleanHtml = (new HtmlSanitizer($config))->sanitize($html);
        [$document, $container] = $this->parseFragment($cleanHtml);
        $xpath = new DOMXPath($document);
        $headingIndex = 0;

        foreach ($xpath->query('.//a', $container) ?: [] as $link) {
            if ($link instanceof DOMElement) {
                $link->setAttribute('rel', 'noopener noreferrer');
            }
        }

        foreach ($xpath->query('.//h2', $container) ?: [] as $heading) {
            if ($heading instanceof DOMElement) {
                $heading->setAttribute('id', 'legal-section-'.(++$headingIndex));
            }
        }

        return $this->serializeChildren($document, $container);
    }

    /**
     * @return list<array{id: string, title: string}>
     */
    public function tableOfContents(string $sanitizedHtml): array
    {
        [$document, $container] = $this->parseFragment($sanitizedHtml);
        $xpath = new DOMXPath($document);
        $items = [];

        foreach ($xpath->query('.//h2', $container) ?: [] as $heading) {
            if (! $heading instanceof DOMElement) {
                continue;
            }

            $title = trim((string) preg_replace('/\s+/u', ' ', $heading->textContent));
            $id = $heading->getAttribute('id');

            if ($title !== '' && $id !== '') {
                $items[] = ['id' => $id, 'title' => $title];
            }
        }

        return $items;
    }

    /**
     * @return array{DOMDocument, DOMElement}
     */
    private function parseFragment(string $html): array
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorMode = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadHTML(
                '<?xml encoding="utf-8" ?><div id="legal-content-wrapper">'.$html.'</div>',
                LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING,
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);
        }

        $container = $loaded ? $document->getElementById('legal-content-wrapper') : null;

        if (! $container instanceof DOMElement) {
            throw new RuntimeException('Unable to parse sanitized legal page content.');
        }

        return [$document, $container];
    }

    private function serializeChildren(DOMDocument $document, DOMElement $container): string
    {
        $output = '';

        foreach ($container->childNodes as $child) {
            if ($child instanceof DOMNode) {
                $serialized = $document->saveHTML($child);

                if ($serialized === false) {
                    throw new RuntimeException('Unable to serialize sanitized legal page content.');
                }

                $output .= $serialized;
            }
        }

        return $output;
    }
}
