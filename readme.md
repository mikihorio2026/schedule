# 制作アプリのタイトル
壁打ちチャンスを探せ！

## 制作アプリの説明（40文字程度）

社会人中心の少人数クラスが、授業外でも気軽に1on1または複数人のグループワーク相手を見つけられるようにする。個別にSlackで全員へ聞かなくても、「いつ・誰が・どの時間なら参加できるか」をひと目で確認できる状態を作る。

#### 想定ユーザー

- 同じクラスに所属する生徒（8人）
- 主に平日夜と土曜日の授業前後で活動する人
- PCまたはスマホから予定を登録・確認する人

#### 解決したい課題

- 誰がいつ空いているかが分からず、毎回個別連絡が必要。
- 授業日にしか集まりにくく、壁打ち・レビュー・相談の回数が不足する。
- 話したいタイミングで、すぐ誘える相手が見つからない。

#### 必須機能

- 自分の名前・日付・参加可能な時間帯を登録できる。
- 日付・時間ごとに、参加可能な生徒名を一覧表示できる。
- 同じ時間に2人以上空いている箇所を目立たせ、壁打ちできる候補を見つけやすくする。
- 自分が登録した空き時間を修正・削除できる。
- クラス全員の空き時間を見る表示画面と、自分の空き時間を追加・編集する管理画面を用意する。
- 登録・編集内容が他の生徒の画面にも反映される。

#### あったらいい機能

- 学校発行の共通Zoom URLを画面上部などに固定表示する。
- 「この日時で壁打ちしませんか」という募集を作成できる。
- 募集に対して、参加・不参加を選べる。
- 「AさんとBさんがこの日時に1on1する」といった開催決定を共有できる。
- 2人以上空いている時間を見つけたときに、相手・日時を入れた「このタイミングでグループワークしませんか？」というSlack投稿用の文面をコピーできる。


## 設計

最小版は「空いている人を見つける」だけに絞る。Firebaseなし、PHP＋JSONで作る前提。

### v1の完成条件

1. 固定メンバーから自分を選び、日付・空き時間を登録できる  
2. 日付を選ぶと、時間ごとに空いている人が見える  
3. 同じ時間に2人以上いる場合が分かる  
4. データはサーバー上のJSONファイルに残る  
5. 表示・登録の対象期間は2026年12月と2027年1月の2か月間に限定する  

編集・削除、Zoom、Slack投稿文はv1の次に回す。

### 画面とファイル

```text
02_schedule/
├─ index.php                  入力画面
├─ create.php                 POSTを受け取り、JSONへ保存
├─ read.php                   空き時間の一覧画面
├─ members.php                固定メンバーのID・名前・画像を管理
├─ data/
│  └─ availability.json       予定データ
├─ css/
│  ├─ reset.css               ブラウザ標準スタイルをリセット
│  └─ style.css               アプリの見た目を指定
└─ img/
   └─ *.png                   メンバーのプロフィール画像
```

| ファイル | 役割 |
|---|---|
| `index.php` | メンバー・日付・空き時間を入力する |
| `create.php` | `$_POST`を受け取り、JSONファイルへ保存する |
| `read.php` | JSONを読み込み、壁打ち候補と予定一覧を表示する |
| `members.php` | 固定メンバーのID・表示名・画像パスを対応づける |
| `availability.json` | クラス全員の予定を保存する |

### 入力画面の最小仕様

入力する項目は3つだけ。

| 項目 | 入力形式 | 例 |
|---|---|---|
| メンバー | 写真付きラジオボタン | miki |
| 日付 | date | 2026-12-20 |
| 空き時間 | 曜日に応じたチェックボックス | 午前、午後、夜 |

日付は2026年12月1日から2027年1月31日までを選べるようにする。

| 曜日 | 選べる空き時間 |
|---|---|
| 月〜金 | 19:00 / 20:00 / 21:00 |
| 土 | 授業前 / 授業後 |
| 日 | 午前 / 午後 / 夜 |

日付を選ぶと、その曜日に対応する時間帯だけを表示する。

### JSONデータ設計

登録1件を、次の形で保存する。

