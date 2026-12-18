<?php

declare(strict_types=1);

namespace Jidaikobo\A11yc\Tests;

use DOMDocument;
use Jidaikobo\A11yc\Analyzer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ButtonAccessibleNameTest extends TestCase
{
    #[DataProvider('buttons')]
    public function testReportsOnlyButtonsWithoutAName(string $html, bool $expected): void
    {
        if (! class_exists(DOMDocument::class)) {
            self::markTestSkipped('DOM is required to inspect button names.');
        }
        foreach (array('ja', 'en') as $lang) {
            $result = (new Analyzer())->analyzeHtml($html, array('lang' => $lang));
            $issues = array_values(array_filter(
                $result['issues'],
                static fn (array $issue): bool => $issue['id'] === 'button_accessible_name_missing'
            ));
            self::assertCount((int) $expected, $issues);
            if ($expected) {
                self::assertSame('error', $issues[0]['type']);
                self::assertSame(array('4-1-2'), $issues[0]['criterion_keys']);
                self::assertNotEmpty($issues[0]['message']);
            }
        }
    }

    public static function buttons(): array
    {
        return array(
            'empty button' => array('<button></button>', true),
            'whitespace entities' => array('<button>&nbsp;&#x200b;</button>', true),
            'hidden decoration' => array('<button><span aria-hidden="true">+</span></button>', true),
            'description alone' => array('<span id="help">Help</span><button aria-describedby="help"></button>', true),
            'broken reference' => array('<button aria-labelledby="missing"></button>', true),
            'attribute value is not a name' => array('<button value="save"></button>', true),
            'text' => array('<button><span>保存</span></button>', false),
            'zero text' => array('<button>0</button>', false),
            'image alt' => array('<button><img src="save.png" alt="保存"></button>', false),
            'SVG title' => array('<button><svg><title>Save</title></svg></button>', false),
            'aria-label' => array('<button aria-label="Save"></button>', false),
            'hidden referenced label' => array(
                '<span id="name.1" hidden>Save</span><button aria-labelledby="missing name.1"></button>',
                false
            ),
            'associated label' => array('<label for="save">Save</label><button id="save"></button>', false),
            'wrapping label' => array('<label>Save <button></button></label>', false),
            'title fallback' => array('<button title="Save"></button>', false),
            'hidden button' => array('<div hidden><button></button></div>', false),
            'disabled but exposed' => array('<button disabled></button>', true),
            'template' => array('<template><button></button></template>', false),
            'outside scope' => array('<div role="button"></div><input type="submit">', false),
        );
    }
}
