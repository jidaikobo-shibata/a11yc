<?php

namespace Jidaikobo\A11yc\Validate\Check;

use DOMElement;
use DOMXPath;
use Jidaikobo\A11yc\Element\Get;
use Jidaikobo\A11yc\Validate;
use Jidaikobo\A11yc\ValidationRecorder;

class AriaReferenceTarget extends Validate
{
    private const CODE = 'aria_reference_target_missing';
    private const ATTRIBUTES = array('aria-labelledby', 'aria-describedby');

    public static function check($url, $context = null, $runtime = null)
    {
        ValidationRecorder::recordMachineCheck($url, self::CODE, null, 4, $runtime);
        $html = Get::rawHtml($url, $context);
        if (stripos($html, 'aria-labelledby') === false && stripos($html, 'aria-describedby') === false) {
            return;
        }
        $document = Get::parsedHtml($html, $context);
        if ($document === null) {
            ValidationRecorder::recordMachineCheck($url, self::CODE, null, 5, $runtime);
            return;
        }

        $xpath = new DOMXPath($document);
        $ids = array();
        foreach ($xpath->query('//*[@id][not(ancestor::template or ancestor::noscript)]') ?: array() as $element) {
            if ($element instanceof DOMElement) {
                $ids[$element->getAttribute('id')] = true;
            }
        }

        $targets = $xpath->query(
            '//*[@aria-labelledby or @aria-describedby][not(ancestor::template or ancestor::noscript)]'
        );
        $index = 0;
        foreach ($targets ?: array() as $target) {
            if (! $target instanceof DOMElement) {
                continue;
            }
            foreach (self::ATTRIBUTES as $attribute) {
                $value = $target->getAttribute($attribute);
                $references = preg_split('/[\t\n\f\r ]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: array();
                if ($references === array()) {
                    continue;
                }
                $missing = array_unique(array_filter($references, static fn (string $id): bool => ! isset($ids[$id])));
                $snippet = $attribute . '="' . $value . '"';
                ValidationRecorder::recordErrorOrPass(
                    $missing !== array(),
                    $url,
                    self::CODE,
                    $index++,
                    $snippet,
                    $snippet . ' (' . implode(', ', $missing) . ')',
                    $runtime
                );
            }
        }
    }
}
