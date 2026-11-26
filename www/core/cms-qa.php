<?php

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

    // REDIRECT DIRECTLY INTO EDITOR
    header("Location: /cms/q/".$newQid);
    exit;
}

/* ========================================================================= */
/* POST DATA
============================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $questionText = trim($_POST['question'] ?? '');

    /* DELETE EMPTY UNUSED QUESTION
    ------------------------------------------------------------------- */
    if ($questionText === '') {

        $query = $db->prepare("
            SELECT COUNT(*)
            FROM nodes_route
            WHERE isType = 'question'
              AND isID = ?
        ");
        $query->execute([$qid]);

        $isUsed = (int)$query->fetchColumn() > 0;

        if (!$isUsed) {

            $db->prepare("
                DELETE FROM questions
                WHERE QID = ?
            ")->execute([$qid]);

            header("Location: /cms/q/all");
            exit;
        }
        // QUESTION IS ALREADY IN USE SO DO NOT ALLOW IT TO BECOME EMPTY
        header("Location: /cms/q/" . $qid . "?error=question-is-used");
        exit;
    }

    /* UPDATE QUESTION
    ------------------------------------------------------------------- */
    $query = $db->prepare("
        UPDATE questions
        SET question = ?
        WHERE QID = ?
    ");
    $query->execute([$questionText, $qid]);

    /* UPDATE ANSWERS
    ------------------------------------------------------------------- */

    /*  ADD FROM EXISTING ANSWERS */
    $aid = (int)($_POST['existing_answer_id'] ?? 0);
    $fitness = 0;

    if ($aid > 0) {
        $query = $db->prepare("
            INSERT INTO q_a_fit (questionID, answerID, fitness)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE fitness = VALUES(fitness)
        ");
        $query->execute([$qid, $aid, $fitness]);
    }

    /* EDIT EXISTING ANSWERS */
    foreach ($_POST['answers'] ?? [] as $aid => $data) {

        $aid  = (int)$aid;
        $text = trim($data['text'] ?? '');
        $fitness = (int)($data['fitness'] ?? 0);
        // REMOVE ANSWER FROM THIS QUESTION
        if ($text === '') {
        $db->prepare("
            DELETE FROM q_a_fit
            WHERE questionID = ?
              AND answerID = ?
        ")->execute([$qid, $aid]);
        continue;
        }
        // DOES ANOTHER ANSWER WITH THIS TEXT ALREADY EXIST?
        $query = $db->prepare("
            SELECT AID
            FROM answers
            WHERE answer = ?
              AND AID <> ?
            LIMIT 1
        ");
        $query->execute([$text, $aid]);
        $existingAid = $query->fetchColumn();

        if ($existingAid) {
            // REMOVE OLD CONNECTION
            $db->prepare("
                DELETE FROM q_a_fit
                WHERE questionID = ?
                  AND answerID = ?
            ")->execute([$qid, $aid]);
            // CONNECT QUESTION TO EXISTING ANSWER
            $db->prepare("
                INSERT INTO q_a_fit
                    (questionID, answerID, fitness)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    fitness = VALUES(fitness)
            ")->execute([
                $qid,
                $existingAid,
                $fitness
            ]);
        } else {
            // NO DUPLICATE: SIMPLY RENAME THE ANSWER
            $db->prepare("
                UPDATE answers
                SET answer = ?
                WHERE AID = ?
            ")->execute([$text, $aid]);
            // UPDATE FITNESS
            $db->prepare("
                UPDATE q_a_fit
                SET fitness = ?
                WHERE questionID = ?
                  AND answerID = ?
            ")->execute([
                $fitness,
                $qid,
                $aid
            ]);
        }
    }

    /* NEW ANSWERS */
    foreach ($_POST['new_answers'] ?? [] as $new) {

        $text = trim($new['text'] ?? '');
        if ($text === '') continue;
        // INSERT ANSWER
        $query = $db->prepare("
            SELECT AID
            FROM answers
            WHERE answer = ?
            LIMIT 1
        ");
        $query->execute([$text]);
        $existingAid = $query->fetchColumn();
        if ($existingAid) {
            $newAid = $existingAid;
        } else {
            $db->prepare("
                INSERT INTO answers (answer)
                VALUES (?)
            ")->execute([$text]);
            $newAid = $db->lastInsertId();
        }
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
    if (isset($_POST['existing_factsheet_id'])) {
        $fid = (int)($_POST['existing_factsheet_id'] ?? 0);
        if ($fid > 0) {
            $db->prepare("
                DELETE FROM question_factsheet
                WHERE questionID = ?
            ")->execute([$qid]);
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

        $fid  = (int)$_POST['factsheet_id'];
        $text = trim($_POST['factsheet_text']);

        if ($text === '-') {
            // UNLINK THE FACTSHEET FROM ALL QUESTIONS
            // AND DELETE IT
            $db->prepare("
                DELETE FROM question_factsheet
                WHERE factsheetID = ?
            ")->execute([
                $fid
            ]);
            $db->prepare("
                DELETE FROM factsheets
                WHERE FID = ?
            ")->execute([
                $fid
            ]);
        } elseif ($text === '') {

            // UNLINK THE FACTSHEET FROM THIS QUESTION
            $db->prepare("
                DELETE FROM question_factsheet
                WHERE questionID = ?
                  AND factsheetID = ?
            ")->execute([
                $qid,
                $fid
            ]);
        } else {
            // UPDATE THE FACTSHEET
            $db->prepare("
                UPDATE factsheets
                SET factsheet = ?
                WHERE FID = ?
            ")->execute([
                $text,
                $fid
            ]);
        }
    }
    // CLEAN-UP: DELETE EMPTY FACTSHEETS (+ REFERENCES)
    $db->prepare("
        DELETE FROM factsheets
        WHERE TRIM(COALESCE(factsheet, '')) IN ('', '-')
          AND NOT EXISTS (
              SELECT 1
              FROM question_factsheet qf
              WHERE qf.factsheetID = factsheets.FID
          )
    ")->execute();
    /* UPDATE (= GO TO) EDIT PAGE
    ------------------------------------------------------------------- */
    header("Location: /cms/q/".$qid);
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
    <h1>Frage nicht gefunden :)</h1>
    <p>Es existiert keine Frage mit der  QID <?= $qid ?>.</p>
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>
document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll('input[type="number"]').forEach(input => {
        function update() {
            input.dataset.value = input.value;
            if (input.value !== "0" && input.value !== "100") {
                input.setCustomValidity("Bitte nur 0 oder 100 eingeben.");
            } else {
                input.setCustomValidity("");
            }
        }
        update(); // SET INITIAL STATE
        input.addEventListener("input", update);
        input.addEventListener("change", () => {
            update();
            input.reportValidity();
        });
    });
});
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
<link rel="stylesheet" href="/assets/css/base.css" />
<link rel="stylesheet" href="/assets/css/cms.css" />
<link rel="stylesheet" type="text/css" href="/assets/vendor/pell.min.css">
<script>document.documentElement.classList.add('js');</script>
<?php if (($_GET['error'] ?? '') === 'question-is-used'): ?>
<script>
    alert('Diese Frage wird bereits verwendet und darf nicht leer sein.');
</script>
<?php endif; ?>
</head>
<body class="cms qa">

<form method="post">
    <button type="submit" name="create_question" value="1" class="new question">
        + Neue Frage anlegen
    </button>
</form>

<form method="post">

<textarea name="question"
          placeholder="Hier die Frage eingeben"
          class="question"><?=
 htmlspecialchars($question['question']) ?></textarea>

<h2>Antworten</h2>
<div class="answers">
<?php foreach ($answers as $a): ?>
        <textarea name="answers[<?= $a['AID'] ?>][text]"
         placeholder="Antwort wird entfernt"><?=
         htmlspecialchars($a['answer']) ?></textarea>
        <input type="number" class="fitness"
               min="0" max="100" step="1"
               name="answers[<?= $a['AID'] ?>][fitness]"
               value="<?= (int)$a['fitness'] ?>">
<?php endforeach; ?>
<?php if ($answers): ?>
<p class="info">Text löschen um Antwort hier  zu entfernen (wird NICHT gelöscht)</p>
<?php endif; ?>
</div>

<div class="answers new">
<?php for ($i = 0; $i < max(1, 3 - count($answers)); $i++): ?>
        <textarea name="new_answers[<?= $i ?>][text]"
         placeholder="Antwort hinzufügen"></textarea>
        <input type="number" name="new_answers[<?= $i ?>][fitness]" value="0">
<?php endfor; ?>
</div>

<div class="answers button">
<select name="existing_answer_id">
    <option value="" disabled selected>-- Bestehende Antworten --</option>
    <?php foreach ($allAnswers as $a): ?>
        <option value="<?= $a['AID'] ?>">
            <?= htmlspecialchars($a['answer']) ?>
        </option>
    <?php endforeach; ?>
</select>
<button type="submit" name="add_existing" value="1">
    hinzufügen
</button>
</div>

<h2>Factsheet</h2>
<div class="button">
<?php if ($factsheet): ?>
    <input type="hidden"
           name="factsheet_id"
           value="<?= $factsheet['FID'] ?>">
    <textarea id="factsheet_content" name="factsheet_text" class="factsheet"><?=
      htmlspecialchars($factsheet['factsheet']) ?></textarea>
    <div id="factsheet_editor" class="factsheet"></div>
<?php endif; ?>
<button type="submit" name="create_factsheet">
    Leeres Factsheet anlegen
</button>
</div>

<div class="factsheet button">
<select name="existing_factsheet_id" class="factsheet">
    <option value="" disabled selected>-- Bestehendes Factsheet auswählen --</option>
    <?php foreach ($allFactsheets as $f): ?>
        <option value="<?= $f['FID'] ?>">
            <?= htmlspecialchars(substr(strip_tags($f['factsheet']), 0, 40)) ?> ...
        </option>
    <?PHP ENDforeach; ?>
</select>
<button type="submit" name="add_existing_factsheet" class="add factsheet">
    Dieses Factsheet verwenden
</button>
</div>

<h2>Themengebiete</h2>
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
<input type="text" name="new_topic" placeholder="Neues Themengebiet">
<button type="submit" name="add_topic" value="1">anlegen</button>

<div class="save button">
<button type="submit">Speichern</button>
<a href="">Abbrechen</a>
</div>
</form>

<?php include __DIR__ . '/cms-footer.php'; ?>

<script src="/assets/vendor/purify.min.js"></script>
<script src="/assets/js/pellclean.js"></script>
<script src="/assets/vendor/pell.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const textarea = document.getElementById('factsheet_content');
    const editorElement = document.getElementById('factsheet_editor');
    // NO FACTSHEET CURRENTLY ASSIGNED TO THIS QUESTION
    if (!textarea || !editorElement) {
        return;
    }
    const glossaryLinkAction = {
        name: 'glossaryLink',
        icon: '🤓',
        title: 'Glossary Link',
        result: () => {
            const value = window.prompt('Glossar Begriff eingeben');
            if (!value) return;
            const glossaryTerm = value
                .toLowerCase()
                .replace(/ä/g, 'ae')
                .replace(/ö/g, 'oe')
                .replace(/ü/g, 'ue')
                .replace(/ß/g, 'ss')
                .replace(/\s+/g, '-')
                .replace(/[^a-z0-9-]/g, '')
                .replace(/-+/g, '-')
                .replace(/^-|-$/g, '');
            if (glossaryTerm) {
                pell.exec('createLink', `/-/${glossaryTerm}`);
            }
        }
    };
    const editor = pell.init({
        element: editorElement,
        defaultParagraphSeparator: 'p',
        styleWithCSS: false,
        actions: [
            'heading1',
            'bold',
            'italic',
            'underline',
            'ulist',
            glossaryLinkAction
        ],
        onChange: html => {
            textarea.value = cleanFactsheetHtml(html);
        }
    });
    // PASTE AS PLAIN TEXT ONLY
    editor.content.addEventListener('paste', event => {
        event.preventDefault();
        const text = event.clipboardData.getData('text/plain');
        document.execCommand('insertText', false, text);
    });
    //
    installEnterHandler(editor.content);
    // LOAD EXISTING CONTENT
    editor.content.innerHTML = cleanFactsheetHtml(textarea.value);
});
</script>
</body>
</html>
