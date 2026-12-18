<?php

namespace Jidaikobo\A11yc\Validate\Check;

use DOMElement;
use DOMXPath;
use Jidaikobo\A11yc\Element\Get;
use Jidaikobo\A11yc\Element\Get\Each;
use Jidaikobo\A11yc\RuntimeConfig;
use Jidaikobo\A11yc\Validate;
use Jidaikobo\A11yc\ValidationRecorder;

class AriaAttributePermitted extends Validate
{
    private const CODE = 'aria_attribute_not_permitted';
    private const ATTRIBUTES = array('aria-checked', 'aria-pressed', 'aria-label', 'aria-labelledby');
    private const IMPLICIT_ROLES = array(
        'button' => 'button',
        'a' => 'link',
        'div' => 'generic',
        'span' => 'generic',
        'p' => 'paragraph',
    );
    private const WIDGET_ROLES = array('button', 'checkbox', 'switch', 'link');
    private const PROHIBITED = array(
        'button' => array('aria-checked'),
        'checkbox' => array('aria-pressed'),
        'switch' => array('aria-pressed'),
        'link' => array('aria-checked', 'aria-pressed'),
        'generic' => self::ATTRIBUTES,
        'paragraph' => self::ATTRIBUTES,
    );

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

        $xpath = new DOMXPath($document);
        $elements = $xpath->query(
            '//*[self::button or (self::a and @href) or self::div or self::span or self::p]'
            . '[@aria-checked or @aria-pressed or @aria-label or @aria-labelledby]'
            . '[not(ancestor::template or ancestor::noscript or ancestor::svg or ancestor::math)]'
            . '[not(self::button and ancestor::select) and not(self::div and parent::dl)]'
        );
        $ja = RuntimeConfig::defaultLang() === 'ja';
        $index = 0;
        foreach ($elements ?: array() as $element) {
            if (! $element instanceof DOMElement) {
                continue;
            }
            $explicitRole = trim($element->getAttribute('role'), " \t\r\n\f");
            $allowedRoles = $element->tagName === 'a' ? array('link') : self::WIDGET_ROLES;
            if ($explicitRole !== '' && ! in_array($explicitRole, $allowedRoles, true)) {
                continue;
            }
            $role = $explicitRole !== '' ? $explicitRole : self::IMPLICIT_ROLES[$element->tagName];
            $source = $document->saveHTML($element->cloneNode(false));
            if ($source === false) {
                continue;
            }
            $openingTag = Each::firstTag($source);
            $prohibited = array_filter(
                self::PROHIBITED[$role],
                static fn (string $attribute): bool => $element->hasAttribute($attribute)
            );
            if ($prohibited === array()) {
                ValidationRecorder::recordMachineCheck($url, self::CODE, $openingTag, 2, $runtime);
                continue;
            }

            $roleLabel = $explicitRole !== ''
                ? ($ja ? '明示ロール' : 'Explicit role')
                : ($ja ? '暗黙のロール' : 'Implicit role');
            foreach ($prohibited as $attribute) {
                ValidationRecorder::error(
                    $url,
                    self::CODE,
                    $index++,
                    $openingTag,
                    $openingTag . ' [' . $roleLabel . ' ' . $role . ' / ' . $attribute . ']',
                    $runtime
                );
            }
        }
    }
}
