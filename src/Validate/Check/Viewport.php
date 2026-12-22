<?php

namespace Jidaikobo\A11yc\Validate\Check;

use Jidaikobo\A11yc\Element\Get;
use Jidaikobo\A11yc\Validate;
use Jidaikobo\A11yc\ValidationRecorder;

class Viewport extends Validate
{
    private const CODE = 'user_scalable_no';

    public static function check($url, $context = null, $runtime = null)
    {
        ValidationRecorder::recordMachineCheck($url, self::CODE, null, 5, $runtime);
        if (Validate::isPartialRun($runtime)) {
            return;
        }

        $document = Get::parsedHtml(Get::rawHtml($url, $context), $context);
        if ($document === null) {
            return;
        }

        ValidationRecorder::recordMachineCheck($url, self::CODE, null, 1, $runtime);
        foreach ($document->getElementsByTagName('meta') as $index => $meta) {
            if (strcasecmp($meta->getAttribute('name'), 'viewport') !== 0) {
                continue;
            }
            $content = $meta->getAttribute('content');
            $snippet = $document->saveHTML($meta);
            if ($snippet === false) {
                continue;
            }
            ValidationRecorder::recordErrorOrPass(
                self::limitsZoom($content),
                $url,
                self::CODE,
                $index,
                $snippet,
                $snippet,
                $runtime
            );
        }
    }

    private static function limitsZoom(string $content): bool
    {
        // Read complete name/value pairs so an unrelated property cannot trigger the check.
        preg_match_all(
            '/(?<![^\s,;])([^\s,;=]++)\s*=\s*([^\s,;=]+)/',
            strtolower($content),
            $pairs,
            PREG_SET_ORDER
        );
        $properties = array();
        foreach ($pairs as $pair) {
            $properties[$pair[1]] = $pair[2];
        }

        $maximum = $properties['maximum-scale'] ?? '';
        return in_array($properties['user-scalable'] ?? '', array('no', '0'), true)
            || $maximum === 'yes'
            || (is_numeric($maximum) && (float) $maximum >= 0 && (float) $maximum < 2);
    }
}