```json
[
  {
    "id": "20261220123456",
    "memberId": "miki",
    "date": "2026-12-20",
    "slots": ["19:00", "20:00", "21:00"]
  }
]
```

`memberId` は固定メンバーのIDで、`members.php` を参照して表示名と画像を取り出す。`slots` を配列にするので、1人が複数の時間帯を選べる。

曜日ごとの時間帯は、画面に表示する名前ではなく、保存用の値を決めて扱う。たとえば日曜の「午前 / 午後 / 夜」は `morning` / `afternoon` / `night` として保存する。

### 処理の流れ

```text
index.php
  メンバー・日付・空き時間を入力
       ↓ POST
create.php
  入力を受け取る
  JSONを読み込む
  新しい予定を配列へ追加する
  JSONへ保存する
       ↓
read.php
  JSONとmembers.phpを読み込む
  日時ごとに空いている人を集計する
  壁打ち候補と予定一覧を表示する
```

### 一覧画面の方針

```text
壁打ちチャンス
12/20（日） 夜　miki / あすみ / こう　← 3人
12/18（金） 20:00　miki / だいと　← 2人

月ごとのカレンダー
日付マスの中に、時間帯ごとのメンバー画像を表示する
```

2人以上空いている日時を「壁打ちチャンス」として優先表示する。その下に、全体の予定をざっと確認できる月ごとのカレンダーを置く。スマホではカレンダーを横スクロールできるようにする。

## 実装メモ

この章は、会話の要約ではなく実装手順書として使う。上から順に進められるよう、各手順に「何を作るか」「どのファイルに書くか」「コード」「確認方法」を残す。

### 1. 保存する予定データを設計する

**ファイル：`data/availability.json`**

```json
[]
```

`[]` は空の配列。複数の登録データを配列として保存するため、空ファイルではなく有効なJSONで始める。

### 2. 空き時間を登録する入力画面を設計する

**ファイル：`index.php`**

```html
<form action="create.php" method="POST">
  <!-- name属性を付けた入力欄 -->
  <button type="submit">登録</button>
</form>
```

`action` は送信先のPHPファイル。`method="POST"` にすると、入力値は送信先で `$_POST` から受け取れる。

```php
// create.php
$value = $_POST["inputのname属性"];
```

### 3. 入力内容をJSONへ保存する処理を作る

**ファイル：`create.php`**

```php
<?php

// 1. formから送られた値を受け取る
$memberId = $_POST["member_id"];
$date = $_POST["date"];
$slots = $_POST["slots"] ?? [];

// 2. 保存済みのJSONをPHP配列として読み込む
$filePath = "data/availability.json";
$schedules = json_decode(file_get_contents($filePath), true);

// 3. 新しい登録データを追加する
$schedules[] = [
  "id" => uniqid(),
  "memberId" => $memberId,
  "date" => $date,
  "slots" => $slots,
];

// 4. 配列をJSON形式に戻して保存する
$json = json_encode($schedules, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
file_put_contents($filePath, $json, LOCK_EX);
```

| コード | 役割 |
|---|---|
| `$_POST[...]` | formから送られた値を受け取る |
| `json_decode(..., true)` | JSONをPHPの連想配列に変換する |
| `$schedules[] = ...` | 既存の配列の末尾に1件追加する |
| `json_encode(...)` | PHP配列をJSON文字列へ変換する |
| `file_put_contents(..., LOCK_EX)` | ファイルへ保存し、同時書き込みを防ぐ |

### 4. 入力時に選ぶメンバー情報を設計する

**ファイル：`members.php`**

```php
<?php

return [
  "member-id" => [
    "name" => "表示名",
    "image" => "img/member.png",
  ],
];
```

**使うファイル：`index.php` または `read.php`**

```php
$members = require "members.php";
```

`members.php` の `return` で返した配列が、`$members` に代入される。PHPファイルはそれぞれ別に実行されるため、名簿が必要な `index.php` と `read.php` の両方で読み込む。

### 5. ローカルで登録機能を確認する

1. XAMPPでApacheを起動する。
2. ブラウザで次を開く。

```text
http://localhost/02_schedule/index.php
```

