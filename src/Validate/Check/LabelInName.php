<?php

namespace Jidaikobo\A11yc\Validate\Check;

use DOMElement;
use DOMXPath;
use Jidaikobo\A11yc\Element\Get;
use Jidaikobo\A11yc\Validate;
use Jidaikobo\A11yc\ValidationRecorder;
use Normalizer;

class LabelInName extends Validate
{
    private const CODE = 'visible_label_missing_from_name';

    public static function check($url, $context = null, $runtime = null)
    {
        ValidationRecorder::recordMachineCheck($url, self::CODE, null, 4, $runtime);
        $html = Get::rawHtml($url, $context);
        if (stripos($html, 'aria-label') === false) {
            return;
        }
        $document = Get::parsedHtml($html, $context);
        if ($document === null) {
            ValidationRecorder::recordMachineCheck($url, self::CODE, null, 5, $runtime);
            return;
        }

        $xpath = new DOMXPath($document);
        // Plain-text controls allow comparison without guessing which descendants form the visual label.
        $controls = $xpath->query(
            '//*[self::button or (self::a and @href)][@aria-label][not(*)]'
            . '[not(@role) or @role="button" or @role="link"]'
            . '[not(ancestor-or-self::*[@hidden or @inert or @aria-hidden="true" or self::template or self::noscript])]'
        );
        foreach ($controls ?: array() as $index => $control) {
            if (
                ! $control instanceof DOMElement ||
                trim($control->getAttribute('aria-labelledby'), " \t\r\n\f") !== ''
            ) {
                continue;
            }

            $name = self::normalize($control->getAttribute('aria-label'));
            $label = self::normalize($control->textContent);
            if ($name === '' || preg_match('/[\p{L}\p{N}]/u', $label) !== 1) {
                continue;
            }

            $snippet = $document->saveHTML($control);
            if ($snippet === false) {
                continue;
            }
            ValidationRecorder::recordErrorOrPass(
                ! str_contains($name, $label),
                $url,
                self::CODE,
                $index,
                $snippet,
                $snippet,
                $runtime
            );
        }
    }

    private static function normalize(string $text): string
    {
        $normalized = Normalizer::normalize($text, Normalizer::FORM_C);
        $text = $normalized === false ? $text : $normalized;
        $text = preg_replace('/\p{P}+/u', '', $text) ?? $text;
        $text = preg_replace('/[\s\p{Z}]+/u', ' ', $text) ?? $text;
        return mb_strtolower(trim($text), 'UTF-8');
    }
}
