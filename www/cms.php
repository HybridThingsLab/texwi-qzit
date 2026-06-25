<?php

/* ========================================================================= */
/* CONNECT TO DATABASE
============================================================================ */
require __DIR__ . '/../inc/database.php';

try {

    $dbconnection = "mysql:host=$dbhost;
                           port=$dbport;
                           dbname=$dbname;
                           charset=utf8mb4";
    $db = new PDO( $dbconnection,$dbuser,$dbpass,
                   [ PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, ]
                 );

} catch (PDOException $e) {

    die("Database connection failed: " . $e->getMessage());

}
/* ========================================================================= */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


$qid = (int)($_GET['qid'] ?? 0);

/* ========================================================================= */
/* POST DATA
============================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* UPDATE QUESTION
    ------------------------------------------------------------------- */
    $query = $db->prepare("
        UPDATE questions
        SET question = ?
        WHERE QID = ?
    ");
    $query->execute([$_POST['question'], $qid]);

    /* UPDATE ANSWERS
    ------------------------------------------------------------------- */
    foreach ($_POST['answers'] as $aid => $data) {

        $query = $db->prepare("
            UPDATE answers
            SET answer = ?
            WHERE AID = ?
        ");
        $query->execute([$data['text'], $aid]);

        $query = $db->prepare("
            UPDATE q_a_fit
            SET fitness = ?
            WHERE questionID = ? AND answerID = ?
        ");
        $query->execute([$data['fitness'], $qid, $aid]);
    }

    /* UPDATE TOPICS (RESET APPROACH)
    ------------------------------------------------------------------- */
    $db->prepare("DELETE FROM question_topic WHERE questionID = ?")
       ->execute([$qid]);

    foreach ($_POST['topics'] as $tid) {
        $query = $db->prepare("
            INSERT INTO question_topic (questionID, topicID)
            VALUES (?, ?)
        ");
        $query->execute([$qid, $tid]);
    }

    /* UPDATE FACTSHEETS (CONTENT ONLY)
    ------------------------------------------------------------------- */
    foreach ($_POST['factsheets'] as $fid => $text) {
        $query = $db->prepare("
            UPDATE factsheets
            SET factsheet = ?
            WHERE FID = ?
        ");
        $query->execute([$text, $fid]);
    }

    header("Location: cms.php?qid=$qid");
    exit;
}
/* ========================================================================= */

/* ========================================================================= */
/* GET DATA (PER QUESTION)
============================================================================ */

/* 1. GET QUESTION
---------------------------------------------------------------------------- */
$queryQuestion = $db->prepare("
    SELECT QID, question
    FROM questions
    WHERE QID = ?
");
$queryQuestion->execute([$qid]);
$question = $queryQuestion->fetch();

/* 2. GET ANSWERS + FITNESS
---------------------------------------------------------------------------- */
$queryAnswers = $db->prepare("
    SELECT a.AID, a.answer, qaf.fitness
    FROM q_a_fit qaf
    JOIN answers a ON a.AID = qaf.answerID
    WHERE qaf.questionID = ?
    ORDER BY qaf.fitness DESC
");
$queryAnswers->execute([$qid]);
$answers = $queryAnswers->fetchAll();

/* 3. GET FACTSHEETS
---------------------------------------------------------------------------- */
$queryFactsheet = $db->prepare("
    SELECT f.FID, f.factsheet
    FROM question_factsheet qf
    JOIN factsheets f ON f.FID = qf.factsheetID
    WHERE qf.questionID = ?
");
$queryFactsheet->execute([$qid]);
$factsheets = $queryFactsheet->fetchAll();

/* 4. GET TOPICS
---------------------------------------------------------------------------- */
$queryTopics = $db->prepare("
    SELECT t.TID, t.topic
    FROM question_topic qt
    JOIN topics t ON t.TID = qt.topicID
    WHERE qt.questionID = ?
");
$queryTopics->execute([$qid]);
$topics = $queryTopics->fetchAll();

/* ========================================================================= */
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body>

<form method="post">

<h2>Question</h2>
<input type="text"
       name="question"
       value="<?= htmlspecialchars($question['question']) ?>">

<h2>Topics</h2>

<?php
$allTopics = $db->query("SELECT * FROM topics")->fetchAll();
$selected = array_column($topics, 'TID');
?>

<?php foreach ($allTopics as $t): ?>
    <label>
        <input type="checkbox"
               name="topics[]"
               value="<?= $t['TID'] ?>"
               <?= in_array($t['TID'], $selected) ? 'checked' : '' ?>>
        <?= htmlspecialchars($t['topic']) ?>
    </label><br>
<?php endforeach; ?>

<h2>Answers</h2>

<?php foreach ($answers as $a): ?>
    <div>
        <input type="text"
               name="answers[<?= $a['AID'] ?>][text]"
               value="<?= htmlspecialchars($a['answer']) ?>">

        <input type="number"
               name="answers[<?= $a['AID'] ?>][fitness]"
               value="<?= (int)$a['fitness'] ?>">
    </div>
<?php endforeach; ?>

<h2>Factsheets</h2>

<?php foreach ($factsheets as $f): ?>
    <textarea name="factsheets[<?= $f['FID'] ?>]"><?= htmlspecialchars($f['factsheet']) ?></textarea>
<?php endforeach; ?>

<br><br>
<button type="submit">Save</button>

</form>

</body>
</html>
