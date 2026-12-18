<?php

namespace Jidaikobo\A11yc\Validate\Check;

use DOMElement;
use DOMXPath;
use Jidaikobo\A11yc\Element\Get;
use Jidaikobo\A11yc\Validate;
use Jidaikobo\A11yc\ValidationRecorder;

class AriaAttributeValue extends Validate
{
    private const CODE = 'aria_attribute_value_invalid';
    private const BOOLEAN = array('true', 'false');
    private const OPTIONAL_BOOLEAN = array('true', 'false', 'undefined');
    private const TRISTATE = array('true', 'false', 'mixed', 'undefined');

    private const VALUES = array(
        'aria-expanded' => self::OPTIONAL_BOOLEAN,
        'aria-hidden' => self::OPTIONAL_BOOLEAN,
        'aria-selected' => self::OPTIONAL_BOOLEAN,
        'aria-pressed' => self::TRISTATE,
        'aria-checked' => self::TRISTATE,
        'aria-disabled' => self::BOOLEAN,
        'aria-required' => self::BOOLEAN,
        'aria-busy' => self::BOOLEAN,
        'aria-haspopup' => array('false', 'true', 'menu', 'listbox', 'tree', 'grid', 'dialog'),
        'aria-live' => array('off', 'polite', 'assertive'),
        'aria-orientation' => array('horizontal', 'vertical', 'undefined'),
    );

    public static function check($url, $context = null, $runtime = null)
    {
        $html = Get::rawHtml($url, $context);
        ValidationRecorder::recordMachineCheck($url, self::CODE, null, 4, $runtime);
        if (stripos($html, 'aria-') === false) {
            return;
        }
        $document = Get::parsedHtml($html, $context);
        if ($document === null) {
            ValidationRecorder::recordMachineCheck($url, self::CODE, null, 5, $runtime);
            return;
        }

        $attributes = '@' . implode(' or @', array_keys(self::VALUES));
        $xpath = new DOMXPath($document);
        $elements = $xpath->query("//*[($attributes) and not(ancestor::template or ancestor::noscript)]");
        $index = 0;
        foreach ($elements ?: array() as $element) {
            if (! $element instanceof DOMElement) {
                continue;
            }
            foreach (self::VALUES as $attribute => $allowed) {
                $value = $element->getAttribute($attribute);
                $token = strtolower(trim($value, " \t\r\n\f"));
                if ($token === '') {
                    continue;
                }
                $snippet = $attribute . '="' . $value . '"';
                ValidationRecorder::recordErrorOrPass(
                    ! in_array($token, $allowed, true),
                    $url,
                    self::CODE,
                    $index++,
                    $snippet,
                    $snippet . ' (' . implode(', ', $allowed) . ')',
                    $runtime
                );
            }
        }
    }
}
