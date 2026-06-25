<?php

/* ----------------------------------------------------------------------- - */
/* CONNECT TO DATABASE
---------------------------------------------------------------------------- */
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
/* ------------------------------------------------------------------------- */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/* ========================================================================= */
/* WIP: SHOW DATA (PER QID)
---------------------------------------------------------------------------- */
$qid = (int)($_GET['qid'] ?? 0);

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

<?php if ($question): ?>

    <h1><?= htmlspecialchars($question['question']) ?></h1>

    <h2>Topics</h2>
    <?php if ($topics): ?>
        <ul>
            <?php foreach ($topics as $t): ?>
                <li><?= htmlspecialchars($t['topic']) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No topics</p>
    <?php endif; ?>

    <h2>Answers</h2>
    <?php if ($answers): ?>
        <ul>
            <?php foreach ($answers as $a): ?>
                <li>
                    <?= htmlspecialchars($a['answer']) ?>
                    (fitness: <?= (int)$a['fitness'] ?>)
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No answers</p>
    <?php endif; ?>

    <h2>Factsheets</h2>
    <?php if ($factsheets): ?>
        <?php foreach ($factsheets as $f): ?>
            <div class="factsheet">
                <?= $f['factsheet'] /* intentional HTML output */ ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No factsheets</p>
    <?php endif; ?>

<?php else: ?>
    <p>Question not found</p>
<?php endif; ?>

</body>
</html>
