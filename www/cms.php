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
/* CREATE NEW QUESTION
============================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['create_question'])) {

    // CREATE NEW QUESTION
    $query = $db->prepare("
        INSERT INTO questions (question)
        VALUES ('')
    ");
    $query->execute();

    $newQid = $db->lastInsertId();

    // redirect directly into editor
    header("Location: cms.php?qid=$newQid");
    exit;
}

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

    /*  ADD FROM EXISTING ANSWERS */
    if (isset($_POST['add_existing'])) {

        $aid = (int)($_POST['existing_answer_id'] ?? 0);
        $fitness = 100;

        if ($aid > 0) {
            $query = $db->prepare("
                INSERT INTO q_a_fit (questionID, answerID, fitness)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE fitness = VALUES(fitness)
            ");
            $query->execute([$qid, $aid, $fitness]);
        }
    }

    /* EDIT EXISTING ANSWERS */
    foreach ($_POST['answers'] ?? [] as $aid => $data) {

        $text = trim($data['text']);
        if ($text === '') {
        // DELETE ANSWER AND CONNECTION
            $db->prepare("DELETE FROM q_a_fit WHERE questionID = ? AND answerID = ?")
               ->execute([$qid, $aid]);
            continue;
        }
        $db->prepare("UPDATE answers SET answer = ? WHERE AID = ?")
           ->execute([$text, $aid]);
        $db->prepare("UPDATE q_a_fit SET fitness = ? WHERE questionID = ? AND answerID = ?")
           ->execute([(int)$data['fitness'], $qid, $aid]);
    }

    /* NEW ANSWERS */
    foreach ($_POST['new_answers'] ?? [] as $new) {

        $text = trim($new['text'] ?? '');
        if ($text === '') continue;
        // INSERT ANSWER
        $db->prepare("INSERT INTO answers (answer) VALUES (?)")
           ->execute([$text]);
        $newAid = $db->lastInsertId();
        // CONNECT TO QUESTION
        $db->prepare("
            INSERT INTO q_a_fit (questionID, answerID, fitness)
            VALUES (?, ?, ?)
        ")->execute([$qid, $newAid, (int)$new['fitness']]);
    }

    /* UPDATE TOPICS (RESET APPROACH)
    ------------------------------------------------------------------- */

    /* UPDATE TOPICS */
    $db->prepare("DELETE FROM question_topic WHERE questionID = ?")
       ->execute([$qid]);

    foreach ($_POST['topics'] ?? [] as $tid) {
        $query = $db->prepare("
            INSERT INTO question_topic (questionID, topicID)
            VALUES (?, ?)
        ");
        $query->execute([$qid, $tid]);
    }

    /* ADD TOPIC */
    if (isset($_POST['add_topic'])) {

        $topicName = trim($_POST['new_topic'] ?? '');

        if ($topicName !== '') {

            // 1. CHECK IF TOPIC EXISTS
            $query = $db->prepare("SELECT TID FROM topics WHERE topic = ?");
            $query->execute([$topicName]);
            $topic = $query->fetch();

            if ($topic) {
                $tid = $topic['TID'];
            } else {
                // 2. CREATE
                $query = $db->prepare("INSERT INTO topics (topic) VALUES (?)");
                $query->execute([$topicName]);
                $tid = $db->lastInsertId();
            }

            // 3. LINK TO QUESTION
            $query = $db->prepare("
                INSERT IGNORE INTO question_topic (questionID, topicID)
                VALUES (?, ?)
            ");
            $query->execute([$qid, $tid]);
        }
    }

    /* UPDATE FACTSHEET
    ------------------------------------------------------------------- */
    // CONNECT EXISTING FACTSHEET
    if (isset($_POST['add_existing_factsheet'])) {

        $fid = (int)($_POST['existing_factsheet_id'] ?? 0);
        $db->prepare("
            DELETE FROM question_factsheet
            WHERE questionID = ?
        ")->execute([$qid]);
        if ($fid > 0) {
            $db->prepare("
                INSERT INTO question_factsheet
                (questionID, factsheetID)
                VALUES (?, ?)
            ")->execute([$qid, $fid]);
        }
    }
    // CREATE NEW FACTSHEET
    if (isset($_POST['create_factsheet'])) {

        $db->prepare("
            INSERT INTO factsheets (factsheet)
            VALUES (?)
        ")->execute(['']);
        $newFid = $db->lastInsertId();
        $db->prepare("
            DELETE FROM question_factsheet
            WHERE questionID = ?
        ")->execute([$qid]);

        $db->prepare("
            INSERT INTO question_factsheet
            (questionID, factsheetID)
            VALUES (?, ?)
        ")->execute([$qid, $newFid]);
    }
    // UPDATE FACTSHEET CONTENT
    if (isset($_POST['factsheet_id'], $_POST['factsheet_text'])) {

        $db->prepare("
            UPDATE factsheets
            SET factsheet = ?
            WHERE FID = ?
        ")->execute([
            $_POST['factsheet_text'],
            (int)$_POST['factsheet_id']
        ]);
    }

    /* UPDATE (= GO TO) EDIT PAGE
    ------------------------------------------------------------------- */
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

$queryAllAnswers = $db->prepare("
    SELECT a.AID, a.answer
    FROM answers a
    WHERE a.AID NOT IN (
        SELECT answerID
        FROM q_a_fit
        WHERE questionID = ?
    )
    ORDER BY a.answer
");
$queryAllAnswers->execute([$qid]);
$allAnswers = $queryAllAnswers->fetchAll();

/* 3. GET FACTSHEETS
---------------------------------------------------------------------------- */
$queryFactsheet = $db->prepare("
    SELECT f.FID, f.factsheet
    FROM question_factsheet qf
    JOIN factsheets f ON f.FID = qf.factsheetID
    WHERE qf.questionID = ?
    LIMIT 1
");
$queryFactsheet->execute([$qid]);
$factsheet = $queryFactsheet->fetch();
$currentFactsheetId = $factsheet['FID'] ?? 0;

$queryAllFactsheets = $db->prepare("
    SELECT f.FID, f.factsheet
    FROM factsheets f
    WHERE f.FID NOT IN (
        SELECT factsheetID
        FROM question_factsheet
        WHERE questionID = ?
    )
    ORDER BY f.FID
");
$queryAllFactsheets->execute([$qid]);
$allFactsheets = $queryAllFactsheets->fetchAll();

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
if (!$question) {
?>
<!doctype html>
<html>
<body>
    <h1>Question not found</h1>
    <p>No question exists with QID <?= $qid ?>.</p>
</body>
</html>
<?php
    exit;
}
/* ========================================================================= */
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
<script>
function addExistingAnswer() {
    const select = document.getElementById('existingAnswerSelect');
    const aid = select.value;
    const text = select.options[select.selectedIndex].text;

    if (!aid) return;

    const container = document.getElementById('answersContainer');

    const div = document.createElement('div');
    div.innerHTML = `
        <input type="text" name="answers[${aid}][text]" value="${text}">
        <input type="number" name="answers[${aid}][fitness]" value="0">
    `;

    container.appendChild(div);
}
</script>
</head>
<body>

<form method="post">
    <button type="submit" name="create_question" value="1">
        + New Question
    </button>
</form>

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

<input type="text" name="new_topic" placeholder="New topic">
<button type="submit" name="add_topic" value="1">Add topic</button>

<h2>Answers</h2>

<div id="answersContainer">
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
<p><small>Leave empty to remove from question</small></p>
</div>

<?php for ($i = 0; $i < 3; $i++): ?>
    <div>
        <input type="text" name="new_answers[<?= $i ?>][text]" placeholder="new answer">
        <input type="number" name="new_answers[<?= $i ?>][fitness]" value="0">
    </div>
<?php endfor; ?>

<select name="existing_answer_id">
    <option value="">-- select answer --</option>
    <?php foreach ($allAnswers as $a): ?>
        <option value="<?= $a['AID'] ?>">
            <?= htmlspecialchars($a['answer']) ?>
        </option>
    <?php endforeach; ?>
</select>

<button type="submit" name="add_existing" value="1">
    Add existing answer
</button>


<h2>Factsheet</h2>

<?php if ($factsheet): ?>
    <input type="hidden"
           name="factsheet_id"
           value="<?= $factsheet['FID'] ?>">
    <textarea name="factsheet_text"><?= htmlspecialchars($factsheet['factsheet']) ?></textarea><br>
<?php endif; ?>

<select name="existing_factsheet_id">
    <option value="">-- select factsheet --</option>

    <?php foreach ($allFactsheets as $f): ?>
        <option value="<?= $f['FID'] ?>">
            <?= htmlspecialchars(substr(strip_tags($f['factsheet']), 0, 60)) ?>
        </option>
    <?php endforeach; ?>
</select>

<button type="submit" name="add_existing_factsheet">
    Use factsheet
</button>

<button type="submit" name="create_factsheet">
    New factsheet
</button>

<br><br><br><br><br><br>
<button type="submit">Save</button>

</form>

</body>
</html>
