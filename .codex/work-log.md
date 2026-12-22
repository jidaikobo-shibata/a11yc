# Work Log

## 2026-08-05 Guzzle Security Update

- What: Raised the runtime requirement for `guzzlehttp/guzzle` from `^7.15.1` to `^7.15.2` and updated the local ignored `composer.lock`/`vendor/` state to Guzzle 7.15.2.
- Why: Guzzle 7.15.2 fixes `GHSA-v5mv-p594-2x33` (host validation and SSRF-related bypasses) and `GHSA-f7vp-7xgx-4w4r` (noncanonical cookie-domain matching). A11YC accepts target URLs and performs HTTP requests with redirects enabled, so the host-validation fix is relevant to runtime behavior.
- Verification:
  - `composer run phpunit`: passed with 5 tests and 20 assertions.
  - `composer run phpstan`: passed with no errors.
  - `composer run phpcs`: passed.
  - `composer audit --locked --no-interaction`: passed with no security vulnerability advisories.
- Incomplete: The updated standalone release still needs to be incorporated into `jwp-a11y`, verified, and redistributed.
- Next: Release this standalone change as 7.2.3, then update `jwp-a11y` to require A11YC 7.2.3 and Guzzle 7.15.2.

## 2026-04-20 PHPUnit Advisory Update

- What: Raised the development baseline for `jidaikobo/a11yc` from PHP `>=7.4` to PHP `>=8.3` and changed the PHPUnit dev constraint from `^9.6` to `^12.5.22`. Updated the local ignored `composer.lock`/`vendor/` state to PHPUnit 12.5.23 for verification.
- Why: GitHub Dependabot reported `GHSA-qrr6-mg7r-m243` for `phpunit/phpunit`; patched PHPUnit releases start at 12.5.22 for the supported 12.x line.
- Verification:
  - `composer validate --strict`: passed.
  - `composer run phpunit`: passed with PHPUnit 12.5.23, 5 tests and 20 assertions.
  - `composer audit`: passed with no security vulnerability advisories.
  - `composer run phpstan`: passed when rerun outside the local sandbox TCP listen restriction.
  - `composer run phpcs`: failed on pre-existing line-length warnings in `src/Analyzer.php` and `src/Yaml.php`.
- Incomplete: PHPCS still reports existing line-length warnings unrelated to the PHPUnit advisory update.
- Next: Optionally clean up the existing PHPCS warnings in a separate focused change.

## 2026-11-26 Dependency Maintenance

- Raised the Symfony YAML development constraint to `^7.4.23` to resolve two published advisories, and declared the required `ext-mbstring` runtime extension.
- Updated 19 locked dependencies within existing major-version constraints, including YAML 7.4.24, Guzzle 7.17.0, PSR-7 2.13.6, Intl IDN polyfill 1.43.0, PHPStan 2.3.7 and PHPUnit 12.5.45. The local lock and vendor remain intentionally ignored.
- Made the nullable validation context parameter explicit for PHP 8.4+ compatibility.
- Verification: Composer audit and platform checks passed; PHPUnit 18 tests / 34 assertions, PHPCS and PHPStan passed. Regenerating both compiled language resources produced no tracked changes. Standalone E2E passed in Docker and no-dev staging (5 each); Docker PHP 8.3 meets runtime requirements.
- Pending: package release/tag/push, production deployment and WordPress plugin integration were not performed.

## 2026-11-26 Pre-release correctness fixes

- Corrected relative image URL resolution using the existing Guzzle PSR-7 URI resolver, preserving encoded path characters.
- Preserved `alt="0"` in image listings and stopped reporting it as an empty alternative text. Recognized images inside buttons with or without attributes as important images.
- Explicit Japanese/English language options now select matching bundled resources unless an explicit resource path is provided. With neither option, the application defaults remain unchanged.
- Added four regression tests. PHPUnit passed with 22 tests and 60 assertions; PHPCS and PHPStan passed; Docker and no-dev staging E2E each passed 5 tests.
- Pending: release/tag/push, production deployment and WordPress plugin integration. Wider HTML parser and API design improvements remain separate tasks.

## 2026-12-18 名前のないボタンの自動チェック

