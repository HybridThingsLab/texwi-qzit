<?php

/* ========================================================================= */
/* RENDER NODE
============================================================================ */
function renderNode(PDO $db, array $route, int $nid): void
{
    global $routeUrl;

    $nodeMax = count($route);
    if ($nid > $nodeMax) {
        echo 'NO SUCH NODE. GO TO START.';
        return;
    } elseif ($nid == $nodeMax) {
        echo 'THIS IS THE END. THE ONLY END MY FRIEND.';
        return;
    }

    $node = $route[$nid];

    $type = $node['isType'];
    $id   = $node['isID'];

    echo '<link rel="stylesheet" href="/assets/css/journey.css" />';
    echo '</head>';

    switch ($type) {

        case 'question':

            $data = loadQuestion($db, $id);
            renderQuestion($data, $nid);
            break;

        case 'standalone':

            //$data = loadStandalone($db, $id);
            //renderStandalone($data, $nid);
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
/* ANSWER HELPERS
============================================================================ */
function storeAnswer(int $nid, int $qid, int $aid): void {

    global $journey;
    $_SESSION[$journey]['nodes'][$nid] = [
        'qid' => $qid,
        'answer' => $aid
    ];
}
function getStoredAnswer(int $nid): ?int {

    global $journey;
    return $_SESSION[$journey]['nodes'][$nid]['answer'] ?? null;
}

/* ========================================================================= */
/* RENDER QUESTION
============================================================================ */
function renderQuestion(array $data, int $nid): void
{
    global $view;
    global $route;
    global $routeUrl;

    $factsheet = $data['factsheet']['factsheet'];
    $storedAnswer = getStoredAnswer($nid);

    if ($view === 'info') {

      // DISPLAY FACTSHEET
      echo '<body class="journey factsheet">';
      echo '<main class="factsheet">';
      echo $factsheet;
      echo '</main>';

      if ( $storedAnswer !== null ) {
        echo '<a class="button next" href="'
             . $routeUrl . '/'
             . (int)($nid + 2) . '">→</a>';
      } /* else { // LINK FROM FACTSHEET
              // BACK TO QUESTIONS (IF UNANSWERED)
        echo '<a href="'
             . $routeUrl . '/'
             . (int)($nid + 1) . '">→</a>';
      } */
      return;
    }

    $question = $data['question'];
    $answers  = $data['answers'];

    /* PREPARE ANSWER SET
    ------------------------------------------------------------------- */
    $seed = crc32(json_encode($route)); // 12345; // SET SEED
    mt_srand($seed);
    $right = [];
    $wrong = [];
    // SORT RIGHT/WRONG
    foreach ($answers as $answer) {
        if ($answer['fitness'] >= 100) {
            $right[] = $answer;
        } else {
            $wrong[] = $answer;
        }
    }
    // ADD ONE RIGHT ANSWER IF AVAILABLE
    $result = [];
    if (!empty($right)) {
        $result[] = $right[array_rand($right)];
        // REMOVE THE SELECTED RIGHT ANSWER FROM THE POOL
        $pool = array_filter(
            array_merge($right, $wrong),
            fn($a) => $a['AID'] !== $result[0]['AID']
        );
    } else {
        $pool = $wrong;
    }
    // SHUFFLE DETERMINISTICALLY
    shuffle($pool);
    // FILL UP TO 3 ANSWERS
    $result = array_merge($result, array_slice($pool, 0, 3 - count($result)));
    // SHUFFLE FINAL ORDER
    shuffle($result);
    // SET ANSWERS
    $answers = $result;

    /* CHECK IF STORED ANSWER IS RIGHT
    ------------------------------------------------------------------- */
    $storedAnswerRight = false;
    if ($storedAnswer !== null) {
        foreach ($answers as $answer) {
            if ($answer['AID'] == $storedAnswer) {
                $storedAnswerRight = $answer['fitness'] >= 100;
                break;
            }
        }
    }

    ?>
    <body class="journey questions<?= $storedAnswer !== null ? ' done '
                                   . ($storedAnswerRight ? ' y' : ' n')
                                   : '' ?>">
    <main class="quiz">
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
                <label class="quiz-option<?php
                             if ($storedAnswer != null) {
                               if ($answer['fitness'] >= 100) {
                                   echo " y";
                               } else {
                                   echo " n";
                               }
                               if ( $answer['AID'] == $storedAnswer ) {
                                   echo ' selected';
                               }
                              }
                           ?>">
                    <input
                        type="radio"
                        name="answer"
                        value="<?= $answer['AID'] ?>"
                        <?= $answer['AID'] == $storedAnswer ? 'checked' : '' ?>
                        <?= ($storedAnswer !== null) ? 'disabled' : '' ?>
                        required
                    >
                    <span>
                        <?= htmlspecialchars($answer['answer']) ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        </main>
        <?php if ($storedAnswer === null) {
            echo '<button class="button next" type="submit">→</button>';
        } else {
            echo '<a class="button next" href="' . $routeUrl . '/';
          if (trim($factsheet) != '') {
               echo (int)($nid + 1) . '/info">→</a>';
          } else {
               echo (int)($nid + 2) . '">→</a>';
          }
        } ?>
    </form>
    <?php
}

/* ========================================================================= */
