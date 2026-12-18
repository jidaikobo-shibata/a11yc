<?php

declare(strict_types=1);

namespace Jidaikobo\A11yc\Tests;

use Jidaikobo\A11yc\Documentation;
use Jidaikobo\A11yc\RuntimeConfig;
use Jidaikobo\A11yc\Yaml;
use PHPUnit\Framework\TestCase;

final class DocumentationTest extends TestCase
{
    public function testBuildsSharedReferenceMaterialWithoutChangingAnalysisResources(): void
    {
        foreach (array('ja', 'en') as $lang) {
            $base = RuntimeConfig::withOverrides(array('lang' => $lang), static fn () => Yaml::fetch());
            $docs = Documentation::fetch($lang);

            self::assertCount(87, $docs['criterions']);
            self::assertCount(13, $docs['guidelines']);
            self::assertSame($base['errors'], $docs['errors']);
            self::assertSame(
                $base,
                RuntimeConfig::withOverrides(array('lang' => $lang), static fn () => Yaml::fetch())
            );
            foreach (array('2-2-6', '2-3-3', '2-4-13') as $code) {
                self::assertSame('AAA', $docs['criterions'][$code]['level']['name']);
                self::assertNotEmpty($docs['criterions'][$code]['doc']);
            }
            self::assertSame($docs['guidelines']['1-3'], $docs['criterions']['1-3-5']['guideline']);
            self::assertNotEmpty($docs['guidelines']['1-3']['doc']);
            self::assertStringContainsString('autocomplete', $docs['criterions']['1-3-5']['doc']);
            self::assertNotEmpty($docs['documentation']['parsing_note']);
        }

        $ja = Documentation::fetch('ja');
        $en = Documentation::fetch('en');
        self::assertSame('キャプション (収録済み)', $ja['criterions']['1-2-2']['name']);
        self::assertNotSame($ja['criterions']['1-3-5']['doc'], $en['criterions']['1-3-5']['doc']);
    }
}
