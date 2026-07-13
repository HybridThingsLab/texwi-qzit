<?php

/* ========================================================================= */
/* RENDER NODE
============================================================================ */

function renderNode(PDO $db, array $route, int $nid): void
{
    global $routeUrl;

    $nodeMax = count($route);

    if ($nid >= $nodeMax) {
        echo 'NO SUCH NODE. GO TO START.';
        exit;
    }
    $nodeNext = $nid + 2;
    if ($nodeNext <= $nodeMax) {
        $buttonNext = '<a href="'
                      . $routeUrl . '/'
                      . $nodeNext . '">'
                      . 'Weiter' . '</a>';
    } else {
        $buttonNext = '';
    }

    $node = $route[$nid];

    $type = $node['isType'];
    $id   = $node['isID'];

    switch ($type) {

        case 'question':

            $data = loadQuestion($db, $id);
            renderQuestion($data, $nid);
            echo $buttonNext;

            break;

        case 'factsheet':

            renderFactsheet($db, $id);
            echo $buttonNext;

            break;

        default:

            echo 'Unknown node type.';
            exit;
    }
}

/* ========================================================================= */
/* LOAD QUESTION DATA (QID)
============================================================================ */

function loadQuestion(PDO $db, int $qid): array
{
    /* QUESTION ------------------------------------------------------------ */
    $query = $db->prepare("
        SELECT QID, question
        FROM questions
        WHERE QID = ?
    ");
    $query->execute([$qid]);
    $question = $query->fetch(PDO::FETCH_ASSOC);

    /* ANSWERS ------------------------------------------------------------- */
    $query = $db->prepare("
        SELECT a.AID, a.answer, qaf.fitness
        FROM q_a_fit qaf
        JOIN answers a ON a.AID = qaf.answerID
        WHERE qaf.questionID = ?
        ORDER BY qaf.fitness DESC
    ");
    $query->execute([$qid]);
    $answers = $query->fetchAll(PDO::FETCH_ASSOC);

    /* AVAILABLE ANSWERS --------------------------------------------------- */
    $query = $db->prepare("
        SELECT a.AID, a.answer
        FROM answers a
        WHERE a.AID NOT IN (
            SELECT answerID
            FROM q_a_fit
            WHERE questionID = ?
        )
        ORDER BY a.answer
    ");
    $query->execute([$qid]);
    $allAnswers = $query->fetchAll(PDO::FETCH_ASSOC);

    /* FACTSHEET ----------------------------------------------------------- */
    $query = $db->prepare("
        SELECT f.FID, f.factsheet
        FROM question_factsheet qf
        JOIN factsheets f ON f.FID = qf.factsheetID
        WHERE qf.questionID = ?
        LIMIT 1
    ");
    $query->execute([$qid]);
    $factsheet = $query->fetch(PDO::FETCH_ASSOC);

    return [
        'question'      => $question,
        'answers'       => $answers,
        'allAnswers'    => $allAnswers,
        'factsheet'     => $factsheet,
    ];
}

/* ========================================================================= */
/* RENDER QUESTION
============================================================================ */

function renderQuestion(array $data, int $nid): void
{
    $question = $data['question'];
    $answers  = $data['answers'];
    ?>

    <form id="quiz-form" method="post">
        <input
            type="hidden"
            name="nid"
            value="<?= $nid ?>"
        >
        <input
            type="hidden"
            name="qid"
            value="<?= $question['QID'] ?>"
        >
        <fieldset>
            <legend>
                <?= htmlspecialchars($question['question']) ?>
            </legend>
            <?php foreach ($answers as $answer): ?>
                <label class="quiz-option">
                    <input
                        type="radio"
                        name="answer"
                        value="<?= $answer['AID'] ?>"
                        required
                    >
                    <span>
                        <?= htmlspecialchars($answer['answer']) ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <button type="submit">→</button>
    </form>

    <?php
}

/* ========================================================================= */
