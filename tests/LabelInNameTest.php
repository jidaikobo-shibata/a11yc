<?php

declare(strict_types=1);

namespace Jidaikobo\A11yc\Tests;

use DOMDocument;
use Jidaikobo\A11yc\Analyzer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LabelInNameTest extends TestCase
{
    #[DataProvider('controls')]
    public function testChecksPlainTextControls(string $html, bool $expected): void
    {
        if (! class_exists(DOMDocument::class)) {
            self::markTestSkipped('DOM is required to inspect visible labels.');
        }
        foreach (array('ja', 'en') as $lang) {
            $result = (new Analyzer())->analyzeHtml($html, array('lang' => $lang, 'checks' => array('LabelInName')));
            self::assertCount((int) $expected, $result['issues']);
            if ($expected) {
                self::assertSame('visible_label_missing_from_name', $result['issues'][0]['id']);
                self::assertSame('notice', $result['issues'][0]['type']);
                self::assertSame(array('2-5-3'), $result['issues'][0]['criterion_keys']);
            }
        }
    }

    public static function controls(): array
    {
        return array(
            'Japanese mismatch' => array('<button aria-label="実行">検索</button>', true),
            'equivalent kana with decomposed dakuten' => array(
                "<button aria-label=\"ハ\u{3099}ス\">バス</button>",
                false
            ),
            'plain kana is not part of voiced kana' => array("<button aria-label=\"ハ\u{3099}\">ハ</button>", true),
            'link mismatch' => array('<a href="/schedule" aria-label="Events">Schedule</a>', true),
            'contains visible label' => array('<button aria-label="サイト内を検索">検索</button>', false),
            'case, punctuation and spacing' => array('<button aria-label="Search now">SEARCH&nbsp; NOW!</button>', false),
            'native text name' => array('<button>Search</button>', false),
            'empty aria-label' => array('<button aria-label=" ">Search</button>', false),
            'icon only' => array('<button aria-label="Search">🔍</button>', false),
            'name supplied by a reference' => array(
                '<span id="label">Search</span><button aria-label="Find" aria-labelledby="label">Search</button>',
                false
            ),
            'hidden' => array('<div hidden><button aria-label="Find">Search</button></div>', false),
            'contains markup' => array('<button aria-label="Find"><span>Search</span></button>', false),
        );
    }
}