PHPはVS CodeのGo Liveでは実行されない。PHPファイルの確認には `localhost` を使う。

### 6. ローカルでJSONを保存できる環境を整える

`file_put_contents()` が失敗する場合は、`data` フォルダとJSONファイルにApacheが書き込める権限を付ける。

```text
Finderで data フォルダと availability.json の「情報を見る」を開く
共有とアクセス権 → everyone を「読み／書き」に変更する
```

### 7. 予定を修正する方法を設計する

同じメンバーが同じ日付の予定を再登録したとき、データを増やさずに内容だけを更新する。これで、最初から簡易的な「予定の修正」ができる。

**ファイル：`create.php`**

```php
$isUpdated = false;

foreach ($schedules as $index => $schedule) {
  $isSameMember = $schedule["memberId"] === $memberId;
  $isSameDate = $schedule["date"] === $date;

  if ($isSameMember && $isSameDate) {
    // IDを残して、同じ配列番号のデータを置き換える
    $newSchedule["id"] = $schedule["id"];
    $schedules[$index] = $newSchedule;
    $isUpdated = true;
    break;
  }
}

if (!$isUpdated) {
  // 同じ人・同じ日付がない場合だけ、新規追加する
  $schedules[] = $newSchedule;
}
```

`$isUpdated` は上書き済みかどうかを覚える真偽値。`false` のままなら一致する予定が見つからなかったため、新規データとして追加する。

### 8. read.phpに表示する画面をデザインする

`read.php` は、まずPHPで「表示に必要なデータ」を用意してから、HTMLで画面に出す。

今回の設計はこう。

```text
read.php

PHPエリア
  1. members.php を読む
  2. availability.json を読む
  3. 同じ日付・時間の人を $chances に集計する
  4. 表の列になる時間帯を $timeSlots に入れる
  5. 表の行になる日付を $dates に入れる
  6. 曜日表示用の配列を用意する
        ↓
HTMLエリア
  7. 壁打ちチャンスのカードを表示
  8. 日付 × 時間帯の表を表示
        ↓
CSS
  9. カード・表・アイコンの見た目を整える
```

ファイルの形はこうなる。

```php
<?php
// 1. メンバー名簿を読む
$members = require "members.php";

// 2. JSONを読む
// 3. 壁打ちチャンスを集計する
// 4. 表の時間帯
// 5. 表の日付
// 6. 曜日名
?>

<!DOCTYPE html>
<html lang="ja">
<head>
  <!-- CSSを読む -->
</head>

<body>
  <main>
    <!-- 7. 壁打ちチャンス -->
    <!-- 8. 全体表 -->
  </main>
</body>
</html>
```

#### 表に使う日付・時間帯を準備する

**書く場所：`read.php` のPHPエリア。`$chances` を作る処理の下、`?>` の前。**

```php
// ------------------------------------日付の一覧を作る
// 表の列として使う時間帯を配列に入れる
$timeSlots = ["19:00", "20:00", "21:00"];

// 2026年12月1日から2027年1月31日までを1日ずつ追加する
$dates = [];

$currentDate = strtotime("2026-12-01");
$lastDate = strtotime("2027-01-31");

while ($currentDate <= $lastDate) {
    $dates[] = date("Y-m-d", $currentDate);
    $currentDate = strtotime("+1 day", $currentDate);
}

// ------------------------------------曜日の一覧を作る
$weekdays = ["日", "月", "火", "水", "木", "金", "土"];
```

`$timeSlots` は表の列、`$dates` は表の行、`$weekdays` は日付に曜日を付けて表示するための配列。`$dates` には、予定がまだ登録されていない日も含めて2か月分の全日付が入る。これらは画面に直接表示するものではなく、後のHTMLの`foreach`で使う準備データ。

**確認方法：** `var_dump($dates);` を一時的に書くと、2026-12-01から2027-01-31までの日付が順番に入っているか確認できる。確認後は削除する。

#### 壁打ちチャンスをカードで表示する

**書く場所：`read.php` のHTMLエリア。現在の `<section class="chance-section">` の中身を置き換える。**

