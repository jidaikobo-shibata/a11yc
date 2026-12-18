<?php

namespace Jidaikobo\A11yc\Validate\Check;

use DOMElement;
use DOMXPath;
use Jidaikobo\A11yc\Element\Get;
use Jidaikobo\A11yc\Element\Get\Each;
use Jidaikobo\A11yc\Validate;
use Jidaikobo\A11yc\ValidationRecorder;

class AriaAttributeOnProhibitedElement extends Validate
{
    private const CODE = 'aria_attributes_prohibited_on_element';
    // ARIA in HTML: https://www.w3.org/TR/html-aria/#docconformance
    private const ELEMENTS = array('meta', 'link', 'script', 'style', 'source', 'col', 'colgroup', 'input');

    public static function check($url, $context = null, $runtime = null)
    {
        ValidationRecorder::recordMachineCheck($url, self::CODE, null, 4, $runtime);
        $html = Get::rawHtml($url, $context);
        if (stripos($html, 'aria-') === false) {
            return;
        }
        $document = Get::parsedHtml($html, $context);
        if ($document === null) {
            ValidationRecorder::recordMachineCheck($url, self::CODE, null, 5, $runtime);
            return;
        }

        $tagNames = 'self::' . implode(' or self::', self::ELEMENTS);
        $xpath = new DOMXPath($document);
        $elements = $xpath->query(
            "//*[$tagNames][not(ancestor::template or ancestor::noscript or ancestor::svg or ancestor::math)]"
        );
        foreach ($elements ?: array() as $index => $element) {
            if (! $element instanceof DOMElement) {
                continue;
            }
            if ($element->tagName === 'input' && strcasecmp($element->getAttribute('type'), 'hidden') !== 0) {
                continue;
            }

            $attributes = array();
            foreach ($element->attributes as $attribute) {
                if (str_starts_with($attribute->nodeName, 'aria-')) {
                    $attributes[] = $attribute->nodeName;
                }
            }
            if ($attributes === array()) {
                continue;
            }

            $source = $document->saveHTML($element->cloneNode(false));
            if ($source === false) {
                continue;
            }
            $openingTag = Each::firstTag($source);
            ValidationRecorder::error(
                $url,
                self::CODE,
                $index,
                $openingTag,
                $openingTag . ' [' . implode(', ', $attributes) . ']',
                $runtime
            );
        }
    }
}
