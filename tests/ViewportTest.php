<?php

declare(strict_types=1);

namespace Jidaikobo\A11yc\Tests;

use DOMDocument;
use Jidaikobo\A11yc\Analyzer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ViewportTest extends TestCase
{
    #[DataProvider('metadata')]
    public function testDetectsZoomRestrictions(string $meta, bool $partial, bool $expected): void
    {
        if (! class_exists(DOMDocument::class)) {
            self::markTestSkipped('DOM is required to inspect viewport metadata.');
        }
        $html = '<!doctype html><html lang="ja"><head><title>Viewport</title>' . $meta . '</head><body>Text</body></html>';
        foreach (array('ja', 'en') as $lang) {
            $result = (new Analyzer())->analyzeHtml($html, array(
                'checks' => array('Viewport'),
                'is_partial' => $partial,
                'lang' => $lang,
            ));
            self::assertCount((int) $expected, $result['issues']);
            if ($expected) {
                self::assertSame('user_scalable_no', $result['issues'][0]['id']);
                self::assertSame(array('1-4-4'), $result['issues'][0]['criterion_keys']);
            }
        }
    }

    public static function metadata(): array
    {
        return array(
            'disabled' => array('<meta name="viewport" content="user-scalable=no">', false, true),
            'below 200 percent' => array('<meta name="viewport" content="maximum-scale=1.5">', false, true),
            'at 200 percent' => array('<meta name="viewport" content="maximum-scale=2.0">', false, false),
            'invalid maximum' => array('<meta name="viewport" content="maximum-scale=-1">', false, false),
            'case and spaces' => array(
                '<meta content="width=device-width; USER-SCALABLE = NO" NAME="VIEWPORT">',
                false,
                true
            ),
            'other meta name' => array('<meta name="description" content="user-scalable=no">', false, false),
            'other attribute' => array('<meta name="viewport" data-value="user-scalable=no">', false, false),
            'other property' => array('<meta name="viewport" content="x-user-scalable=no">', false, false),
            'numeric scalable setting' => array('<meta name="viewport" content="user-scalable=0">', false, true),
            'legacy maximum keyword' => array('<meta name="viewport" content="maximum-scale=yes">', false, true),
            'partial analysis' => array('<meta name="viewport" content="maximum-scale=1">', true, false),
        );
    }
}
