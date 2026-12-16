<?php
// ------------------------------------まず最初にPOSTから送信されたデータを$◯◯に変数として代入する
$memberId = $_POST["member_id"];
$date = $_POST["date"]; //日付
$slots = $_POST["slots"] ?? []; // 時間帯　?? [] は $_POST["slots"] が存在しなければ、空の配列 [] を入れる」という意味。


// ------------------------------------保存先のJSONファイルを読み込む
$filePath = "data/availability.json"; //JSONを読む
$schedules = json_decode(file_get_contents($filePath), true); //読んだJSONを配列に変換する

// 新しい予定1件を作る
$newSchedule = [
    "id" => uniqid(), //ユニークなIDを作る
    "memberId" => $memberId,
    "date" => $date,
    "slots" => $slots,
];

// ------------------------------------既存の予定データの中に、同じ人・同じ日付の予定があるかどうかを確認する
// 「今回は既存の予定を上書きしたか」を覚えておくための変数。
$isUpdated = false;

// 既存の予定データを1件ずつ確認する
foreach ($schedules as $index => $schedule) {
    // 同じ人か？
    $isSameMember = $schedule["memberId"] === $memberId;
    // 同じ日付か？
    $isSameDate = $schedule["date"] === $date;

    // 同じ人・同じ日付の予定があれば、内容を上書きする
    if ($isSameMember && $isSameDate) {
        // 既存データのIDを残して、内容だけ上書きする
        $newSchedule["id"] = $schedule["id"];
        $schedules[$index] = $newSchedule;
        $isUpdated = true;
        break;
    }
}

if (!$isUpdated) {
    // 同じ人・同じ日付の予定がなければ、新規追加する
    $schedules[] = $newSchedule;
}


// ------------------------------------JSON形式に戻して保存する
$json = json_encode(
    $schedules,
    JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
);

// JSONファイルに書き込む
// file_put_contents　...PHPの関数。ファイルへ内容を書き込む。
// $filePath ...保存先のJSONファイルのパス
// $json ...保存するJSON文字列
// LOCK_EX ...PHPに用意されている定数。排他的ロックを指定するフラグ。
file_put_contents($filePath, $json, LOCK_EX);


//------------------------------------登録完了後、一覧ページにリダイレクトする
header("Location: read.php");
exit();

?>

