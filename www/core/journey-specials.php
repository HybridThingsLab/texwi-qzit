<?php
/* ========================================================================= */
/* SHOW DASHBOARD
============================================================================ */
function showDashboard(): void {

  echo '</head>' . "\n";
  echo '<body>' . "\n";
  echo '<main class="dashboard';

  $userHash = setUser();
  $responses = getUserResponses($userHash);
  $questionsAnswered = count($responses);
  if ( $questionsAnswered < 1 ) {
    echo ' empty">';
    echo '<h1>Noch keine Ergebnisse?!</h1>';
    echo '<a class="button nonext next" href="/another/question">Frage beantworten?!</a>';
/*
    echo '<form method="post" class="userpin" id="nickname">';
    echo '    <input class="pin" type="text" name="PinCode" required ';
    echo ' placeholder="A0DF-GHU2-LI32"';
    echo '>';
    echo '    <button type="submit" name="action" value="keepon">';
    echo '        Ich habe eine PIN!';
    echo '    </button>';
    echo '</form>';
*/
    echo '</main>';
    return;
  }

  echo '">';

  $questionIDs = [];
  $responseTimes = [];
  $quickestResponse = null;
  $slowestResponse = null;
  $totalResponseTime = 0;

  foreach ($responses as $response) {

     $questionID = (int)$response['QuestionID'];
     $fitness = $response['fitness'] !== null
         ? (float)$response['fitness']
         : null;
     $responseTime = (float)$response['responseTime'];
     $responseTimes[] = $responseTime;

     // LATEST QUESTIONS
     $latestQuestions[$questionID] = [
         'QuestionID' => $questionID,
         'AnswerID' => (int)$response['AnswerID'],
         'fitness' => $response['fitness'] !== null
             ? (float)$response['fitness']
             : null,
         'responseTime' => (float)$response['responseTime'],
         'RID' => (int)$response['RID']
     ];

     // RESPONSE TIMES
     $totalResponseTime += $responseTime;
     if ($quickestResponse === null || $responseTime < $quickestResponse) {
         $quickestResponse = $responseTime;
         $quickestResponseID = $questionID;
         $quickestResponseFitness = $fitness;
     }
     if ($slowestResponse === null || $responseTime > $slowestResponse) {
         $slowestResponse = $responseTime;
         $slowestResponseID = $questionID;
         $slowestResponseFitness = $fitness;
     }
  }

  $falseQuestions = [];
  $correctQuestions = [];
  foreach ($latestQuestions as $question) {
     if ($question['fitness'] === 100.0) {
         $correctQuestions[] = $question;
     }
     if ($question['fitness'] === 0.0) {
         $falseQuestions[] = $question;
     }
  }

  $uniqueQuestions = count($latestQuestions);
  $uniqueCorrect = count($correctQuestions);
  $correctPercentage = $uniqueQuestions > 0
      ? round(($uniqueCorrect / $uniqueQuestions) * 100, 1)
      : 0;

  $medianResponse = null;
  if (count($responseTimes) > 0) {
      sort($responseTimes);
      $count = count($responseTimes);
      $middle = intdiv($count, 2);
      if ($count % 2 === 0) {
          $medianResponse = round(
              ($responseTimes[$middle - 1] + $responseTimes[$middle]) / 2,
              2
          );
      } else {
          $medianResponse = round($responseTimes[$middle], 2);
      }
  }

  $stats = [
      'questionsAnswered' => $questionsAnswered,
      'quickestResponse' => $quickestResponse,
      'quickestResponseID' => $quickestResponseID,
      'quickestResponseFitness' => $quickestResponseFitness,
      'slowestResponse' => $slowestResponse,
      'slowestResponseID' => $slowestResponseID,
      'averageResponse' => $questionsAnswered > 0
          ? round($totalResponseTime / $questionsAnswered, 2)
          : null,
      'medianResponse' => $medianResponse,
      'uniqueQuestions' => $uniqueQuestions,
      'uniqueCorrect' => $uniqueCorrect,
      'uniqueFalse' => count($falseQuestions),
      'uniqueCorrectQuestions' => $correctQuestions,
      'uniqueFalseQuestions' => $falseQuestions,
      'correctPercentage' => $correctPercentage
  ];

  echo '<p class="colorbox stats done score">';
  echo '<span class="num">' . $stats['uniqueQuestions']  . '</span>';
  echo '<span class="description">verschiedene Fragen beantwortet</span>';
  echo '</p>';

  echo '<p class="colorbox stats done hits">';
  echo '<span class="num">' . $stats['correctPercentage']  . '&nbsp;% </span>';
  echo '<span class="description">davon waren richtig (';
  echo $stats['uniqueCorrect'];
  echo ' Fragen)</span>';
  echo '</p>';

  echo '<p class="colorbox stats done time">';
  echo '<span class="num">' . $stats['medianResponse']  . '</span>';
  echo '<span class="description">Sekunden durchschnittlich pro Frage</span>';
  echo '</p>';

/*
  echo '<ul class="stats">';
   echo '<li>Deine schnellste Antwort kam nach ';
   echo $stats['quickestResponse'];
   echo '&nbsp;Sekunden (<a href="/q/';
   echo $stats['quickestResponseID'];
   echo '">&quot;';
   echo getQuestion($stats['quickestResponseID']);
   echo '&quot;</a>). ';
   echo 'Die Antwort war ';
   if ( $stats['quickestResponseFitness'] >= 100.0 ) {
     echo 'richtig';
   } else {
     echo 'leider falsch';
   }
   echo '.</li>';

   echo '<li>Am längsten gebraucht hast du für die Antwort auf die Frage ';
   echo '<a href="/q/';
   echo $stats['slowestResponseID'];
   echo '">&quot;';
   echo getQuestion($stats['slowestResponseID']);
   echo '&quot;</a> ';
   echo ' und zwar '; 
   echo $stats['slowestResponse'];
   echo '&nbsp;Sekunden. ';
   echo 'Die Antwort war ';
   if (($stats['slowestResponseFitness'] ?? 0) >= 100.0) {
     echo 'richtig';
   } else {
     echo 'leider falsch';
   }
   echo '.</li>';
  echo '</ul>';
*/

  if ( count($stats['uniqueFalseQuestions']) > 0 ) {
    echo '<h1>Noch nicht richtig beantwortete Fragen</h1>';
    echo '<div class="colorbox center">';
  //echo '<p>Nicht richtig beantworte Fragen. Nochmal versuchen!</p>';
    echo '<ul class="questions">';
    foreach ($stats['uniqueFalseQuestions'] as $question) {
        $qid = $question['QuestionID'];
        echo '<li>';
        echo '<a href="/a/' . $qid . '">';
        echo getQuestion($qid);
        echo '</a>';
        echo '</li>';
    }
    echo '</ul>';
    echo '</div>';

    echo '<a class="button  next nonext" href="/wrong/answer">Das kann ich besser!</a>';
  } else {

    echo '<hr class="space m">';
    echo '<a class="button  next nonext" href="/another/question">Mehr Fragen!</a>';
  }
/*
  $pinCode = '';
  if (isset($_SESSION['PinCode'])) {
      $pinCode = htmlspecialchars($_SESSION['PinCode'], ENT_QUOTES, 'UTF-8');
  } else {
      $pinCode = '-';
  }
  echo '<form class="userpin readonly hide">';
  echo '    <input type="text" class="pin txtleft" name="PinCode" ' .
       '    value="' .$pinCode . '" readonly onfocus="this.select()">';
  echo '</form>';
  echo '<p class="info">PIN merken um später ';
  echo '<a href="/pin">weiterzuspielen</a></p>';
*/
  echo '</main>';
}
/* ========================================================================= */
/* SHOW PIN BOARD
============================================================================ */
function showPinboard(): void {

  setUser(); // IF COMING DIRECTLY VIA /pin

  echo '</head>' . "\n";
  echo '<body>' . "\n";
  echo '<main class="dashboard pinboard">';

  $nickName = '';
  if (isset($_SESSION['NickName'])) {
      $nickName =
          'value="' .
          htmlspecialchars($_SESSION['NickName'], ENT_QUOTES, 'UTF-8') .
          '"';
  } else {
      $nickName = 'placeholder="SPITZNAME"';
  }
  $pinCode = '';
  if (isset($_SESSION['PinCode'])) {
      $pinCode = htmlspecialchars($_SESSION['PinCode'], ENT_QUOTES, 'UTF-8');
  } else {
      $pinCode = 'A0DF-GHU2-LI32';
  }

  echo '<form method="post" class="userpin">';
  echo '    <input type="text" name="NickName" ' .
       $nickName . ' readonly>';
  echo '    <input type="text" name="PinCode" class="hidden" ';
  echo ' value="' . $pinCode . '">';
  echo '    <button type="submit" name="action" value="setnick">';
  echo '        Namen ändern';
  echo '    </button>';
  echo '</form>';

  echo '<p class="info txtcenter">Diese PIN merken um später weiterzuspielen</p>';
  echo '<form class="userpin readonly">';
  echo '    <input type="text" class="pin" name="PinCode" ' .
       '    value="' .$pinCode . '" readonly onfocus="this.select()">';
  echo '</form>';

  echo '<form method="post" class="userpin">';
  echo '    <input class="pin" type="text" name="PinCode" required ';
  echo ' placeholder="' . $pinCode . '"';
  echo '>';
  echo '    <button type="submit" name="action" value="keepon">';
  echo '        Mit anderer PIN weiterspielen!';
  echo '    </button>';
  echo '</form>';

  echo '</main>';
}
/* ========================================================================= */
/* SHOW SOLO QUESTION
============================================================================ */
function soloQuestion(int $qid, string $mode = ''): void {

  global $db;

  $nid = $qid; // THIS IS NO NODE -> USE QUESTION ID
  $JourneyHash = setJourney(-1,0); // THIS IS JOURNEY IS S0L0 (N0 ROUTE)

  // SET START TIME FOR QUESTION (IF NOT SET)
  if (!isset($_SESSION[$JourneyHash]['nodes'][$nid]['StartTime'])) {
      $_SESSION[$JourneyHash]['nodes'][$nid]['StartTime'] = microtime(true);
  }
  // RESET START/END (IF BOTH SET)
  else if (!isset($_SESSION[$JourneyHash]['nodes'][$nid]['StartTime']) &&
           !isset($_SESSION[$JourneyHash]['nodes'][$nid]['EndTime'])) {
           $_SESSION[$JourneyHash]['nodes'][$nid]['StartTime'] = microtime(true);
           unset($_SESSION[$JourneyHash]['nodes'][$nid]['EndTime']);
  }
      // LOAD QUESTION DATA
      $data = loadQuestion($qid);
  $factsheet = $data['factsheet']['factsheet'] ?? null;
   $question = $data['question'];
   $answers  = $data['answers'];

  /* CHECK IF STORED ANSWER IS RIGHT
  ------------------------------------------------------------------- */
  $storedAnswer = getStoredAnswer($JourneyHash, $nid);
  $storedAnswerRight = false;
  if ($storedAnswer !== null) {
      foreach ($answers as $answer) {
          if ($answer['AID'] == $storedAnswer) {
              $storedAnswerRight = $answer['fitness'] >= 100;
              break;
          }
      }
  }

  /* TRIGGER BOTCHECK BASED ON PREVIOUS RESPONSE TIME
  ------------------------------------------------------------------- */
  $nodes = $_SESSION[$JourneyHash]['nodes'] ?? [];
  $latestNid = array_key_last($nodes);
  $s = $nodes[$latestNid]['StartTime'] ?? 0;
  $e = $nodes[$latestNid]['EndTime'] ?? 0;
  $responseTime = $e - $s;
  if ( $responseTime > 0 &&
       $responseTime < 1.0 &&
      ($_SESSION['botcheckdone'] ?? false) == false) {
    $botcheck = true;
    $_SESSION['botcheckdone'] = true;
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
    $question = $data['question'];
    $answers  = $data['answers'];
    $factsheet = null;
    $storedAnswer = null;
    $storedAnswerRight = false;
    $_SESSION['botcheck'] = true;
    echo '<link rel="stylesheet" href="/assets/css/botcheck.css">' . "\n";
  } else {
    $botcheck = false;
    $_SESSION['botcheckdone'] = false;
  }

  /* PREPARE ANSWER SET
  ------------------------------------------------------------------- */
  $seed = $_SESSION['rndqseed'] ?? rand(); // SET SEED
  mt_srand($seed); $right = []; $wrong = [];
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
   <link rel="stylesheet" href="/assets/css/journey.css">
</head>
<body class="journey solo questions<?php

  if ($storedAnswer !== null) {
      echo ' done' . ($storedAnswerRight ? ' y' : ' n');
  }
  if (!empty(trim((string) $factsheet))) {
      echo ' proceed';
  }
?>">
<div class="splash"></div>
<main class="quiz questions solo">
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
        <?php /* if ($storedAnswer === null) {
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
        } */ ?>
<?php
        if ($storedAnswer === null) {
            $buttonclass = ' next nonext';
            $buttontext = 'Check die Antwort!';
            echo '<button class="button '
                 . $buttonclass
                 . '" type="submit">'
                 . $buttontext
                 . '</button>';
        } else {

                 $buttonclass = ' next nonext';
                 $buttontext = 'Neue Frage!';
                 if ($mode === 'wrong') {
                  $href = '/wrong/answer';
                 } else {
                  $href = '/another/question';
                 }
                 echo '<a class="button ' . $buttonclass
                                          . '" href="' . $href . '"'
                                          . 'class="' . $buttonclass
                                          . '">' . $buttontext . '</a>';

        }



?>
    </form>
</main>
<script src="/assets/js/quiz.js"></script>
<script src="/assets/js/ux.js"></script>
<?php

}
/* ========================================================================= */
/* SHOW PAGE
============================================================================ */
function showPage(string $page): void {

  $pageDir = $_SERVER['DOCUMENT_ROOT'] . '/pages/';
  $path = realpath($pageDir . $page . ".html");
  $base = realpath($pageDir);

  // SECURITY: ONLY ALLOW FILES INSIDE /standalone/
  if ($path === false || $base === false ||
      !str_starts_with($path, $base . DIRECTORY_SEPARATOR) ||
      !is_file($path)
  ) { http_response_code(404);
      echo $page . ' not found';
      return;
  }
  $html = file_get_contents($path);
  if ($html === false) {
      echo 'Could not load ' . $path;
      return;
  }
  echo '<main class="page">' . "\n";
  echo $html;
  echo '</main>' . "\n";
  return;
}
/* ========================================================================= */
/* SHOW SCOREBOARD FOR ROUTE/SESSION
============================================================================ */
function showScoreboard(int $nid, string $modus = 'default'): void {

    global $routeUrl;
    global $JourneyHash;

    $UserHash = setUser();
    $thisReferrer = referrerForJourney($JourneyHash);
    $routeID = getRouteID($JourneyHash);

   /* ===================================================================
     COLLECT JOURNEYS
    ===================================================================== */
    /* SAME ROUTE, SAME REFERRER, MAX 24H
       FALLBACK: SAME ROUTE, MAX 24H
    ------------------------------------------------------------------- */
    if ($modus == 'route-score') {

      $journeys = journeyPerUser(
          journeysPerRouteByReferrerTime($routeID, $thisReferrer)
      );
     if (count($journeys) < 5) {
       $journeys = journeyPerUser(
           journeysPerRouteByTime($routeID)
       );
     }

    /* TBD!
       SAME REFERRER, MAX 24H
       FALLBACK: MAX 24H
    ------------------------------------------------------------------- */
    } else if ($modus == 'user-score') {


    /* FALLBACK/DEFAULT (FOR NOW)
    ------------------------------------------------------------------- */
    } else {

      $journeys = journeyPerUser(
          journeysPerRouteByReferrerTime($routeID, $thisReferrer)
      );
      if (count($journeys) < 5) {
        $journeys = journeyPerUser(
            journeysPerRouteByReferrer($routeID, $thisReferrer)
        );
      }
      if (count($journeys) < 5) {
        $journeys = journeyPerUser(
            journeysPerRouteByTime($routeID)
        );
      }
      if (count($journeys) < 5) {
        $journeys = journeyPerUser(
            journeysPerRoute($routeID)
        );
      }
    }
   /* =================================================================== */

    /* COLLECT/PREPARE SCORES PER JOURNEY
    ------------------------------------------------------------------- */
    $scores = [];
    $thisUserScore = false;
    foreach ($journeys as $journey) {

        $jHash = $journey['JourneyHash'];
        $result = journeyScore($jHash, $nid);

        if ($journey['UserHash'] === $UserHash &&
            $journey['JourneyHash'] !== $JourneyHash) {
          continue;
        }

        if ($result !== null ) { //&& $result['score'] > 0) {

          $scores[$jHash]['score'] = $result['score'];
          $scores[$jHash]['speed'] = $result['speed'];
          $scores[$jHash]['averageHits'] = $result['averageHits'];
          $scores[$jHash]['averageTime'] = $result['averageTime'];

          $scores[$jHash]['JID'] = $journey['JID'];
          $scores[$jHash]['JourneyHash'] = $journey['JourneyHash'];
          $scores[$jHash]['UserHash'] = $journey['UserHash'];
          $scores[$jHash]['StartTime'] = $journey['StartTime'];
          $scores[$jHash]['NickName'] = getNickname($journey['UserHash'])
                                        ?? substr(htmlspecialchars($journey['UserHash']),0,12);
          if ($UserHash == $journey['UserHash'] ) {
            $thisUserScore = true;
          }
        }
    }
    usort($scores, function ($a, $b) {
        return $b['score'] <=> $a['score'];
    });

    /* CLOSE HEAD, OPEN BODY
    ------------------------------------------------------------------- */
    echo '</head>' . "\n";
    echo '<body class="journey scoreboard">' . "\n";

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

    /* RANKING LIST
    ------------------------------------------------------------------- */
    echo '<main class="quiz scoreboard">' . "\n";
    if ( !$thisUserScore ) {
      echo '<p id="score" class="error">Du bist leider nicht in dieser Rangliste</p>';
    }
    echo '<table class="ranking">' . "\n";
    echo '<thead>';
    echo '<tr class="header">';
    echo '<td class="title" colspan="3">Scoreboard</td>';
  //echo '<td class="score points"></td>';
    echo '<td class="score time"><img src="/assets/svg/icon_time-uibase.svg"></td>';
    echo '<td class="score hits"><img src="/assets/svg/icon_hits-uibase.svg"></td>';
    echo '</tr>' . "\n";
    echo '</thead>';
    echo '<tbody>';
    echo '<tr><td></td><td></td><td></td><td></td><td></td></tr>';

    $step = 1;
    foreach ($scores as $entry) {

       $name = $entry['NickName'];
       $jHash = $entry['JourneyHash'];
       $uHash = $entry['UserHash'];
       $score = number_format($entry['score'],2);
       $speed = number_format($entry['speed'],2);
       $averageHits = $entry['averageHits'];
       $averageTime = $entry['averageTime'];
       if ( $averageTime > 60 ) {
         $averageTime = '> 60';
       } else {
         $averageTime = number_format($entry['averageTime'],2);
       }

       echo '<tr';
     //if ($uHash == $UserHash) {
       if ($jHash == $JourneyHash) {
         echo ' class="you" id="score" ';
       //$name = 'Du';
         $tdname = '<td class="name"><a href="/show/dashboard">' . $name . '</a></td>';
       } else {
         $tdname = '<td class="name">' . $name . '</td>';
       }
       echo '>';
       echo '<td class="n">' . str_pad($step,2,'0',STR_PAD_LEFT) . '</td>';
       echo '<td class="avatar"><img src="/assets/svg/stoffie_happy_01.svg"></td>';
       echo $tdname;
     //echo '<td class="score points">' . $score . '</td>';
     //echo '<td class="score time">' . $averageTime . '<span class="unit">&#8239;s</span></td>';
       echo '<td class="score time">' . $speed . '</td>';
       echo '<td class="score hits">' . $averageHits . '<span class="unit">&#8239;%</span></td>';
       echo '</tr>' . "\n";

       $step++;
    }
    echo '</tbody>';
    echo '</table>' . "\n";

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
    echo '</main>'. "\n";

    /* SCROLL OWN SCORE INTO VIEW
    ------------------------------------------------------------------- */
    echo '<script>document.getElementById(\'score\')?.scrollIntoView();</script>' . "\n";

}
/* ========================================================================= */
