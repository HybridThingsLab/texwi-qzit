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
        // THIS IS THE END. THE ONLY END MY FRIEND
        renderEnd($route);
        return;
    }

    $node = $route[$nid];
    $type = $node['isType'];
    $id   = $node['isID'];

    echo '<link rel="stylesheet" href="/assets/css/journey.css" />' . "\n";
    echo '</head>' . "\n";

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

            echo '<body>' . "\n";
            echo 'Unknown node type.';
            break;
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

    $buttontext = '→';
    $buttonclass = ' arrow';

    $factsheet = $data['factsheet']['factsheet'];
    $storedAnswer = getStoredAnswer($nid);

    $question = $data['question'];
    $answers  = $data['answers'];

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

    /* DISPLAY FACTSHEET (view=info)
    ------------------------------------------------------------------- */
    if ($view === 'info') {

      $buttontext = 'Nächste Frage →';
      $buttonclass = ' text';

      echo '<body class="journey factsheet';
           if ( $storedAnswerRight ) { echo ' y'; }
           else { echo ' n'; }
      echo '">';
      echo '<main class="factsheet">';
      echo '<div>' . "\n";
      echo $factsheet;
      echo '</div>' . "\n";
      if ( $storedAnswer !== null ) {
        echo '<a class="button next'
             . $buttonclass
             . '" href="'
             . $routeUrl . '/'
             . (int)($nid + 2) . '">'
             . $buttontext . '</a>';
      } /* else { // LINK FROM FACTSHEET
              // BACK TO QUESTIONS (IF UNANSWERED)
        echo '<a href="'
             . $routeUrl . '/'
             . (int)($nid + 1) . '">→</a>';
      } */
      echo '</main>';
      return;
    }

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
    }
    // SHUFFLE DETERMINISTICALLY
    shuffle($wrong);
    // FILL UP TO 3 ANSWERS
    $result = array_merge($result, array_slice($wrong, 0, 3 - count($result)));
    // SHUFFLE FINAL ORDER
    shuffle($result);
    // SET ANSWERS
    $answers = $result;

    ?>
    <body class="journey questions
        <?= $storedAnswer !== null ? ' done' . ($storedAnswerRight ? ' y' : ' n') : '' ?>
        <?= !empty(trim((string)$factsheet)) ? ' proceed' : '' ?>">
    <div class="splash"></div>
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
                        value="<?= $answer['AID'] ?>"<?php
                              if ($answer['AID'] == $storedAnswer) {
                                  echo ' checked ';
                                  echo 'id="check"';
                              }
                              if ($storedAnswer !== null) {
                                  echo ' disabled';
                              }

                        ?> required
                    >
                    <span><?= htmlspecialchars($answer['answer']) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <?php if ($storedAnswer === null) {
            $buttonclass = ' text';
            $buttontext = 'Nächste Frage →';
            echo '<button class="button next'
                 . $buttonclass
                 . '" type="submit">'
                 . $buttontext
                 . '</button>';
        } else {
            if (trim($factsheet) != '') {
                 $buttonclass = ' text factsheet';
                 $buttontext = 'Mehr erfahren!';
                 echo '<a class="button next' . $buttonclass
                                              . '" href="'
                                              . $routeUrl . '/';
                 echo (int)($nid + 1) . '/info">'
                                      . $buttontext . '</a>' . "\n";
                 echo '<script>setTimeout(()=>location.href=\''
                      . $routeUrl . '/';
                 echo (int)($nid + 1) . '/info'
                      . '\',3000);</script>' . "\n";
            } else {
                 $buttonclass = ' text';
                 $buttontext = 'Nächste Frage →';
                 echo '<a class="button next' . $buttonclass
                                              . '" href="'
                                              . $routeUrl . '/';
                 echo (int)($nid + 2) . '" class="' . $buttonclass .
                                      '">' . $buttontext . '</a>';
            }
        } ?>
    </form>
    </main>
    <script src="/assets/js/ux.js"></script>
    <?php
}

/* ========================================================================= */
/* RENDER THE END
============================================================================ */
function renderEnd(array $route): void
{
  global $routeUrl;

  echo '<link rel="stylesheet" href="/assets/css/journey.css" />' . "\n";
  echo '</head>' . "\n";
  echo '<body class="journey theend">' . "\n";
  echo '<main class="theend">' . "\n";
  echo '<p>THIS IS THE END. THE ONLY END MY FRIEND.</p>' . "\n";
  echo '<p><a href="' . $routeUrl  . '/-/again">Nochmal probieren</a></p>' . "\n";
  echo '<p><a href="/another/quiz">Anderes Quiz</a></p>' . "\n";
  echo '</main>' . "\n";

}

/* ========================================================================= */
