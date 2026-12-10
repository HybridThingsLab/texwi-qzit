<?php

/* ========================================================================= */
/* RENDER NODE
============================================================================ */
function renderNode(array $route, int $nid): void {

    global $db;
    global $rid;
    global $routeUrl;
    global $routeName;
    global $JourneyHash;

    /* COUNT/HANDLE  NODES
    ------------------------------------------------------------------- */
    $nodesMax = count($route);
    if ($nid > $nodesMax) {
        echo 'NO SUCH NODE. GO TO START.';
        return;
    } else if ($nid == $nodesMax) {

        // COLLECT ALL QUESTIONS
        $questionNodes = [];
        foreach ($route as $item) {
           if ($item['isType'] === 'question') {
               $questionNodes[$item['position'] - 1] = $item;
           }
        }
        $questionsMax = count($questionNodes);
        // COLLECT WHAT IS DONE
        $questionsDone = count(array_filter(
            $_SESSION[$JourneyHash]['nodes'] ?? [],
            fn($item) => !empty($item['EndTime'])
        ));

        if ($questionsDone >= $questionsMax) { // ALL DONE

          // END JOURNEY (SET ENDTIME)
          endJourney();

        } else { // STILL THINGS TODO

         // COLLECT NOT ANSWERED
         $nodes = $_SESSION[$JourneyHash]['nodes'] ?? [];
         $questionsTodo = array_filter(
             $questionNodes,
             function ($item, $key) use ($nodes) {
                 return !isset($nodes[$key]['EndTime'])
                     || empty($nodes[$key]['EndTime']);
             },
             ARRAY_FILTER_USE_BOTH
         );
         $questionTodo = reset($questionsTodo)['position'] ?? null;
         echo '<main>';
         echo '<p><a href="' .
                   $routeUrl . '/' . $questionTodo .
                  '">Da fehlt noch was!</a>' .
              '</p>';
         echo '</main>';
         return;
        }
        // THIS IS THE END. THE ONLY END MY FRIEND
        renderEnd($route,$nodesMax);
        return;
    }

    /* RESET JOURNEY ON NODE=0 IF END WAS REACHED (STATUS=DONE)
    ------------------------------------------------------------------- */
    if ($nid == 0 &&
        isset($_SESSION[$JourneyHash]['status'])) {
      $_SESSION[$JourneyHash] = []; // CLEAR JOURNEY
      if ( $rid != '' ) {
        unset($_SESSION['journeys'][$rid]);
        $JourneyHash = setJourney($rid);
      }
    }

    /* COUNT STEPS:
       COMPLICATED BECAUSE FACTSHEETS ARE NOT SEPARATE NODES :(
    ------------------------------------------------------------------- */
    if (!isset($_SESSION[$JourneyHash]['maxSteps'])) {
        $thisNID = 0;
        $maxSteps = 0;
        $_SESSION[$JourneyHash]['currentStep'][$thisNID] = 0;
        foreach ($route as $node) {
           $qid = intval($node['isID']);
           $query = $db->prepare("
               SELECT f.FID, f.factsheet
               FROM question_factsheet qf
               JOIN factsheets f ON f.FID = qf.factsheetID
               WHERE qf.questionID = ?
               LIMIT 1
           ");
           $query->execute([$qid]);
           $hasFactsheet = $query->fetch(PDO::FETCH_ASSOC);
           if ($hasFactsheet !== false) {
               $maxSteps++;
               $_SESSION[$JourneyHash]['factsheet'][$thisNID] = "Y";
           }
           $maxSteps++;
           $_SESSION[$JourneyHash]['currentStep'][$thisNID] = $maxSteps;
           $thisNID++;
        }
        $_SESSION[$JourneyHash]['maxSteps'] = $maxSteps + 1;
    }

    /* TRIGGER BOTCHECK BASED ON PREVIOUS RESPONSE TIME
    ------------------------------------------------------------------- */
    $n = max(0,$nid);
    $s = $_SESSION[$JourneyHash]['nodes'][$n]['StartTime'] ?? '0';
    $e = $_SESSION[$JourneyHash]['nodes'][$n]['EndTime'] ?? '0';
    $responseTime = $e - $s;
    if ( $responseTime > 0 &&
         $responseTime < 1 &&
        ($_SESSION['botcheckdone'] ?? false) == false) {
      $botcheck = true;
      $_SESSION['botcheckdone'] = true;
    } else {
      $botcheck = false;
      $_SESSION['botcheckdone'] = false;
    }

    /* HANDLE DIFFERENT NODE TYPES
    ------------------------------------------------------------------- */
    $node = $route[$nid];
    $type = $node['isType']; if ($botcheck) { $type = 'botcheck'; }
    $id   = $node['isID'];

    echo '    <link rel="stylesheet" href="/assets/css/journey.css" />' . "\n";

    switch ($type) {

        case 'question':

            echo '    <title>' . $routeName . '</title>';
            echo '</head>' . "\n";
            $data = loadQuestion($id);
            renderQuestion($data, $nid);
            break;

        case 'standalone':

            if ($id == "_scoreboard.html") {
                showScoreboard($nid);
                break;
            }
            if ($id == "_scoreroute.html") {
                showScoreboard($nid, 'route-score');
                break;
            }

            renderStandalone($id, $nid);
            break;

        case 'botcheck':

            echo '    <title>Oh! Bist du ein Roboter?</title>' . "\n";
            echo '    <link rel="stylesheet" href="/assets/css/botcheck.css" />' . "\n";
            echo '</head>' . "\n";
            $data = ['botcheck' => true,
                     'question' =>
                    ['QID' => 0,
                     'question' => 'Oh?! Das ging aber schnell. Bist du ein Roboter?',],
                     'answers' => [
                    ['AID' => -1, 'fitness' => 100,
                     'answer' => 'Ich bin ein Mensch!'],
                    ['AID' => -2, 'fitness' => 0,
                     'answer' => 'Gut erkannt. Ich bin ein Roboter.'],
                    ['AID' => -2, 'fitness' => 0,
                     'answer' => 'Stimmt. Ich bin ein Roboter.'],],
                    ];
            renderQuestion($data, $nid);
            break;

        default:

            echo '<body>' . "\n";
            echo 'Unknown node type ' . $type . '.';
            break;
    }

}

/* ========================================================================= */
/* LOAD QUESTION DATA (QID)
============================================================================ */
function loadQuestion(int $qid): array {

    global $db;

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
        'factsheet'     => $factsheet,
    ];
}

