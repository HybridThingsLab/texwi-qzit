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

    switch ($type) {

        case 'question':

            echo '</head>' . "\n";
            $data = loadQuestion($db, $id);
            renderQuestion($data, $nid);
            break;

        case 'standalone':

            renderStandalone($id, $nid);
            break;

        default:

            echo '<body>' . "\n";
            echo 'Unknown node type' . $type . '.';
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
/*
---------------------------------------------------------------------------- */
function storeAnswer(PDO $db, int $nid, int $qid, int $aid): void {

    global $journey;

    $_SESSION[$journey]['nodes'][$nid]['qid'] = $qid;
    $_SESSION[$journey]['nodes'][$nid]['answer'] = $aid;

    $_SESSION[$journey]['nodes'][$nid]['EndTime'] = microtime(true);

    $startTime = $_SESSION[$journey]['nodes'][$nid]['StartTime'];
    $endTime = $_SESSION[$journey]['nodes'][$nid]['EndTime'];

    $startDateTime = DateTimeImmutable::createFromFormat(
        'U.u',
        sprintf('%.6F', $startTime)
    );
    $endDateTime = DateTimeImmutable::createFromFormat(
        'U.u',
        sprintf('%.6F', $endTime)
    );

    $query = $db->prepare("
        INSERT INTO responses
            (JourneyID, QuestionID, AnswerID, StartTime, EndTime)
        VALUES
            (?, ?, ?, ?, ?)
    ");
    $query->execute([
        $journey,
        $qid,
        $aid,
        $startDateTime->format('Y-m-d H:i:s.u'),
        $endDateTime->format('Y-m-d H:i:s.u')
    ]);
}
/*
---------------------------------------------------------------------------- */
function getStoredAnswer(int $nid): ?int {

    global $journey;
    return $_SESSION[$journey]['nodes'][$nid]['answer'] ?? null;
}
/*
---------------------------------------------------------------------------- */
function getStoredResponse(int $nid): ?array
{
    global $journey, $route, $db;
    $node = $route[$nid] ?? null;
    if (!$node || $node['isType'] !== 'question') {
        return null;
    }
    $query = $db->prepare("
        SELECT
            r.RID,
            r.JourneyID,
            r.QuestionID,
            r.AnswerID,
            r.StartTime,
            r.EndTime,
            TIMESTAMPDIFF(
                MICROSECOND,
                r.StartTime,
                r.EndTime
            ) / 1000000 AS responseTime,
            qaf.fitness
        FROM responses r
        LEFT JOIN q_a_fit qaf
            ON qaf.questionID = r.QuestionID
           AND qaf.answerID = r.AnswerID
        WHERE r.JourneyID = ?
          AND r.QuestionID = ?
        ORDER BY r.RID DESC
        LIMIT 1
    ");
    $query->execute([
        $journey,
        $node['isID']
    ]);
    $response = $query->fetch(PDO::FETCH_ASSOC);

    return $response ?: null;
}
/*
---------------------------------------------------------------------------- */

/* ========================================================================= */
/* RENDER QUESTION
============================================================================ */
function renderQuestion(array $data, int $nid): void
{
    global $view;
    global $route;
    global $routeUrl;
    global $journey;

    // SET START TIME FOR QUESTION
    if (!isset($_SESSION[$journey]['nodes'][$nid]['StartTime'])) {
        $_SESSION[$journey]['nodes'][$nid]['StartTime'] = microtime(true);
    }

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
<body class="journey questions<?php

  if ($storedAnswer !== null) {
      echo ' done' . ($storedAnswerRight ? ' y' : ' n');
  }
  if (!empty(trim((string) $factsheet))) {
      echo ' proceed';
  }
?>">

    <div class="splash"></div>
    <div id="gamification"></div>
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
             <span><?= htmlspecialchars($question['question']) ?></span>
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
    <script src="/assets/js/quiz.js"></script>
    <script src="/assets/js/ux.js"></script>
<?php
}

/* ========================================================================= */
/* RENDER STANDALONE
============================================================================ */
function renderStandalone(string $file, int $nid): void
{
    global $routeUrl;

    $standaloneDir = $_SERVER['DOCUMENT_ROOT'] . '/standalone/';
    $path = realpath($standaloneDir . $file);
    $base = realpath($standaloneDir);

    // SECURITY: ONLY ALLOW FILES INSIDE /standalone/
    if ($path === false || $base === false ||
        !str_starts_with($path, $base . DIRECTORY_SEPARATOR) ||
        !is_file($path)
    ) { echo 'Standalone node not found.';
        return;
    }
    $html = file_get_contents($path);
    if ($html === false) {
        echo 'Could not load standalone node.';
        return;
    }

    //echo $html; // DEBUG: JUST SHOW UNPARSED HTML
    //return; // DEBUG: JUST SHOW UNPARSED HTML

    // PARSE STANDALONE HTML DOCUMENT
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML(
        '<?xml encoding="UTF-8">' . $html,
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();

    /* HEAD
    ------------------------------------------------------------------- */
    $head = $dom->getElementsByTagName('head')->item(0);

    if ($head) {
        foreach ($head->childNodes as $child) {

            // DO NOT DUPLICATE STUFF
            // ALREADY SUPLLIED BY THE OUTER DOCUMENT
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }
            $tag = strtolower($child->nodeName);
            if ($tag === 'meta') {
                $charset = $child->getAttribute('charset');
                if ($charset !== '') {
                    continue;
                }
                $name = strtolower($child->getAttribute('name'));
                if ($name === 'viewport') {
                    continue;
                }
            }
            // DO NOT ADD ANOTHER TITLE
            // THE OUTER DOCUMENT ALREADY HAS ONE
            if ($tag === 'title') {
                continue;
            }
            echo $dom->saveHTML($child) . "\n";
        }
    }
    // CLOSE THE OUTER HEAD AND OPEN THE OUTER BODY
    echo '</head>' . "\n";
    echo '<body class="journey standalone">' . "\n";

    /* BODY
    ------------------------------------------------------------------- */
    $body = $dom->getElementsByTagName('body')->item(0);

    if ($body) {

        foreach ($body->childNodes as $child) {
            echo $dom->saveHTML($child);
        }
    }

    /* NEXT BUTTON
    ------------------------------------------------------------------- */
    $nextUrl = htmlspecialchars(
        $routeUrl . '/' . ($nid + 2),
        ENT_QUOTES,
        'UTF-8'
    );
    echo '
        <a class="button next text" href="' . $nextUrl . '">
            Nächste Frage →
        </a>
    ';
}

/* ========================================================================= */
/* RENDER LANDING PAGE
============================================================================ */
function renderLanding(string $file): void
{
    $landingDir = $_SERVER['DOCUMENT_ROOT'] . '/landing/';
    $path = realpath($landingDir . $file . '.html');
    $base = realpath($landingDir);

    // SECURITY: ONLY ALLOW FILES INSIDE /landing/
    if ($path === false || $base === false ||
        !str_starts_with($path, $base . DIRECTORY_SEPARATOR) ||
        !is_file($path)
    ) { http_response_code(404);
        echo $file . ' not found';
        return;
    }
    $html = file_get_contents($path);
    if ($html === false) {
        echo 'Could not load ' . $path;
        return;
    }

    echo $html;
    return;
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
