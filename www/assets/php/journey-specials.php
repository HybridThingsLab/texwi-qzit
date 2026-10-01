<?php
/* ========================================================================= */
/* SHOW DASHBOARD
============================================================================ */
function showDashboard(): void {

  echo '</head>' . "\n";
  echo '<body>' . "\n";
  echo '<main class="dashboard">';

  if (isset($_SESSION['UserName'])) {
      $UserNameInput = 'value="' . $_SESSION['UserName']  . '"';
  } else {
      $UserNameInput = 'placeholder="SPITZNAME"';
  }
  if (isset($_SESSION['UserKey'])) {
      $UserKeyInput = 'value="' . $_SESSION['UserKey']  . '"';
  } else {
      $UserKeyInput = 'placeholder="KEYCODE"';
  }

  echo '<form method="post" class="userpin">';
  echo '    <input type="text" name="UserName" ';
  echo      $UserNameInput . ' required>';
  echo '    <input type="text" name="UserKey" ';
  echo      $UserKeyInput . ' required>';
  echo '    <button type="submit">Continue</button>';
  echo '</form>';


  $userHash = setUser();
  $responses = getUserResponses($userHash);
  $questionsAnswered = count($responses);

  $questionIDs = [];
  $correctQuestions = [];
  $falseQuestions = [];

  $quickestResponse = null;
  $slowestResponse = null;
  $totalResponseTime = 0;

  foreach ($responses as $response) {

     $questionID = (int)$response['QuestionID'];
     $fitness = $response['fitness'] !== null
         ? (float)$response['fitness']
         : null;
     $responseTime = (float)$response['responseTime'];

     // UNIQ QUESTIONS
     $questionIDs[$questionID] = true;

     // CORRECT/FALSE QUESTIONS
     if ($fitness === 100.0) {
          $correctQuestions[$questionID] = [
             'QuestionID' => $questionID,
             'fitness' => $fitness
         ];
     }
     if ($fitness === 0.0) {
         $falseQuestions[$questionID] = [
             'QuestionID' => $questionID,
             'fitness' => $fitness
         ];
     }

     // RESPONSE TIMES
     $totalResponseTime += $responseTime;
     if ($quickestResponse === null || $responseTime < $quickestResponse) {
         $quickestResponse = $responseTime;
     }
     if ($slowestResponse === null || $responseTime > $slowestResponse) {
         $slowestResponse = $responseTime;
     }
  }

  $stats = [
      'questionsAnswered' => $questionsAnswered,
      'uniqueQuestions' => count($questionIDs),
      'uniqueCorrect' => count($correctQuestions),
      'uniqueFalse' => count($falseQuestions),
      'quickestResponse' => $quickestResponse,
      'slowestResponse' => $slowestResponse,
      'averageResponse' => $questionsAnswered > 0
          ? round($totalResponseTime / $questionsAnswered, 2)
          : null,
      'uniqueCorrectQuestions' => array_values($correctQuestions),
      'uniqueFalseQuestions' => array_values($falseQuestions)
  ];

  echo 'Questions answered: ' . $stats['questionsAnswered'] . '<br>';
  echo 'Unique questions: ' . $stats['uniqueQuestions'] . '<br>';
  echo 'Unique correct: ' . $stats['uniqueCorrect'] . '<br>';
  echo 'Unique false: ' . $stats['uniqueFalse'] . '<br>';

  echo 'Quickest response: ' . $stats['quickestResponse'] . ' seconds<br>';
  echo 'Slowest response: ' . $stats['slowestResponse'] . ' seconds<br>';
  echo 'Average response: ' . $stats['averageResponse'] . ' seconds<br>';

  echo '<h3>Correct questions</h3>';
  foreach ($stats['uniqueCorrectQuestions'] as $question) {
      echo 'Question ID: ' . $question['QuestionID'];
      echo ' — Fitness: ' . $question['fitness'];
      echo '<br>';
  }

  echo '<h3>False questions</h3>';
  foreach ($stats['uniqueFalseQuestions'] as $question) {
      echo 'Question ID: ' . $question['QuestionID'];
      echo ' — Fitness: ' . $question['fitness'];
      echo '<br>';
  }


  echo '<p class="colorbox stats done">';
  echo '<span class="num">60</span>';
  echo '<span class="description">Fragen beantwortet</span>';
  echo '</p>';

  echo '<ul class="stats">';
  echo '<li>Davon 40 richtig (d.h. 23 falsch)</li>';
  echo '<li>Das ist eine Trefferquote von ca. 63,5&nbsp;%.</li>';
  echo '<li>Du hast dir im Durchschnitt 5.6&nbsp;Sekunden Zeit pro Frage genommen.</li>';
  echo '<li>Deine schnellste Antwort kam nach 3.6&nbsp;Sekunden (&quot;<a href="/q/1">Woher kommt Baumwolle?</a>&quot;). Die Antwort war leider falsch.</li>';
  echo '<li>Am längsten gebraucht hast du für die Antwort auf die Frage &quot;<a href="/q/8">Warum kann ein Wollpullover trotz höherem Kaufpreis nachhaltiger sein?</a>&quot; und zwar 32.7&nbsp;Sekunden. Die Antwort war richtig.</li>';
  echo '</ul>';

  echo '<p class="h2"><a href="/another/question">Zufällige Frage beantworten!</a></p>';

  echo '<h2>Nicht richtig beantworte Fragen. Nochmal versuchen!</h2>';
  echo '<ul class="questions">';?>
<li><a href="/q/2">Warum ist Baumwolle nicht automatisch nachhaltig?</a></li>
<li><a href="/q/3">Woraus besteht Baumwolle?</a></li>
<li><a href="/q/4">Wie viel Wasser wird durchschnittlich benötigt, um genug Baumwolle für ein einziges T-Shirt zu produzieren?</a></li>
<li><a href="/q/5">Welche dieser Tiergruppen liefern Wollfasern für die Textilherstellung?</a></li>
<li><a href="/q/6">Warum nimmt Wolle Gerüche oft langsamer an als viele Kunstfasern?</a></li>
<li><a href="/q/7">Welche besondere Eigenschaft besitzt die Oberfläche von Wollfasern?</a></li>
<li><a href="/q/8">Warum kann ein Wollpullover trotz höherem Kaufpreis nachhaltiger sein?</a></li>
<li><a href="/q/9">Woraus werden die meisten Kunstfasern hergestellt?</a></li>
<li><a href="/q/10">Welche Aussage zu Kunstfasern stimmt?</a></li>
<li><a href="/q/11">Warum werden Kunstfasern häufig in Sportbekleidung eingesetzt?</a></li>
<li><a href="/q/12">Warum werden Kunstfasern häufig mit Naturfasern gemischt?</a></li>
<li><a href="/q/13">Polyacryl wird häufig als Ersatz für welche Naturfaser verwendet?</a></li>
<li><a href="/q/14">Welcher Nachhaltigkeitsaspekt wird bei Kleidungsstücken aus Polyacryl häufig kritisch diskutiert?</a></li>
<li><a href="/q/15">Aus welchem Rohstoff wird Polyacryl hergestellt?</a></li>
<li><a href="/q/16">Warum muss ein Pullover aus Polyacryl häufig öfter gewaschen werden als ein Wollpullover?</a></li>
<li><a href="/q/17">Welche Naturfaser wird durch Viskose häufig ersetzt oder ergänzt?</a></li>
<li><a href="/q/18">Warum ist Viskose nicht automatisch so nachhaltig, wie ihr natürlicher Ursprung vermuten lässt?</a></li>
<li><a href="/q/19">Welche Aussage über Viskose ist richtig?</a></li>
<li><a href="/q/20">Warum wird Viskose als halbsynthetische Faser bezeichnet?</a></li>
<li><a href="/q/21">Was ist alles Teil der Lieferkette eines T-Shirts?</a></li>
<li><a href="/q/22">Wozu sind Lieferanten verpflichtet?</a></li>
<li><a href="/q/23">Warum ist Transparenz in der textilen Lieferkette so schwierig?</a></li>
<li><a href="/q/24">Wie viele Unternehmen sind typerschweise an der Produktion eines T-Shirts beteiligt?</a></li>
  <?php
  echo '</ul>';

  echo '</main>';
}
/* ========================================================================= */
/* SHOW SOLO QUESTION
============================================================================ */
function soloQuestion(int $qid): void {

  global $db;

  $nid = $qid; // THIS IS NO NODE -> USE QUESTION ID
  $JourneyHash = setJourney(0,0); // THIS IS JOURNEY IS S0L0 (N0 ROUTE)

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
      $data = loadQuestion($db, $qid);
  $factsheet = $data['factsheet']['factsheet'];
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
<body class="journey questions<?php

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
                 echo '<a class="button ' . $buttonclass
                                          . '" href="/another/question"'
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
function showScoreboard(int $nid): void {

    global $routeUrl;
    global $JourneyHash;

$names = [ // TMP
    'Liam', 'Noah', 'Owen', 'Evan', 'Luke',
    'Milo', 'Theo', 'Jack', 'Finn', 'Levi',
    'Adam', 'Alex', 'Eric', 'Ryan', 'Zach',
    'Cody', 'Drew', 'Cole', 'Nate', 'Kyle',
    'Maya', 'Luna', 'Emma', 'Ella', 'Nora',
    'Lily', 'Lucy', 'Zoe',  'Ruby', 'Iris',
    'Rose', 'Sara', 'Anna', 'Mia',  'Ayla',
    'Lena', 'Kira', 'Jade', 'Hope', 'Cleo'
];

    // CLOSE THE OUTER HEAD AND OPEN THE OUTER BODY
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
    echo '<table class="ranking">' . "\n";
    echo '<thead>';
    echo '<tr class="header">';
    echo '<td class="title" colspan="3">Scoreboard</td>';
    echo '<td class="score time"><img src="/assets/svg/icon_time-uibase.svg"></td>';
    echo '<td class="score hits"><img src="/assets/svg/icon_hits-uibase.svg"></td>';
    echo '</tr>' . "\n";
    echo '</thead>';
    echo '<tbody>';
    for ($step = 1; $step <= 40; $step++) {

       $name = $names[array_rand($names)];
       echo '<tr';
       if ( $step == 20 ) {
         echo ' class="you" id="score" ';
         $name = 'Du';
       }
       echo '>';
       echo '<td class="n">' . str_pad($step,2,'0',STR_PAD_LEFT) . '</td>';
       echo '<td class="avatar"><img src="/assets/svg/stoffie_happy_01.svg"></td>';
       echo '<td class="name">' . $name . '</td>';
       echo '<td class="score time">' . random_int(10, 200) . '&nbsp;s</td>';
       echo '<td class="score hits">' . random_int(10, 80) . '&nbsp;%</td>';
       echo '</tr>' . "\n";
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
