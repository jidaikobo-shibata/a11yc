<?php

declare(strict_types=1);

namespace Jidaikobo\A11yc\Tests;

use DOMDocument;
use Jidaikobo\A11yc\Analyzer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AttributeReferenceAndAutocompleteTest extends TestCase
{
    public function testReportsOnlyMissingAriaTargets(): void
    {
        if (! class_exists(DOMDocument::class)) {
            self::markTestSkipped('DOM is required to inspect ARIA references.');
        }
        $html = '<span id="valid.Label" hidden>Help</span>'
            . '<button aria-labelledby="valid.Label" aria-describedby="valid.Label missing missing">Open</button>'
            . '<button aria-labelledby="valid.label">Close</button>'
            . '<template><span id="inactive"></span></template>'
            . '<input aria-describedby="inactive" aria-controls="out-of-scope">';
        foreach (array('ja', 'en') as $lang) {
            $result = (new Analyzer())->analyzeHtml($html, array('lang' => $lang, 'checks' => array('AriaReferenceTarget')));
            self::assertSame(
                array('aria-describedby="valid.Label missing missing"', 'aria-labelledby="valid.label"',
                    'aria-describedby="inactive"'),
                array_column($result['issues'], 'place_id')
            );
            self::assertStringEndsWith('(missing)', $result['issues'][0]['snippet']);
            foreach ($result['issues'] as $issue) {
                self::assertSame('aria_reference_target_missing', $issue['id']);
                self::assertSame('notice', $issue['type']);
                self::assertSame(array('4-1-2'), $issue['criterion_keys']);
                self::assertNotEmpty($issue['message']);
            }
        }
    }

    #[DataProvider('autocompleteValues')]
    public function testValidatesWrittenAutocompleteValues(string $html, bool $expected): void
    {
        if (! class_exists(DOMDocument::class)) {
            self::markTestSkipped('DOM is required to inspect autocomplete values.');
        }
        foreach (array('ja', 'en') as $lang) {
            $result = (new Analyzer())->analyzeHtml($html, array('lang' => $lang, 'checks' => array('AutocompleteValue')));
            self::assertCount((int) $expected, $result['issues']);
            if ($expected) {
                $issue = $result['issues'][0];
                self::assertSame('autocomplete_value_invalid', $issue['id']);
                self::assertSame('error', $issue['type']);
                self::assertSame(array('1-3-5'), $issue['criterion_keys']);
                self::assertNotEmpty($issue['message']);
            }
        }
    }

    public static function autocompleteValues(): array
    {
        return array(
            'misspelled field' => array('<input autocomplete="emial">', true),
            'incorrect order' => array('<input autocomplete="home shipping email">', true),
            'contact token on a name' => array('<input autocomplete="home name">', true),
            'multiple field tokens' => array('<input autocomplete="name email">', true),
            'unsupported combination' => array('<input type="email" autocomplete="tel">', true),
            'multiline field' => array('<input autocomplete="street-address">', true),
            'credential token on select' => array('<select autocomplete="username webauthn"></select>', true),
            'email capitalization and spacing' => array('<input type="EMAIL" autocomplete=" SECTION-A Shipping  Work EMAIL ">', false),
            'email used as a login' => array('<input type="email" autocomplete="username">', false),
            'contact details' => array('<input type="tel" autocomplete="home tel">', false),
            'address textarea' => array('<textarea autocomplete="shipping street-address"></textarea>', false),
            'credentials' => array('<input type="password" autocomplete="current-password webauthn">', false),
            'webauthn alone' => array('<input autocomplete="webauthn">', false),
            'numeric input mode' => array('<input type="text" inputmode="numeric" autocomplete="cc-number">', false),
            'unwritten and toggle' => array('<input type="email"><input autocomplete=" OFF ">', false),
            'disabled and hidden' => array('<input disabled autocomplete="emial"><input type="hidden" autocomplete="x">', false),
        );
    }
}
