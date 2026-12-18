# ARIA属性とロールの組み合わせ検査

## 目的

ARIA属性が、HTML要素の暗黙のロールまたは明示された `role` に対して使えないとき、その要素と属性を示す。たとえば通常の `<button>` に `aria-checked="true"` を指定すると、値の形式は合っていてもボタンの状態を表す属性としては使えない。

検査結果は **Error** とし、達成基準 **4.1.2「名前・役割・値」**に関連付ける。指摘が示す事実は「このHTMLでは、このロールにこの属性を指定できない」。ページ全体の4.1.2への適否は、実際に伝わる名前・役割・状態を含めて評価する。

## 判定の根拠

- **ARIA in HTML** で、要素と属性の組み合わせに対する暗黙のロール、許容される明示ロール、HTML固有の制約を確認する。[文書の適合要件](https://www.w3.org/TR/html-aria/#docconformance)
- **WAI-ARIA 1.2** で、ロールがサポートする属性・継承する属性・禁止する属性を確認する。名前付けを禁止するロールでは、グローバル属性の `aria-label` と `aria-labelledby` も使えない。[ロールと属性の関係](https://www.w3.org/TR/wai-aria-1.2/#states_and_properties) · [HTML要素への名前付け](https://www.w3.org/TR/html-aria/#docconformance-naming)
- W3CのACTルール案は検査例の参考にする。初版は静的HTMLで根拠を示せる一部の組み合わせを検査する。[ARIA state or property is permitted](https://www.w3.org/WAI/standards-guidelines/act/rules/5c01ea/proposed/)

## 初版で判定する組み合わせ

対象属性は `aria-checked`、`aria-pressed`、`aria-label`、`aria-labelledby` の4つ。表の「可・不可」は、その属性を記述できるかどうかを表す。属性が必須かどうかや、属性値の妥当性は別の判定とする。

| 判定したロール | `aria-checked` | `aria-pressed` | `aria-label`・`aria-labelledby` |
| --- | --- | --- | --- |
| `button` | 不可 | 可 | 可 |
| `checkbox` | 可 | 不可 | 可 |
| `switch` | 可 | 不可 | 可 |
| `link` | 不可 | 不可 | 可 |
| `generic` | 不可 | 不可 | 不可 |
| `paragraph` | 不可 | 不可 | 不可 |

ロールの判定は以下の組み合わせに限る。

| HTML要素 | `role` がない、または空白だけ | 初版で解決する単一の明示ロール |
| --- | --- | --- |
| `button` | `button` | `button`、`checkbox`、`switch`、`link` |
| `a[href]` | `link` | `link` |
| `div`、`span` | `generic` | `button`、`checkbox`、`switch`、`link` |
| `p` | `paragraph` | `button`、`checkbox`、`switch`、`link` |

- 明示ロールの前後のASCII空白を除いて比較する。上の表にある単一トークンの場合に限り、その明示ロールを使う。たとえば `<button role="switch">` は `switch` として判定する。
- 表の外の明示ロールや複数トークンは、初版では判定対象外とする。未知のトークンから暗黙のロールへのフォールバックは推測しない。たとえば `role="switch checkbox"` を書いた要素に、暗黙の `button` として Error を出さない。
- `select` 内の `button`、`dl` の直接の子である `div`、`href` のない `a` は初版から外す。ARIA in HTML に条件付きの例外があるため、通常の要素と同じ表を適用しない。
- `template` や `noscript` の中、SVG、カスタム要素は対象外。検査時にDOMを生成できない場合も判定対象外とする。CSSやJavaScriptを実行して公開後のロールを推測する処理は加えない。
- 判定対象の要素に「不可」の属性が記述されていれば、値が `false`、空、または `undefined` でも報告する。属性の指定そのものが問題だからである。

## 結果の表示

- 表示名は「ロールに使えないARIA属性」。結果キーは `aria_attribute_not_permitted`。
- 1要素・1属性につき1件。該当する要素、実際の属性名、判定に使ったロールを表示する。暗黙のロールの場合は、その旨が分かるようにする。
- 例として `<button aria-checked="true">太字</button>` には「このボタンのロールは button です。aria-checked は使えません」と示す。修正の補足を出す場合、トグルボタンなら `aria-pressed`、チェックボックスなら要素やロールの選択を案内する。属性の自動置換はしない。
- 既存の「ARIA属性の値の誤り」と「ARIA参照先のNotice」は、それぞれ現在の判定を維持する。新しい検査では、表にない属性や未解決のロールに対して適合を断定しない。
- 実装時は既存の静的HTMLのDOM解析と結果の記録を使い、日英メッセージと生成用リソースを更新する。standalone の一覧表示と JSON、WordPress への取り込み後の投稿結果で同じ結果キー・区分・達成基準を確認する。

## 回帰テスト

| 検査するHTML | このチェックの期待結果 |
| --- | --- |
| `<button aria-checked="true">太字</button>` | Error 1件。暗黙の `button` と `aria-checked` を表示。 |
| `<button aria-pressed="true">太字</button>` | 指摘なし。 |
| `<button role="switch" aria-checked="false">通知</button>` | 指摘なし。明示された `switch` を使う。 |
| `<div role="switch" aria-checked="false" aria-pressed="false">通知</div>` | `aria-pressed` に Error 1件。 |
| `<div role="checkbox" aria-checked="mixed">一括選択</div>` | 指摘なし。 |
| `<a href="/help" aria-pressed="true">ヘルプ</a>` | Error 1件。 |
| `<div aria-label="検索">検索</div>` | 名前付け禁止として Error 1件。 |
| `<p aria-label="説明" aria-labelledby="intro">説明</p>` | 各属性に Error、計2件。 |
| `<div role="button" aria-label="検索">検索</div>` | 指摘なし。 |
| `<button aria-checked="">太字</button>` | Error 1件。 |
| `<button role="switch checkbox" aria-checked="false">通知</button>` | 判定対象外。 |
| `<button role="tab" aria-selected="true">設定</button>` | 判定対象外。 |
| `<input type="checkbox" checked>` | 判定対象外。 |
| `<button aria-expanded="yes">開く</button>` | このチェックでは指摘なし。既存の属性値チェックで Error。 |
| `<template><button aria-checked="true">太字</button></template>` | 判定対象外。 |

## 次に広げる場合

実際の指摘を確認してから、`tab` と `aria-selected` などを追加する。追加ごとに、WAI-ARIAでのサポート・継承・禁止と、ARIA in HTMLでの要素固有の例外を確認し、許可例と禁止例を試験に加える。ネイティブの `input[type=checkbox]` に `aria-checked` を指定する問題や、`disabled` と `aria-disabled="false"` の競合は、HTML固有の制約として別途設計する。[ARIA in HTMLの対応表](https://www.w3.org/TR/html-aria/#requirements-for-use-of-aria-attributes-in-place-of-equivalent-html-attributes)
