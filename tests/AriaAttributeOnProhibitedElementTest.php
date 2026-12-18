<?php

declare(strict_types=1);

namespace Jidaikobo\A11yc\Tests;

use DOMDocument;
use Jidaikobo\A11yc\Analyzer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AriaAttributeOnProhibitedElementTest extends TestCase
{
    #[DataProvider('markup')]
    public function testReportsOneErrorPerProhibitedElement(string $html, array $expected): void
    {
        if (! class_exists(DOMDocument::class)) {
            self::markTestSkipped('DOM is required to inspect HTML elements.');
        }

        foreach (array('ja', 'en') as $lang) {
            $analysis = (new Analyzer())->analyzeHtml(
                $html,
                array('lang' => $lang, 'checks' => array('AriaAttributeOnProhibitedElement'))
            );
            self::assertSame(count($expected), $analysis['summary']['error_count']);
            self::assertSame(array('a' => 0, 'aa' => 0, 'aaa' => 0), $analysis['summary']['counts_by_level']);
            self::assertCount(count($expected), $analysis['issues']);
            foreach ($analysis['issues'] as $index => $issue) {
                self::assertSame('aria_attributes_prohibited_on_element', $issue['id']);
                self::assertSame('error', $issue['type']);
                self::assertSame(array(), $issue['criterion_keys']);
                self::assertStringEndsWith('[' . $expected[$index] . ']', $issue['snippet']);
            }
        }
    }

    public static function markup(): array
    {
        return array(
            'meta with two attributes' => array(
                '<meta aria-current="page" aria-label="Metadata">',
                array('aria-current, aria-label')
            ),
            'stylesheet link' => array('<link rel="stylesheet" href="x.css" aria-hidden="false">', array('aria-hidden')),
            'script' => array('<script aria-label="Code"></script>', array('aria-label')),
            'style' => array('<style aria-busy="true"></style>', array('aria-busy')),
            'media source' => array('<video><source aria-label="Clip" src="x.mp4"></video>', array('aria-label')),
            'table columns' => array(
                '<table><colgroup aria-label="Group"><col aria-label="Column"></colgroup></table>',
                array('aria-label', 'aria-label')
            ),
            'hidden input type, uppercase' => array('<input type="HIDDEN" ARIA-LABEL="Key">', array('aria-label')),
            'empty attribute' => array('<meta aria-label="">', array('aria-label')),
            'unknown aria name' => array('<meta aria-custom="x">', array('aria-custom')),
            'navigation link' => array('<a href="/" aria-current="page">Home</a>', array()),
            'hidden text input' => array('<input type="text" hidden aria-label="Search">', array()),
            'input type with spaces uses text state' => array('<input type=" hidden " aria-label="Search">', array()),
            'role is not an aria attribute' => array('<meta role="none" data-aria-label="Metadata">', array()),
            'picture is out of scope' => array('<picture aria-hidden="true"></picture>', array()),
            'button in select is out of scope' => array('<select><button aria-label="Open">Open</button></select>', array()),
            'inert or non-HTML markup' => array(
                '<template><meta aria-label="Template"></template>'
                . '<svg><style aria-label="SVG"></style></svg>'
                . '<!-- <meta aria-label="Comment"> -->',
                array()
            ),
        );
    }
}
