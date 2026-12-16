<?php
// members.php の固定メンバー名簿を読み込み、$members に入れる。
$members = require "members.php";

// 予定データが保存されているJSONファイルの場所を、$filePath に入れる。
$filePath = "data/availability.json";

// JSONを配列に変換する
//file_get_contents($filePath)JSONファイルの中身を、文字列として全部読み込む。
//json_decode(文字列, true)文字列を配列に変換する。
$schedules = json_decode(file_get_contents($filePath), true);

// ------------------------------------構造の説明
// read.phpのPHPエリアは上から順に、こう役割が分かれている。

// $schedules
//   JSONから全予定を読む

// $chances
//   同じ日付・時間の人をまとめる
//   → 壁打ちチャンスのカードで使う

// $timeSlots / $dates / $weekdays
//   表の列・行・曜日を準備する
//   → 全体表で使う

// ------------------------------------壁打ちチャンス
$chances = [];
// 予定データを1件ずつ確認する
foreach ($schedules as $schedule) {
    // 予定データの中にある空き時間を1件ずつ確認する
    foreach ($schedule["slots"] as $slot) {
        // 日付と時間帯を組み合わせたキーを作る
        $key = $schedule["date"] . "-" . $slot;
        // まだそのキーがなければ、初期化する
        if (!isset($chances[$key])) {
            $chances[$key] = [
                "date" => $schedule["date"],
                "slot" => $slot,
                "memberIds" => [],
            ];
        }
        // そのキーの中に、予定データの中の人のIDを追加する
        $chances[$key]["memberIds"][] = $schedule["memberId"];
    }
}

// ------------------------------------カレンダー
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

?>

<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>walltime | 空き時間一覧</title>
    <link rel="stylesheet" href="css/reset.css">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <main class="page">
        <!-- 壁打ちチャンスの表示 -->
        <section class="chance-section">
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

        </section>

        <!-- カレンダーの表示 -->
        <section class="schedule-section">
            <div class="schedule-heading-row">
                <div class="section-heading">
                    <p class="eyebrow">ALL AVAILABILITY</p>
                    <h2>全員の空き時間</h2>
                </div>

                <a class="register-button" href="index.php">空き時間を登録する</a>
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
        </section>
    </main>
</body>

</html>