```html
<div class="section-heading">
  <p class="eyebrow">GOOD TIMING</p>
  <h2>壁打ちチャンス</h2>
</div>

<div class="chance-grid">
  
  <?php foreach ($chances as $chance): ?>
    <?php if (count($chance["memberIds"]) >= 2): ?>
      <?php
        $weekday = $weekdays[(int)date("w", strtotime($chance["date"]))];
        $dateLabel = date("n/j", strtotime($chance["date"])) . "（" . $weekday . "）";

        $memberNames = [];
        foreach ($chance["memberIds"] as $memberId) {
          $memberNames[] = $members[$memberId]["name"];
        }
      ?>

      <article class="chance-card">
        <div class="chance-header">
          <h3 class="chance-title">
            <?= $dateLabel ?> <?= $chance["slot"] ?>
          </h3>

          <span class="chance-count">
            <?= count($chance["memberIds"]) ?>人
          </span>
        </div>

        <ul class="avatar-grid">
          <?php foreach ($chance["memberIds"] as $memberId): ?>
            <?php $member = $members[$memberId]; ?>

            <li>
              <img src="<?= $member["image"] ?>" alt="<?= $member["name"] ?>">
            </li>
          <?php endforeach; ?>
        </ul>

        <details class="chance-details">
          <summary>メンバーを見る</summary>
          <p class="member-names">
            <?= implode(" / ", $memberNames) ?>
          </p>
        </details>
      </article>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
```

`count($chance["memberIds"]) >= 2` は、2人以上空いている日時だけを壁打ちチャンスとして表示する条件。`details` と `summary` を使うと、JavaScriptなしで「メンバーを見る」の開閉を作れる。

**確認方法：** ブラウザを再読み込みし、カードに曜日・人数・画像が表示されるか確認する。「メンバーを見る」を押して、名前一覧が開けば成功。

`<section class="chance-section">` から `</section>` までが「壁打ちチャンス」エリアのHTML。

```text
壁打ちチャンスの見出し
候補ごとのカード
画像グリッド
「メンバーを見る」の開閉
```

この範囲ではPHPも使っているけれど、役割はHTMLに表示する内容を繰り返し作ること。

```text
PHP：候補データを取り出す・人数を数える・名前を集める
HTML：カード、画像、見出し、開閉UIを作る
```

#### 壁打ちチャンスのカードをスタイリングする

**書く場所：`css/style.css` のカレンダー用CSS。**

```css
:root {
  --ink: #333333;
  --paper: #f5f4ef;
  --pink: #d34f99;
  --yellow: #fff9cf;
}

body {
  background: var(--paper);
  color: var(--ink);
  font-family: -apple-system, BlinkMacSystemFont, "Hiragino Sans", sans-serif;
  font-size: 16px;
  font-weight: 400;
}

.page {
  width: min(100% - 32px, 1040px);
  margin: 0 auto;
  padding: 48px 0 80px;
}

h1,
h2,
h3,
p {
  margin: 0;
}

h1 {
  margin-bottom: 40px;
  font-size: clamp(28px, 4vw, 40px);
  letter-spacing: -0.06em;
}

.section-heading {
  margin-bottom: 20px;
}

.eyebrow {
  margin-bottom: 6px;
  color: var(--pink);
  font-size: 11px;
  font-weight: 400;
  letter-spacing: 0.12em;
}

.section-heading h2 {
  font-size: 22px;
  letter-spacing: -0.04em;
}

.chance-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 16px;
}

.chance-card {
  padding: 24px;
  border-radius: 24px;
  background: #fff;
}

.chance-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.chance-title {
  font-size: 20px;
  letter-spacing: -0.04em;
}

.chance-count {
  padding: 7px 12px;
  border-radius: 999px;
  background: var(--pink);
  color: #fff;
  font-size: 14px;
  font-weight: 400;
}

.avatar-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px;
  margin: 24px 0;
  padding: 0;
  list-style: none;
}

.avatar-grid img {
  width: 100%;
  aspect-ratio: 1;
  border-radius: 50%;
  object-fit: cover;
}

.chance-details summary {
  color: #707070;
  font-size: 16px;
  font-weight: 400;
  cursor: pointer;
}

.member-names {
  margin-top: 12px;
  padding: 14px;
  border-radius: 16px;
  background: var(--yellow);
  color: #666;
  line-height: 1.5;
}
```