/* ========================================================================= */
/* RENDER QUESTION
============================================================================ */
function renderQuestion(array $data, int $nid): void
{
    global $view;
    global $route;
    global $routeUrl;
    global $JourneyHash;

    // SET START TIME FOR QUESTION
    if (!isset($_SESSION[$JourneyHash]['nodes'][$nid]['StartTime'])) {
        $_SESSION[$JourneyHash]['nodes'][$nid]['StartTime'] = microtime(true);
    }
    $starttime = $_SESSION[$JourneyHash]['nodes'][$nid]['StartTime'];
    $timetogo = max(0,ceil(30-(microtime(true)-$starttime)));

    $buttontext = '→';
    $buttonclass = ' arrow';

    $maxSteps = $_SESSION[$JourneyHash]['maxSteps'];
    if (isset($_SESSION[$JourneyHash]['factsheet'][$nid]) &&
        $_SESSION[$JourneyHash]['factsheet'][$nid] == "Y") {
        $currentStep = $_SESSION[$JourneyHash]['currentStep'][$nid] - 1;
    } else {
        $currentStep = $_SESSION[$JourneyHash]['currentStep'][$nid];
    }
    $storedAnswer = getStoredAnswer($JourneyHash, $nid);

    $question   = $data['question'];
    $answers    = $data['answers'];
    $factsheet  = $data['factsheet']['factsheet'] ?? null;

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
    $timebonus = $_SESSION[$JourneyHash]['nodes'][$nid]['timebonus']
                 ?? null;

    /* HANDLE BOTCHECK
    ------------------------------------------------------------------- */
    $botcheck   = $data['botcheck'] ?? false;
    if ( $botcheck == true ) {
      $storedAnswer = null;
      $storedAnswerRight = false;
      $_SESSION['botcheck'] = true;
    }

    /* DISPLAY FACTSHEET (view=info)
    ------------------------------------------------------------------- */
    if ($view === 'info' && !$botcheck) {

      $currentStep = $_SESSION[$JourneyHash]['currentStep'][$nid];

      $buttontext = 'Nächste Frage →';
      $buttonclass = ' text';

      echo '<body class="journey factsheet';
           if ( $storedAnswerRight ) { echo ' y '; }
           else { echo ' n '; }
      echo 'rnd-' . (int) date('s');
      echo '">';
      echo '<div class="splash factsheet';
           if ( $storedAnswerRight ) { echo ' y '; }
           else { echo ' n '; }
      echo 'rnd-' . (int) date('s');
      echo '"></div>';
      echo '<div id="gamification">';
      echo '<div class="journey-steps">';
       for ($step = 1; $step <= $maxSteps; $step++) {
            $class = $step <= $currentStep
                   ? 'journey-step completed'
                   : 'journey-step';
            echo '<div class="' . $class . '"></div>';
       }
      echo '</div>' . "\n";
      echo '</div>' . "\n";
      echo '<main class="quiz factsheet">';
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
    $seed = crc32(json_encode($JourneyHash)); // SET SEED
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
    <div id="gamification">
<?php

    echo '     ';
    echo '<div class="journey-steps">';
     for ($step = 1; $step <= $maxSteps; $step++) {
          $class = $step <= $currentStep
                 ? 'journey-step completed'
                 : 'journey-step';
          echo '<div class="' . $class . '"></div>';
     }
    echo '</div>' . "\n";
?>     <div id="quiz-timer"
            class="quiz-timer"
            <?= $timetogo !== null ? 'data-timetogo="'.$timetogo.'"'
                                     : '' ?>
            <?= $timebonus !== null ? 'data-timebonus="'.$timebonus.'"'
                                      : '' ?>
            data-duration="30"
            aria-label="Verbleibende Zeit">
       <span class="quiz-timer__value"><?=
        $timebonus !== null ? $timebonus : '30'
        ?></span>
     </div>
    </div>
    <main class="quiz questions">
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
            <legend class="rnd-<?= (int) date('s') ?>">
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
    <script src="/assets/js/countdown.js"></script>
    <script src="/assets/js/quiz.js"></script>
    <script src="/assets/js/ux.js"></script>
<?php
}

/* ========================================================================= */
/* RENDER STANDALONE
============================================================================ */
function renderStandalone(string $file, int $nid): void
{
    global $route;
    global $routeUrl;
    global $JourneyHash;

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
  //$html = file_get_contents($path);
    $html = optimizeHTML($path);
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

    // OPTIMIZE VIDEOS
    optimizeVideos($dom, $path);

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

    /* GAMIFICATION/STEP-COUNTER
    ------------------------------------------------------------------- */
    $maxSteps = $_SESSION[$JourneyHash]['maxSteps'];
    $currentStep = $_SESSION[$JourneyHash]['currentStep'][$nid];

    echo '<div id="gamification">';
    echo '<div class="journey-steps">';
     for ($step = 1; $step <= $maxSteps; $step++) {
          $class = $step <= $currentStep
                 ? 'journey-step completed'
                 : 'journey-step';
          echo '<div class="' . $class . '"></div>';
     }
    echo '</div>' . "\n";
    echo '</div>' . "\n";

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
  //$html = file_get_contents($path);
    $html = optimizeHTML($path);
    if ($html === false) {
        echo 'Could not load ' . $path;
        return;
    }

    setUser(); // INIT USER ALREADY ON LANDING PAGES

    echo $html;
    return;
}

/* ========================================================================= */
/* RENDER THE END
============================================================================ */
function renderEnd(array $route, int $nodesMax): void
{
  global $db;
  global $rid;
  global $routeUrl;
  global $routeName;
  global $JourneyHash;

  echo '    <link rel="stylesheet" href="/assets/css/journey.css" />' . "\n";
  echo '</head>' . "\n";
  echo '<body>' . "\n";

  $query = $db->prepare("
      SELECT
          r.RID,
          r.routeName,
          r.shareCode
      FROM route_next rn
      JOIN routes r
          ON r.RID = rn.nextRouteID
      WHERE rn.thisRouteID = ?
      LIMIT 1
  ");
  $query->execute([$rid]);
  $nextRoute = $query->fetch(PDO::FETCH_ASSOC);

  $journeyResults = journeyScore($JourneyHash, $nodesMax);

  $journeyScore = $journeyResults['averageHits'];
  $journeyNumQuestions = $journeyResults['numQuestions'];
  $journeyCorrectAnswers = $journeyResults['correctAnswers'];
  if ( $journeyScore > 99 ) {
    $classFeedback = ' excellent';
    $textFeedback = 'Alles richtig! Stark!';
  } elseif ( $journeyScore > 50 ) {
   $classFeedback = ' good';
   $textFeedback = 'Gut gemacht! Ein paar Fallen waren dabei.';
  } elseif ( $journeyScore === 50 ) {
   $classFeedback = ' ok';
   $textFeedback = 'Nicht schlecht. Die Hälfte richtig.';
  } else {
   $classFeedback = ' notso';
   $textFeedback = 'Nicht so dein Thema? '
                 . '<a href="' . $routeUrl  . '/-/again">'
                 . 'Noch mal probieren!</a>';
  }

  echo '<main class="theend' . $classFeedback . '">' . "\n";
    echo '<h1 class="center">' . $routeName . '</h1>';
    echo '<p class="center numcheck">'
             . $journeyCorrectAnswers
             . '/'
             . $journeyNumQuestions .
       '</p>';
    echo '<p class="center feedback">' . $textFeedback . '</p>';
    if ($nextRoute) {
    echo '<a class="button next" href="/'
         . $nextRoute['shareCode'] . '"></a>' . "\n";
    }
    echo '<a class="button next text" href="/topics">Anderes Thema wählen</a>' . "\n";
    if ( $classFeedback != ' notso' &&
         $classFeedback != ' excellent' ) {
      echo '<p class="center again"><a href="' . $routeUrl. '/-/again">'
                                               . 'Diese Route noch einmal'
                                               . '</a></p>' . "\n";
    }
  echo '<a class="button share text" href="/topics">';
  echo 'Freund:innen einladen';
  echo '</a>';
  echo '</main>' . "\n";
  echo '<script src="/assets/js/ux.js"></script>';
}
/* ========================================================================= */