- 表示対象のネイティブ button にアクセシブルな名前がない場合に、達成基準4.1.2のErrorを返す。静的HTMLから子の文字列・画像alt、ARIA、関連label、titleなどを確認する。PHP DOMがない場合は未実行扱い。外部CSSやJavaScriptで成立する名前の検証は対象外。
- 日英メッセージとコンパイル済みリソース、回帰テストを追加。PHPUnit 47件、PHPStan、PHPCS、Docker standaloneでのHTMLとJSONの結果を確認。
- 次のパッケージ公開とjwp-a11yへの取り込みは未実施。

## 2026-12-18 ARIA属性値の自動チェック

- ARIA 1.2で列挙値が明確な11属性の設定値を検査し、不正なトークンを4.1.2関連のErrorとして表示する。属性の適用先や参照先の存在確認は別の検査として扱う。空の値はこの検査の対象外。
- 名前のないボタンの検査とHTMLのDOM解析結果を共有する。PHPUnit 58件、PHPStan、PHPCS、Docker standaloneのHTML・JSON応答を確認。
- パッケージ公開とWordPress側への取り込みは未実施。

## 2026-12-18 ARIA参照先とautocompleteの自動チェック

- aria-labelledby と aria-describedby の参照IDが検査HTML内に見つからない場合、4.1.2関連のNoticeとして公開ページでの確認を促す。
- 記述済みautocompleteについて、既知のフィールドトークン・順序・入力欄との組み合わせを検査し、無効値を1.3.5関連のErrorにする。指定漏れや入力者本人の情報かどうかは判定対象外。
- 日英メッセージとリソースを追加。PHPUnit 75件、PHPStan、PHPCS、Docker standalone のHTMLとJSONを確認。パッケージ公開とjwp-a11yへの取り込みは未実施。

## 2026-12-18 表示ラベルとアクセシブルな名前の比較

- プレーンテキストのボタンとリンクで、表示テキストがaria-labelに含まれない場合を2.5.3のNoticeとして検出する。aria-labelledbyによる名前の上書きがあるときや、子要素を含むときは対象外とする。
- 日英リソースと回帰テストを追加。PHPUnit 85件、PHPCS、PHPStan、Docker standaloneのHTML・JSONで確認。パッケージ公開とjwp-a11yへの取り込みは未実施。

## 2026-12-18 ロールに使えないARIA属性の検査

- 仕様書に沿って aria-checked、aria-pressed、aria-label、aria-labelledby の適用可否を検査し、確定できる禁止の組み合わせを4.1.2関連のErrorにする。結果には判定した暗黙・明示ロールと属性名を出す。
- 日英リソースを追加。PHPUnit 107件、PHPStan、PHPCS、Docker standaloneのHTML・JSON応答を確認。既存の属性値や参照先チェックは維持した。
- パッケージ公開とWordPress側への取り込みは未実施。

## 2026-12-18 ARIA属性を指定できないHTML要素の検査

- ARIA in HTMLがARIA属性を認めないmeta、link、script、style、source、col、colgroupとhidden型のinputを対象にし、該当する属性を要素ごとに1件のErrorにまとめる。HTMLの適合性として報告し、WCAGレベル別件数には加えない。roleの可否と文脈依存の要素は対象外。
- 日英リソースと回帰テストを追加。PHPUnit 123件、PHPCS、PHPStan、Docker standaloneのHTMLとJSONで確認。パッケージ公開とWordPress側への取り込みは未実施。

## 2026-12-18 日英の参考資料を共通化

- standaloneで整備した達成基準の解説、ガイドラインの導入、日本語名称、補足2件と出典表記を共通リソースへ移した。Documentationで参照用に合成し、解析用Yamlのリソースは変更しない。
- PHPユニットテストで日英87件と13ガイドライン、AAAの補正、解析データの維持を確認。Dockerでstandaloneの日英一覧・詳細・検索を確認。
- パッケージ公開は未実施。

## 2026-12-22 ラベルの正規化と viewport の拡大制限

- 2.5.3 の可視ラベルと名前を NFC に揃え、結合濁点による誤検出と見逃しを修正した。
- 1.4.4 の viewport 検査を DOM の name と content に基づく判定に変更し、最大拡大率が200%未満の設定を検出する。日英の指摘文も更新した。
- PHPUnit 137件、PHPCS、PHPStan を確認済み。配布は未実施。次回の a11yc リリース後に WordPress プラグインへ取り込む。