**確認方法：** ブラウザを再読み込みし、カードが白い角丸・人数がピンクのバッジ・画像が4列の丸いグリッドで表示されれば成功。

#### 2か月分の全員の空き時間表を表示する

**書く場所：`read.php` の `<section class="schedule-section">` の中身を置き換える。**

```html
<div class="section-heading">
  <p class="eyebrow">ALL AVAILABILITY</p>
  <h2>全員の空き時間</h2>
</div>

<div class="schedule-table-wrap">
  <table class="schedule-table">
    <caption>2026年12月〜2027年1月の空き時間</caption>

    <thead>
      <tr>
        <th scope="col">日付</th>

        <?php foreach ($timeSlots as $slot): ?>
          <th scope="col"><?= $slot ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>

    <tbody>
      <?php foreach ($dates as $date): ?>
        <?php
          $weekday = $weekdays[(int)date("w", strtotime($date))];
          $dateLabel = date("n/j", strtotime($date)) . "（" . $weekday . "）";
        ?>

        <tr>
          <th scope="row"><?= $dateLabel ?></th>

          <?php foreach ($timeSlots as $slot): ?>
            <?php
              $key = $date . "-" . $slot;
              $memberIds = $chances[$key]["memberIds"] ?? [];
            ?>

            <td>
              <ul class="table-member-list">
                <?php foreach ($memberIds as $memberId): ?>
                  <?php $member = $members[$memberId]; ?>

                  <li>
                    <img src="<?= $member["image"] ?>" alt="<?= $member["name"] ?>">
                  </li>
                <?php endforeach; ?>
              </ul>
            </td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
```

`$dates` を繰り返して、2か月分の行を作る。各時間帯のセルでは、`$chances` の「日付-時間」キーを使い、その時間に空いているメンバー画像を表示する。

**確認方法：** 12月1日から1月31日までの行が表示され、登録がある時間帯だけに画像が入れば成功。

#### 全体表を横スクロールできるカレンダー風にスタイリングする

**書く場所：`css/style.css` の末尾。**

```css
.schedule-section {
  margin-top: 72px;
}

.schedule-table-wrap {
  overflow-x: auto;
  border-radius: 24px;
  background: #fff;
}

.schedule-table {
  width: 100%;
  min-width: 680px;
  border-collapse: collapse;
  table-layout: fixed;
}

.schedule-table caption {
  padding: 20px 24px;
  text-align: left;
  font-size: 16px;
  font-weight: 400;
}

.schedule-table th,
.schedule-table td {
  min-width: 0;
  height: 88px;
  padding: 16px;
  border: 1px solid #deddd8;
  font-size: 16px;
  vertical-align: top;
}

.schedule-table thead th {
  height: auto;
  text-align: center;
  background: #f0efe9;
  font-size: 16px;
  font-weight: 400;
}

.schedule-table tbody th {
  background: #faf9f5;
  font-size: 16px;
  font-weight: 400;
  white-space: nowrap;
}

/* 日付列だけを固定幅にし、残りの幅を3つの時間帯で均等に分ける */
.schedule-table th:first-child {
  width: 128px;
  min-width: 128px;
}

.table-member-list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.table-member-list img {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  object-fit: cover;
}

@media (max-width: 600px) {
  .page {
    width: min(100% - 24px, 1040px);
    padding-top: 28px;
  }

}
```

`overflow-x: auto;` を付けた `.schedule-table-wrap` が、スマホで表を横スクロールできるようにする。表の外側ではなく、この要素だけが横に動く。

`table-layout: fixed;` と最初の列の `width: 128px;` を組み合わせると、日付列だけを狭く固定し、残りの幅を19:00・20:00・21:00で均等に分けられる。

#### 表の右上に登録ボタンを置く

**書く場所：`read.php` の全員の空き時間見出し。**

