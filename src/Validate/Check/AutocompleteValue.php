<?php

namespace Jidaikobo\A11yc\Validate\Check;

use DOMElement;
use DOMXPath;
use Jidaikobo\A11yc\Element\Get;
use Jidaikobo\A11yc\Validate;
use Jidaikobo\A11yc\ValidationRecorder;

class AutocompleteValue extends Validate
{
    private const CODE = 'autocomplete_value_invalid';

    // Field names grouped by the additional input type allowed by HTML.
    private const FIELDS = array(
        'text' => array(
            'name', 'honorific-prefix', 'given-name', 'additional-name', 'family-name', 'honorific-suffix',
            'nickname', 'organization-title', 'organization', 'address-line1', 'address-line2', 'address-line3',
            'address-level1', 'address-level2', 'address-level3', 'address-level4', 'country', 'country-name',
            'postal-code', 'cc-name', 'cc-given-name', 'cc-additional-name', 'cc-family-name', 'cc-number', 'cc-csc',
            'cc-type', 'transaction-currency', 'language', 'sex', 'tel-country-code', 'tel-national', 'tel-area-code',
            'tel-local', 'tel-local-prefix', 'tel-local-suffix', 'tel-extension',
        ),
        'email' => array('username', 'email'),
        'password' => array('new-password', 'current-password', 'one-time-code'),
        'url' => array('url', 'photo', 'impp'),
        'tel' => array('tel'),
        'number' => array('cc-exp-month', 'cc-exp-year', 'transaction-amount', 'bday-day', 'bday-month', 'bday-year'),
        'month' => array('cc-exp'),
        'date' => array('bday'),
        'multiline' => array('street-address'),
    );

    private const OTHER_INPUT_TYPES = array(
        'button', 'checkbox', 'color', 'datetime-local', 'file', 'hidden', 'image',
        'radio', 'range', 'reset', 'submit', 'time', 'week',
    );

    public static function check($url, $context = null, $runtime = null)
    {
        ValidationRecorder::recordMachineCheck($url, self::CODE, null, 4, $runtime);
        $html = Get::rawHtml($url, $context);
        if (stripos($html, 'autocomplete') === false) {
            return;
        }
        $document = Get::parsedHtml($html, $context);
        if ($document === null) {
            ValidationRecorder::recordMachineCheck($url, self::CODE, null, 5, $runtime);
            return;
        }

        $xpath = new DOMXPath($document);
        $controls = $xpath->query(
            '//*[@autocomplete and (self::input or self::select or self::textarea)]'
            . '[not(@disabled or ancestor-or-self::*[@hidden] or ancestor::template or ancestor::noscript)]'
        );
        $fieldTypes = array();
        foreach (self::FIELDS as $type => $fields) {
            foreach ($fields as $field) {
                $fieldTypes[$field] = $type;
            }
        }
        foreach ($controls ?: array() as $index => $control) {
            if (! $control instanceof DOMElement) {
                continue;
            }
            $type = strtolower($control->getAttribute('type'));
            if ($control->tagName === 'input' && in_array($type, self::OTHER_INPUT_TYPES, true)) {
                continue;
            }
            $value = $control->getAttribute('autocomplete');
            $tokens = preg_split('/[\t\n\f\r ]+/', strtolower($value), -1, PREG_SPLIT_NO_EMPTY) ?: array();
            if ($tokens === array() || $tokens === array('on') || $tokens === array('off')) {
                continue;
            }

            $snippet = 'autocomplete="' . $value . '"';
            ValidationRecorder::recordErrorOrPass(
                ! self::isValid($tokens, $control->tagName, $type, $fieldTypes),
                $url,
                self::CODE,
                $index,
                $snippet,
                $snippet,
                $runtime
            );
        }
    }

    /**
     * @param list<string> $tokens
     * @param array<string, string> $fieldTypes
     */
    private static function isValid(array $tokens, string $tag, string $type, array $fieldTypes): bool
    {
        if (end($tokens) === 'webauthn') {
            if ($tag === 'select') {
                return false;
            }
            array_pop($tokens);
            if ($tokens === array()) {
                return true;
            }
        }
        $field = array_pop($tokens);
        if (! isset($fieldTypes[$field])) {
            return false;
        }
        if (str_starts_with($tokens[0] ?? '', 'section-')) {
            array_shift($tokens);
        }
        if (in_array($tokens[0] ?? '', array('shipping', 'billing'), true)) {
            array_shift($tokens);
        }
        if ($field === 'email' || $field === 'impp' || $field === 'tel' || str_starts_with($field, 'tel-')) {
            if (in_array($tokens[0] ?? '', array('home', 'work', 'mobile', 'fax', 'pager'), true)) {
                array_shift($tokens);
            }
        }
        if ($tokens !== array()) {
            return false;
        }
        if ($tag !== 'input') {
            return true;
        }

        $specificTypes = array('email', 'password', 'url', 'tel', 'number', 'month', 'date');
        if (in_array($type, $specificTypes, true)) {
            return $fieldTypes[$field] === $type;
        }
        // Missing and unknown input types use the Text state. Search also accepts these field groups.
        return $fieldTypes[$field] !== 'multiline';
    }
}
