<?php
$members = require "members.php";
?>



<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>walltime | 空き時間を登録する</title>
    <link rel="stylesheet" href="css/reset.css">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <main class="page form-page">
        <header class="form-page-header">
            <p class="eyebrow">WALLTIME</p>
            <h1>空き時間を登録する</h1>
            <p class="form-description">自分のアイコンを選んでください。予定に変更がある場合は、同じ日付で登録すると上書きされます。</p>
        </header>

        <form class="availability-form" action="create.php" method="POST">
            <!-- メンバー選択 -->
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
                            <img
                                class="member-choice-image"
                                src="<?= $member["image"] ?>"
                                alt="">
                            <span><?= $member["name"] ?></span>
                        </label>
                    </div>
                <?php endforeach; ?>
                </div>
            </fieldset>

            <!-- 日付 -->
            <div class="form-field">
                <label class="form-label" for="date">日付</label>
                <input
                    class="date-input"
                    type="date"
                    id="date"
                    name="date"
                    min="2026-12-01"
                    max="2027-01-31"
                    required>
            </div>

            <!-- 空き時間 -->
            <fieldset class="form-fieldset">
                <legend>空いている時間</legend>

                <div class="slot-options">
                    <div class="slot-choice">
                        <input class="slot-choice-input" type="checkbox" id="slot-19" name="slots[]" value="19:00">
                        <label class="slot-choice-label" for="slot-19">19:00</label>
                    </div>

                    <div class="slot-choice">
                        <input class="slot-choice-input" type="checkbox" id="slot-20" name="slots[]" value="20:00">
                        <label class="slot-choice-label" for="slot-20">20:00</label>
                    </div>

                    <div class="slot-choice">
                        <input class="slot-choice-input" type="checkbox" id="slot-21" name="slots[]" value="21:00">
                        <label class="slot-choice-label" for="slot-21">21:00</label>
                    </div>
                </div>
            </fieldset>
            
            <!-- 登録ボタン -->
            <button class="submit-button" type="submit">登録する</button>
        </form>
    </main>
</body>

</html>