```html
<div class="schedule-heading-row">
  <div class="section-heading">
    <p class="eyebrow">ALL AVAILABILITY</p>
    <h2>全員の空き時間</h2>
  </div>

  <a class="register-button" href="index.php">空き時間を登録する</a>
</div>
```

`a`タグをボタンのように見せると、別ページへ移動するリンクとしてセマンティックに正しい。`button`は送信や画面内の動作に使い、別URLへ移動する場合は`a`タグを使う。

**書く場所：`css/style.css` のカレンダー用CSS。**

```css
.schedule-heading-row {
  display: flex;
  align-items: end;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 20px;
}

.register-button {
  flex-shrink: 0;
  padding: 12px 16px;
  border: 1px solid var(--ink);
  border-radius: 8px;
  background: transparent;
  color: var(--ink);
  font-size: 16px;
  text-decoration: none;
}
```

人数表示はピンクの丸いバッジ、登録ボタンは枠線付きの四角いボタンにして、役割を見分けやすくする。

### 9. 空き時間を登録する画面をデザインする

`index.php` は、固定メンバーから自分を選び、日付と空き時間を登録する画面。`read.php` と同じ `.page` クラスを使い、コンテンツの最大幅と中央寄せを統一する。

```text
index.php

PHPエリア
  members.php を読み込む
      ↓
HTMLエリア
  1. 説明文を表示する
  2. メンバーを写真＋名前のラジオボタンで並べる
  3. 日付を選ぶ
  4. 空き時間を選ぶ
  5. create.php へPOSTする
      ↓
CSS
  選択中の項目を色で区別する
```

#### メンバーをアイコン付きの選択ボタンにする

**書く場所：`index.php` のフォーム内。**

```php
<fieldset class="form-fieldset">
  <legend>自分のアイコンを選んでください</legend>

  <div class="member-options">
    <?php foreach ($members as $id => $member): ?>
      <div class="member-choice">
        <input
          class="member-choice-input"
          type="radio"
          id="member-<?= $id ?>"
          name="member_id"
          value="<?= $id ?>"
          required>

        <label class="member-choice-label" for="member-<?= $id ?>">
          <img class="member-choice-image" src="<?= $member["image"] ?>" alt="">
          <span><?= $member["name"] ?></span>
        </label>
      </div>
    <?php endforeach; ?>
  </div>
</fieldset>
```

`input` と `label` を `id` と `for` で結びつける。画像・名前を含む `label` をクリックしてもラジオボタンが選ばれるため、見た目をボタンにしてもフォームとして正しく送信できる。`foreach` を使うことで、`members.php` の名簿から8人分を自動で作れる。

#### 選択状態が分かるフォームの見た目を作る

**書く場所：`css/style.css` の末尾。**

```css
/* メンバー選択を横方向へ折り返して並べる */
.member-options {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

/* 実際のラジオボタンは見せず、labelを選択ボタンとして使う */
.member-choice-input {
  position: absolute;
  opacity: 0;
}

.member-choice-label {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 12px 8px 8px;
  border: 1px solid #deddd8;
  border-radius: 12px;
  cursor: pointer;
}

/* inputが選択済みの直後にあるlabelだけを強調する */
.member-choice-input:checked + .member-choice-label {
  border-color: var(--pink);
  box-shadow: inset 0 0 0 1px var(--pink);
  background: #fff1f9;
}
```

`:checked + .member-choice-label` は、「選択されているinputのすぐ次にあるlabel」を指定する書き方。写真・名前のボタンを選ぶと背景と枠線が変わる。

日付・時間帯・登録ボタンにも同じ白背景、角丸、`--ink`、`--pink` を使う。画面上部の説明文は、次のようにする。

```html
<p class="form-description">
  自分のアイコンを選んでください。予定に変更がある場合は、同じ日付で登録すると上書きされます。
</p>
```

**確認方法：** `http://localhost/02_schedule/index.php` を開く。メンバーを選ぶとピンク色、時間帯を選ぶと黄色になり、登録後は`read.php`へ移動すれば成功。




## 工夫した点、こだわった点

## 次回トライしたこと（または機能）

## 備考（感想、シェアしたいこと等なんでも）



