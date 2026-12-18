<?php

declare(strict_types=1);

namespace Jidaikobo\A11yc\Tests;

use DOMDocument;
use Jidaikobo\A11yc\Analyzer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AriaAttributeValueTest extends TestCase
{
    #[DataProvider('attributes')]
    public function testReportsInvalidValues(string $html, array $expected): void
    {
        if (! class_exists(DOMDocument::class)) {
            self::markTestSkipped('DOM is required to inspect ARIA values.');
        }
        foreach (array('ja', 'en') as $lang) {
            $result = (new Analyzer())->analyzeHtml(
                $html,
                array('lang' => $lang, 'checks' => array('AriaAttributeValue'))
            );
            self::assertSame($expected, array_column($result['issues'], 'place_id'));
            foreach ($result['issues'] as $issue) {
                self::assertSame('aria_attribute_value_invalid', $issue['id']);
                self::assertSame('error', $issue['type']);
                self::assertSame(array('4-1-2'), $issue['criterion_keys']);
                self::assertNotEmpty($issue['message']);
            }
        }
    }

    public static function attributes(): array
    {
        return array(
            'invalid boolean' => array('<button aria-expanded="yes">Open</button>', array('aria-expanded="yes"')),
            'valid boolean' => array('<button aria-expanded="false">Open</button>', array()),
            'multiple errors on one element' => array(
                '<button aria-expanded="mixed" aria-haspopup="tooltip">Open</button>',
                array('aria-expanded="mixed"', 'aria-haspopup="tooltip"')
            ),
            'valid enumerated and tristate values' => array(
                '<button aria-haspopup="dialog" aria-pressed="mixed">Open</button>',
                array()
            ),
            'uppercase and surrounding whitespace' => array('<p ARIA-LIVE=" POLITE ">Status</p>', array()),
            'HTML entities' => array('<button aria-expanded="tr&#117;e">Open</button>', array()),
            'optional state' => array('<button aria-expanded="undefined">Open</button>', array()),
            'invalid undefined token' => array('<input aria-required=undefined>', array('aria-required="undefined"')),
            'empty attribute' => array('<button aria-expanded="">Open</button>', array()),
            'references and free text' => array(
                '<button aria-label="Open" aria-labelledby="missing" aria-controls="panel">Open</button>',
                array()
            ),
            'template and comments' => array(
                '<template><button aria-expanded="yes">Open</button></template><!-- <p aria-live="loud"> -->',
                array()
            ),
        );
    }
}
