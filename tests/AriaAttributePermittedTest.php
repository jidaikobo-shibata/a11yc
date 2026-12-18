<?php

declare(strict_types=1);

namespace Jidaikobo\A11yc\Tests;

use DOMDocument;
use Jidaikobo\A11yc\Analyzer;
use Jidaikobo\A11yc\Validate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AriaAttributePermittedTest extends TestCase
{
    public function testPermittedAttributeDoesNotOverwriteAFailure(): void
    {
        if (! class_exists(DOMDocument::class)) {
            self::markTestSkipped('DOM is required to inspect role and attribute combinations.');
        }

        $tag = '<button aria-checked="true" aria-label="Bold">';
        $result = Validate::html('about:blank', $tag . '</button>', array('AriaAttributePermitted'));
        self::assertSame(-1, $result['machine_checks']['aria_attribute_not_permitted'][$tag]);
    }

    #[DataProvider('markup')]
    public function testChecksPermittedAttributes(string $html, array $expected): void
    {
        if (! class_exists(DOMDocument::class)) {
            self::markTestSkipped('DOM is required to inspect role and attribute combinations.');
        }

        foreach (array('ja', 'en') as $lang) {
            $analysis = (new Analyzer())->analyzeHtml(
                $html,
                array('lang' => $lang, 'checks' => array('AriaAttributePermitted'))
            );
            self::assertCount(count($expected), $analysis['issues']);
            foreach ($analysis['issues'] as $index => $issue) {
                list($role, $attribute, $explicit) = $expected[$index];
                $roleLabel = $explicit
                    ? ($lang === 'ja' ? '明示ロール' : 'Explicit role')
                    : ($lang === 'ja' ? '暗黙のロール' : 'Implicit role');
                self::assertSame('aria_attribute_not_permitted', $issue['id']);
                self::assertSame('error', $issue['type']);
                self::assertSame(array('4-1-2'), $issue['criterion_keys']);
                self::assertStringEndsWith("[$roleLabel $role / $attribute]", $issue['snippet']);
            }
        }
    }

    public static function markup(): array
    {
        return array(
            'button with checked state' => array(
                '<button aria-checked="true">Bold</button>',
                array(array('button', 'aria-checked', false))
            ),
            'native toggle button' => array('<button aria-pressed="true">Bold</button>', array()),
            'switch overrides native button' => array('<button role="switch" aria-checked="false">Alerts</button>', array()),
            'pressed state on a switch' => array(
                '<div role="switch" aria-checked="false" aria-pressed="false">Alerts</div>',
                array(array('switch', 'aria-pressed', true))
            ),
            'mixed checkbox' => array('<div role="checkbox" aria-checked="mixed">Select all</div>', array()),
            'link with pressed state' => array(
                '<a href="/help" aria-pressed="true">Help</a>',
                array(array('link', 'aria-pressed', false))
            ),
            'generic cannot be named' => array(
                '<div aria-label="Search">Search</div>',
                array(array('generic', 'aria-label', false))
            ),
            'paragraph with checked state' => array(
                '<p aria-checked="true">Checked</p>',
                array(array('paragraph', 'aria-checked', false))
            ),
            'paragraph with two name attributes' => array(
                '<p aria-label="Help" aria-labelledby="help">Help</p>',
                array(array('paragraph', 'aria-label', false), array('paragraph', 'aria-labelledby', false))
            ),
            'explicitly named button' => array('<div role="button" aria-label="Search">Search</div>', array()),
            'empty prohibited attribute' => array(
                '<button aria-checked="">Bold</button>',
                array(array('button', 'aria-checked', false))
            ),
            'undefined prohibited attribute' => array(
                '<button aria-checked="undefined">Bold</button>',
                array(array('button', 'aria-checked', false))
            ),
            'role list is out of scope' => array('<button role="switch checkbox" aria-checked="true"></button>', array()),
            'unknown role is out of scope' => array('<button role="custom" aria-checked="true"></button>', array()),
            'tab is out of scope' => array('<button role="tab" aria-selected="true">Settings</button>', array()),
            'native checkbox is out of scope' => array('<input type="checkbox" checked>', array()),
            'other attribute is out of scope' => array('<button aria-expanded="yes">Open</button>', array()),
            'button in select' => array('<select><button aria-checked="true">Open</button></select>', array()),
            'description list wrapper' => array('<dl><div aria-label="Pair"><dt>A</dt><dd>B</dd></div></dl>', array()),
            'link without href' => array('<a aria-checked="true">Help</a>', array()),
            'template content' => array('<template><button aria-checked="true"></button></template>', array()),
        );
    }
}
