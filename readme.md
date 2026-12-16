# 制作アプリのタイトル
壁打ちチャンスを探せ！

## 制作アプリの説明（40文字程度）
社会人中心の少人数クラスが、授業外でも気軽に1on1または複数人のグループワーク相手を見つけられるようにする。個別にSlackで全員へ聞かなくても、「いつ・誰が・どの時間なら参加できるか」をひと目で確認できる状態を作る。

### 想定ユーザー

- 同じクラスに所属する生徒（8人）
- 主に平日夜と土曜日の授業前後で活動する人
- PCまたはスマホから予定を登録・確認する人

### 解決したい課題

- 誰がいつ空いているかが分からず、毎回個別連絡が必要。
- 授業日にしか集まりにくく、壁打ち・レビュー・相談の回数が不足する。
- 話したいタイミングで、すぐ誘える相手が見つからない。

### 必須機能

- 自分の名前・日付・参加可能な時間帯を登録できる。
- 日付・時間ごとに、参加可能な生徒名を一覧表示できる。
- 同じ時間に2人以上空いている箇所を目立たせ、壁打ちできる候補を見つけやすくする。
- 同じメンバー・同じ日付で再登録した場合、予定を上書きして修正できる。
- クラス全員の空き時間を見る表示画面と、自分の空き時間を登録・上書きする入力画面を用意する。


## 設計

最小版は「空いている人を見つける」だけに絞る。Firebaseなし、PHP＋JSONで作る前提。

### v1の完成条件

1. 固定メンバーから自分を選び、日付・空き時間を登録できる  
2. 日付を選ぶと、時間ごとに空いている人が見える  
3. 同じ時間に2人以上いる場合が分かる  
4. データはサーバー上のJSONファイルに残る  
5. 表示・登録の対象期間は2026年12月と2027年1月の2か月間に限定する  

### 画面とファイル

```text
02_schedule/
├─ index.php                  入力画面
├─ create.php                 POSTを受け取り、JSONへ保存
├─ read.php                   空き時間の一覧画面
├─ members.php                固定メンバーのID・名前・画像を管理
├─ data/
│  └─ availability.json       予定データ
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
| 空き時間 | チェックボックス | 19:00、20:00、21:00 |

日付は2026年12月1日から2027年1月31日までを選べるようにする。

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

### 処理の流れ

```text
index.php
  メンバー・日付・空き時間を入力
       ↓ POST
create.php
  入力を受け取る
  JSONを読み込む
  同じメンバー・日付なら上書きし、なければ追加する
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
12/20（日） 20:00　miki / あすみ / こう　← 3人
12/18（金） 20:00　miki / だいと　← 2人

全員の空き時間表
2か月分の日付と時間帯ごとに、メンバー画像を表示する
```

2人以上空いている日時を「壁打ちチャンス」として優先表示する。その下に、全体の予定をざっと確認できる空き時間表を置く。スマホでは表を横スクロールできるようにする。

## 実装メモ

この章は、会話の要約ではなく実装手順書として使う。上から順に進められるよう、各手順に「何を作るか」「どのファイルに書くか」「コード」「確認方法」を残す。

### 1. 保存する予定データを設計する

**ファイル：`data/availability.json`**

```json
[]
```

`[]` は空の配列。複数の登録データを配列として保存するため、空ファイルではなく有効なJSONで始める。

### 2. 入力内容をJSONへ保存する処理を作る

**ファイル：`create.php`**

```php
<?php

// 1. 送信された値を受け取る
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
| `$_POST[...]` | 送信された値を受け取る |
| `json_decode(..., true)` | JSONをPHPの連想配列に変換する |
| `$schedules[] = ...` | 既存の配列の末尾に1件追加する |
| `json_encode(...)` | PHP配列をJSON文字列へ変換する |
| `file_put_contents(..., LOCK_EX)` | ファイルへ保存し、同時書き込みを防ぐ |

### 3. 入力時に選ぶメンバー情報を設計する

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

### 4. ローカルで登録機能を確認する

1. XAMPPでApacheを起動する。
2. ブラウザで次を開く。

```text
http://localhost/02_schedule/index.php
```

PHPはVS CodeのGo Liveでは実行されない。PHPファイルの確認には `localhost` を使う。

### 5. ローカルでJSONを保存できる環境を整える

`file_put_contents()` が失敗する場合は、`data` フォルダとJSONファイルにApacheが書き込める権限を付ける。

```text
Finderで data フォルダと availability.json の「情報を見る」を開く
共有とアクセス権 → everyone を「読み／書き」に変更する
```

### 6. 予定を修正する方法を設計する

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

### 7. read.phpで一覧用のデータを準備する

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

`$timeSlots` は時間帯、`$dates` は日付、`$weekdays` は曜日表示用の配列。`$dates` には、予定がまだ登録されていない日も含めて2か月分の全日付が入る。これらは、一覧表示に使う準備データ。

**確認方法：** `var_dump($dates);` を一時的に書くと、2026-12-01から2027-01-31までの日付が順番に入っているか確認できる。確認後は削除する。

## 工夫した点、こだわった点
どこで壁打ちを実行したらいいかがひとめでわかること。

## 次回トライしたこと（または機能）
平日分しかつくれなかったー！
あと、入力側のカレンダー機能をつくりこめなかった。

## 備考（感想、シェアしたいこと等なんでも）



