<?php

namespace Jidaikobo\A11yc;

final class Documentation
{
    /**
     * Load the reference material without modifying the resources used for automatic checks.
     */
    public static function fetch(?string $lang = null): array
    {
        $overrides = $lang === null ? array() : array('lang' => $lang === 'ja' ? 'ja' : 'en');

        return RuntimeConfig::withOverrides($overrides, static function (): array {
            $data = Yaml::fetch();
            $lang = RuntimeConfig::defaultLang() === 'ja' ? 'ja' : 'en';
            $dir = RuntimeConfig::rootPath() . '/resources/documentation/' . $lang;

            foreach (require $dir . '/guidelines.php' as $code => $text) {
                if (isset($data['guidelines'][$code])) {
                    $data['guidelines'][$code] = $text + $data['guidelines'][$code];
                }
            }
            foreach (require $dir . '/criteria.php' as $code => $text) {
                if (isset($data['criterions'][$code])) {
                    $data['criterions'][$code] = $text + $data['criterions'][$code];
                }
            }
            $aaa = $data['levels'][2];
            if (isset($data['criterions']['2-4-13'])) {
                $data['criterions']['2-4-13']['level'] = $aaa;
            }
            foreach (require $dir . '/supplemental-criteria.php' as $code => $criterion) {
                $guidelineCode = substr($code, 0, 3);
                if (isset($data['guidelines'][$guidelineCode])) {
                    $data['criterions'][$code] ??= $criterion + array(
                        'code' => $code,
                        'guideline' => $data['guidelines'][$guidelineCode],
                        'level' => $aaa,
                    );
                }
            }
            if ($lang === 'ja') {
                foreach (require $dir . '/criterion-names.php' as $code => $name) {
                    if (isset($data['criterions'][$code])) {
                        $data['criterions'][$code]['name'] = $name;
                    }
                }
            }
            foreach ($data['criterions'] as &$criterion) {
                $code = $criterion['guideline']['code'];
                $criterion['guideline'] = $data['guidelines'][$code] ?? $criterion['guideline'];
            }
            unset($criterion);
            uksort($data['criterions'], 'strnatcmp');
            $data['documentation'] = require $dir . '/details.php';

            return $data;
        });
    }
}
