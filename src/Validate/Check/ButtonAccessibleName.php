<?php

namespace Jidaikobo\A11yc\Validate\Check;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;
use Jidaikobo\A11yc\Element\Get;
use Jidaikobo\A11yc\Validate;
use Jidaikobo\A11yc\ValidationRecorder;

class ButtonAccessibleName extends Validate
{
    private const CODE = 'button_accessible_name_missing';

    public static function check($url, $context = null, $runtime = null)
    {
        ValidationRecorder::recordMachineCheck($url, self::CODE, null, 5, $runtime);
        $html = Get::rawHtml($url, $context);
        if (stripos($html, '<button') === false) {
            ValidationRecorder::recordMachineCheck($url, self::CODE, null, 4, $runtime);
            return;
        }
        if (! class_exists(DOMDocument::class)) {
            return;
        }

        $document = new DOMDocument();
        $parsed = $document->loadHTML(
            '<?xml encoding="UTF-8">' . $html,
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        if (! $parsed) {
            return;
        }

        $xpath = new DOMXPath($document);
        $elementsById = array();
        foreach ($xpath->query('//*[@id]') ?: array() as $element) {
            if ($element instanceof DOMElement) {
                $elementsById[$element->getAttribute('id')] ??= $element;
            }
        }
        $labelsByTarget = array();
        foreach ($document->getElementsByTagName('label') as $label) {
            if ($label->hasAttribute('for')) {
                $labelsByTarget[$label->getAttribute('for')][] = $label;
            }
        }

        ValidationRecorder::recordMachineCheck($url, self::CODE, null, 4, $runtime);
        $referenceNames = array();
        foreach ($document->getElementsByTagName('button') as $index => $button) {
            if (self::isHidden($button)) {
                continue;
            }
            $snippet = $document->saveHTML($button);
            if ($snippet === false) {
                continue;
            }
            ValidationRecorder::recordMachineCheck($url, self::CODE, null, 1, $runtime);
            $hasName = self::hasName($button, $elementsById, $labelsByTarget, $referenceNames);
            ValidationRecorder::recordErrorOrPass(! $hasName, $url, self::CODE, $index, $snippet, $snippet, $runtime);
        }
    }

    /**
     * @param array<array-key, DOMElement> $elementsById
     * @param array<array-key, list<DOMElement>> $labelsByTarget
     * @param array<array-key, bool> $referenceNames
     */
    private static function hasName(
        DOMElement $button,
        array $elementsById,
        array $labelsByTarget,
        array &$referenceNames
    ): bool {
        $ids = preg_split('/[\x09-\x0d ]+/', $button->getAttribute('aria-labelledby'), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($ids ?: array() as $id) {
            $target = $elementsById[$id] ?? null;
            if ($target !== null) {
                $referenceNames[$id] ??= self::hasTextAlternative($target, self::isHidden($target));
                if ($referenceNames[$id]) {
                    return true;
                }
            }
        }

        if (self::hasTextAlternative($button)) {
            return true;
        }
        $id = $button->getAttribute('id');
        if ($id !== '' && ($elementsById[$id] ?? null) === $button) {
            foreach ($labelsByTarget[$id] ?? array() as $label) {
                if (! self::isHidden($label) && self::hasTextAlternative($label, false, $button)) {
                    return true;
                }
            }
        }
        for ($parent = $button->parentNode; $parent instanceof DOMElement; $parent = $parent->parentNode) {
            if ($parent->tagName === 'label' && ! $parent->hasAttribute('for')) {
                return self::hasTextAlternative($parent, false, $button);
            }
        }

        return false;
    }

    private static function hasTextAlternative(
        DOMNode $node,
        bool $includeHidden = false,
        ?DOMElement $skip = null
    ): bool {
        if ($node instanceof DOMText) {
            return self::hasText($node->data);
        }
        if (! $node instanceof DOMElement || $node === $skip) {
            return false;
        }
        if (in_array($node->tagName, array('script', 'style', 'template', 'noscript', 'desc'), true)) {
            return false;
        }
        if (! $includeHidden && self::hasHiddenAttribute($node)) {
            return false;
        }
        if (self::hasText($node->getAttribute('aria-label'))) {
            return true;
        }
        if ($node->tagName === 'img' && $node->hasAttribute('alt')) {
            return self::hasText($node->getAttribute('alt'));
        }
        foreach ($node->childNodes as $child) {
            if (self::hasTextAlternative($child, $includeHidden, $skip)) {
                return true;
            }
        }

        return self::hasText($node->getAttribute('title'));
    }

    private static function isHidden(DOMElement $element): bool
    {
        for ($node = $element; $node instanceof DOMElement; $node = $node->parentNode) {
            if (self::hasHiddenAttribute($node) || in_array($node->tagName, array('template', 'noscript'), true)) {
                return true;
            }
        }

        return false;
    }

    private static function hasHiddenAttribute(DOMElement $element): bool
    {
        return $element->hasAttribute('hidden') ||
            $element->hasAttribute('inert') ||
            strtolower(trim($element->getAttribute('aria-hidden'))) === 'true' ||
            preg_match(
                '/(?:^|;)\s*(?:display\s*:\s*none|visibility\s*:\s*(?:hidden|collapse))\s*(?:!important\s*)?(?:;|$)/i',
                $element->getAttribute('style')
            ) === 1;
    }

    private static function hasText(string $value): bool
    {
        return preg_match('/[^\s\p{Z}\p{Cf}]/u', $value) === 1;
    }
}
