<?php

if (session_status() === PHP_SESSION_NONE) { session_start(); }

/* ========================================================================= */
/* LOAD CONFIG
============================================================================ */
require_once __DIR__ . '/../inc/config.php';

/* ========================================================================= */
/* CONNECT TO DATABASE
============================================================================ */
require __DIR__ . '/core/db.php';

/* ========================================================================= */
/* INCLUDE STATISTIC UTILITIES
============================================================================ */
require __DIR__ . '/core/stat-utils.php';

/* CHECK AUTHENTICATION
---------------------------------------------------------------------------- */
require __DIR__ . '/core/auth.php';


/* PRINT A LIST OF ALL USERS (ONLY IF WE HAVE DATA)
---------------------------------------------------------------------------- */
if (($_SERVER['REQUEST_METHOD'] === 'POST') && isset($_GET['special'])) {

    $journeys = json_decode($_POST['journeys'] ?? '[]', true);
    if (!is_array($journeys)) {
        exit('Invalid journey selection.');
    }
    // ONLY ACCEPT STRING JOURNEY HASHES
    $journeys = array_filter($journeys, 'is_string');
    exportJourneysCSV($journeys);
    exit;
}

/* ========================================================================= */
/* HTML HEAD
============================================================================ */
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/base.css" />
    <link rel="stylesheet" href="/assets/css/stats.css" />
</head>
<body>
<?php
/* ========================================================================= */
/* DECIDE + DO WHAT TO DO
============================================================================ */

/* PRINT A LIST OF ALL USERS (ONLY IF WE HAVE DATA)
---------------------------------------------------------------------------- */
if (isset($_GET['users'])) {

    echo '<h1>PRINT A LIST OF ALL USERS</h1>';
    $users = listAllUsers();

    echo '<table id="table2sort">' . "\n";
    echo '<thead>';
    echo '<tr>';
    echo '<th onclick="sortTable(0)" class="sort">User ↕</th>';
    echo '<th onclick="sortTable(1)" class="sort">Date ↕</th>';
    echo '<th>Time</th>';
    echo '<th onclick="sortTable(3)" class="sort">Landing Page ↕</th>';
    echo '<th onclick="sortTable(4)" class="sort">Referrer ↕</th>';
    echo '<th onclick="sortTable(5)" class="sort">URL Parameters ↕</th>';
    echo '</tr>';
    echo '</thead>' . "\n";
    echo '<tbody>'  . "\n";
    foreach ($users as $user) {

       $uHash = $user['UserHash'];

       if ( !empty(journeysPerUser($uHash)) ||
            !empty(responsesForSoloQuestions($uHash)) ) {

         $createdAt = date('Y-m-d H:i:s',strtotime($user['CreatedAt']));
         $createdAtDate = date('Y-m-d',strtotime($user['CreatedAt']));
         $createdAtTime = date('H:i:s',strtotime($user['CreatedAt']));
         echo '<tr id="' . $uHash . '">';
         echo '<td class="limit">'
                     . '<a href="/stats/u/'
                     . $uHash
                     . '">'
                     . $uHash
                     . '</a>' .
              '</td>';
         echo '<td>' . $createdAtDate       . '</td>';
         echo '<td>' . $createdAtTime       . '</td>';
         echo '<td title="' . $user['LandingPage'] . '"';
         echo ' class="limit">' . $user['LandingPage'] . '</td>';
         echo '<td title="' . $user['Referrer'] . '"';
         echo ' class="limit">' . $user['Referrer']    . '</td>';
         echo '<td>';
         $utmParams = json_decode($user['UTMParams'], true);
         if (is_array($utmParams)) {
             echo '<ul class="limit">';
             foreach ($utmParams as $key => $value) {
                echo '<li>';
                echo htmlspecialchars($key);
                echo ': ';
                echo htmlspecialchars($value);
                echo '</li>';
             }
             echo '</ul>';
         }
         echo '</td>';
         echo '</tr>' . "\n";
       }
    }
    echo '</tbody>' , "\n";
    echo '</table>';
}

/* PRINT A LIST OF ALL JOURNEYS
---------------------------------------------------------------------------- */
if (isset($_GET['journeys'])) {

    echo '<h1>PRINT A LIST OF ALL JOURNEYS</h1>';

    echo '<button type="button" id="exportCSV">
           Ausgewählte journeys als CSV exportieren
          </button>';

    $journeys = listJourneys();
    echo '<table id="table2sort">' . "\n";
    echo '<thead>';
    echo '<tr>';
    echo '<th><input type="checkbox" id="selectAll"></th>';
    echo '<th onclick="sortTable(1)" class="sort">Journey ↕</th>';
    echo '<th onclick="sortTable(2)" class="sort">Route Name ↕</th>';
    echo '<th onclick="sortTable(3)" class="sort">User ↕</th>';
    echo '<th onclick="sortTable(4)" class="sort">Date ↕</th>';
    echo '<th>Time</th>';
    echo '<th onclick="sortTable(6)" class="sort">Duration ↕</th>';
    echo '<th onclick="sortTable(7)" class="sort">Landing Page User ↕</th>';
    echo '<th onclick="sortTable(8)" class="sort">Referrer ↕</th>';
    echo '<th onclick="sortTable(9)" class="sort">URL Parameters ↕</th>';
    echo '</tr>';
    echo '</thead>' . "\n";
    echo '<tbody>'  . "\n";
    foreach ($journeys as $journey) {

       $uHash = $journey['UserHash'];
       $jHash = $journey['JourneyHash'];

       if ( !empty(journeysPerUser($uHash)) ||
            !empty(responsesForSoloQuestions($uHash)) ) {

         $createdAt = date('Y-m-d H:i:s',strtotime($journey['StartTime']));
         $createdAtDate = date('Y-m-d',strtotime($journey['StartTime']));
         $createdAtTime = date('H:i:s',strtotime($journey['StartTime']));

         $start = strtotime($journey['StartTime']);
         $end = strtotime($journey['EndTime']);
         if ($start != null && $end != null) {
           $seconds = $end - $start;
           $duration = $seconds >= 3600
                     ? '> 1h'
                     : sprintf('%02d:%02d', floor($seconds / 60), $seconds % 60);
         } else {
           $duration = '-';
         }

         echo '<tr id="' . $jHash . '">';
         echo '<td>';
         echo '<input type="checkbox" class="journeyCheckbox" value="'
             . htmlspecialchars($jHash, ENT_QUOTES, 'UTF-8')
             . '">';
         echo '</td>';
         echo '<td class="limit jhash" '
                     . 'title="' . $jHash . '"'
                     . '>'
                     . '<a href="/stats/j/'
                     . $jHash
                     . '">'
                     . $jHash
                     . '</a>' .
              '</td>';
         echo '<td class="limit" ';
         echo 'title="' . $journey['RouteName'] . '"';
         echo '>' . $journey['RouteName'] . '</td>';
         echo '<td class="limit">'
                     . '<a href="/stats/u/'
                     . $uHash
                     . '">'
                     . $uHash
                     . '</a>' .
              '</td>';
         echo '<td>' . $createdAtDate . '</td>';
         echo '<td>' . $createdAtTime . '</td>';
         echo '<td>' . $duration . '</td>';
         echo '<td title="' . $journey['LandingPage'] . '"';
         echo ' class="limit">' . $journey['LandingPage']    . '</td>';
         echo '<td title="' . $journey['Referrer'] . '"';
         echo ' class="limit">' . $journey['Referrer']    . '</td>';
         echo '<td>';
         $utmParams = json_decode($journey['UTMParams'], true);
         if (is_array($utmParams)) {
             echo '<ul class="limit">';
             foreach ($utmParams as $key => $value) {
                echo '<li>';
                echo htmlspecialchars($key);
                echo ': ';
                echo htmlspecialchars($value);
                echo '</li>';
             }
             echo '</ul>';
         }
         echo '</td>';
         echo '</tr>' . "\n";
       }
    }
    echo '</tbody>' , "\n";
    echo '</table>';
}

/* PRINT A LIST OF JOURNEYS PER USER HASH
---------------------------------------------------------------------------- */
if (isset($_GET['uhash']) &&
    preg_match('/^[a-f0-9]{32}$/i',$_GET['uhash']) &&
    !isset($_GET['solo'])) {

    $uHash = $_GET['uhash'];
    echo '<h1>PRINT A LIST OF JOURNEYS PER ';
    echo '<a href="/stats/u/all#' . $uHash . '">USER</a>';
    echo '</h1>';
    $journeys = journeysPerUser($uHash);
    echo '<table id="table2sort" class="journeys">' . "\n";
    echo '<thead>';
    echo '<tr>';
    echo '<th>Route</th>';
    echo '<th>Start Time</th>';
    echo '<th>Referrer</th>';
    echo '</tr>';
    echo '</thead>' . "\n";
    echo '<tbody>'  . "\n";
    foreach ($journeys as $journey) {

       $startTime = !empty($journey['StartTime'])
           ? date('Y-m-d H:i:s', strtotime($journey['StartTime']))
           : '';
       echo '<tr>';
       echo '<td>'
                 . '<a href="/stats/j/'
                 . $journey['JourneyHash']
                 . '">'
                 . $journey['routeName']
                 . '</a>' .
            '</td>';
       echo '<td>' . $startTime . '</td>';
       echo '<td>' . $journey['Referrer'] . '</td>';
       echo '</tr>';
    }
    echo '</tbody>' , "\n";
    echo '</table>';


    if (!empty(responsesForSoloQuestions($uHash))) {
      echo '<p><a href="/stats/u/' . $uHash . '/solo">solo questions</a></p>';
    }
}

/* PRINT NODES/ROUTE FOR A JOURNEY AND CHECK RESPONSES
---------------------------------------------------------------------------- */
if (isset($_GET['jhash']) &&
    preg_match('/^[a-f0-9]{32}$/i',$_GET['jhash']) ) {

    $jHash = $_GET['jhash'];
    $responses = responsesPerJourney($jHash);

    if (!empty($responses)) {

       $jRoute = getRoute($responses[0]['RouteID']);
       $responsesByNodeID = array_column($responses, null, 'NodeID');
       $responsesByQuestionID = array_column($responses, null, 'QuestionID');
       $responsesByRID = array_column($responses, null, 'RID');

       $journeyStartTime = !empty($responses[0]['journeyStartTime'])
           ? strtotime($responses[0]['journeyStartTime'])
           : null;
       $journeyEndTime = !empty($responses[0]['journeyEndTime'])
           ? strtotime($responses[0]['journeyEndTime'])
           : null;
       echo '<h1>'
            . htmlspecialchars($responses[0]['routeName'])
            . '</h1>';
       if ($journeyEndTime == null) {
         echo '<p class="journey info"><i>journey</i> nicht abgeschlossen</p>';
       } else {
         $journeyDuration = '-';
         if ($journeyStartTime !== null && $journeyEndTime !== null) {
             $duration = $journeyEndTime - $journeyStartTime;
             $minutes = floor($duration / 60);
             $seconds = $duration % 60;
             $journeyDuration = sprintf('%d Minuten %02d Sekunden', $minutes, $seconds);
         }
         echo '<ul class="journey info">';
         echo '<li>Start: ' . date('Y-m-d H:i:s',$journeyStartTime) . '</li>';
         echo '<li>Ende: ' . date('Y-m-d H:i:s',$journeyEndTime) . '</li>';
         echo '<li>Dauer: ' . $journeyDuration . '</li>';
         echo '</ul>';
       }

       echo '<table class="responses">' . "\n";
       foreach ($jRoute as $node) {

          $NodeID = $node['position'];
          $response = $responsesByNodeID[$NodeID - 1] ?? null;
          $nodeInfo = ""; // RESET

          /* HANDLE NODE MIS-MATCHING
          -------------------------------------------------------- */
          if (!isset($node['isType'],
                     $node['isID'],
                     $response['QuestionID']) ||
              $node['isType'] != 'question' ||
              $node['isID'] != $response['QuestionID']) {

            if ($node['isType'] == 'standalone') {

              echo '<tr class="time between">' .
                   '<td></td><td></td>' .
                   '</tr>' . "\n";
              echo '<tr class="standalone">' .
                   '<td>'
                   . $node['isType'] .
                   ': '
                   . $node['isID'] .
                   '</td>' .
                   '<td></td>' .
                   '</tr>' . "\n";
              echo '<tr class="time between">' .
                   '<td></td><td></td>' .
                   '</tr>' . "\n";
              continue;

            } else if ($node['isType'] == 'question') {

              $QuestionID = $node['isID'];
              if (isset($responsesByQuestionID[$QuestionID])) {
                $response = $responsesByQuestionID[$QuestionID];
                $fitness = ($response['fitness'] == 100) ? 'y' : 'n';
                $nodeInfo = '<tr class="q info ' . $fitness  . '">' .
                            '<td>Frage beantwortet, aber nicht an dieser Position</td>' .
                            '<td></td>' .
                            '</tr>' . "\n";
              } else {
                echo '<tr class="time between">' .
                     '<td></td><td></td>' .
                     '</tr>' . "\n";
                echo '<tr class="q mismatch">' .
                     '<td class="q">'
                     . $node['question'] .
                     '</td>' .
                     '<td>' .
                     'Frage nicht beantwortet' .
                     '</td>' .
                     '</tr>' . "\n";
                continue;
              }
            } else {
              echo '<tr class="mismatch">' .
                   '<td>'
                   . $node['isType'] .
                   ': '
                   . $node['isID'] .
                   '</td>' .
                   '<td></td>' .
                   '</tr>';
              continue;
            }
          } /*
          -------------------------------------------------------- */

          /* SET VALUES
          -------------------------------------------------------- */
          $question = htmlspecialchars($response['question'] ?? '');
          $answer = htmlspecialchars($response['answer'] ?? '');
          $fitness = ($response['fitness'] == 100) ? 'y' : 'n';
          $startTime = DateTimeImmutable::createFromFormat(
              'Y-m-d H:i:s.v',
              $response['StartTime']
          );
          $endTime = DateTimeImmutable::createFromFormat(
              'Y-m-d H:i:s.v',
              $response['EndTime']
          );
          $rtms = (int) round((float) $response['responseTime'] * 1000);
          $responseTime = sprintf(
              '%02d:%02d:%02d.%03d',
              intdiv($rtms, 3600000),
              intdiv($rtms % 3600000, 60000),
              intdiv($rtms % 60000, 1000),
              $rtms % 1000
          );
          $betweenTime = formatMilliseconds($response['timeSincePrevious']);

          $minHeight = 10;
          $maxHeight = 200;
          $maxTime = 20_000; // IN MILLISECONDS
          $rTime = min(max($rtms, 0), $maxTime);
          $ratio = pow($rTime / $maxTime, 0.8);
          $rHeight = $minHeight + $ratio * ($maxHeight - $minHeight);

          /* HANDLE NODE MIS-MATCHING
          -------------------------------------------------------- */
          if ( $betweenTime != null ) {

               $maxHeight = 500;
               $maxTime = 120_000; // IN MILLISECONDS
               $bTime = min(max($response['timeSincePrevious'] ?? 0, 0), $maxTime);
               $ratio = pow($bTime / $maxTime, 0.8);
               $bHeight = $minHeight + $ratio * ($maxHeight - $minHeight);

               echo '<tr class="time between">' .
                    '<td style="height:'
                    . round($bHeight) . 'px;">' .
                    '</td>' .
                    '<td>' .
                    $betweenTime .
                    '</td>' .
                    '</tr>';
          }

          /* INSERT NODE INFO (IF SET)
          -------------------------------------------------------- */
          echo $nodeInfo;

          /* INSERT RESPONSE INFO
          -------------------------------------------------------- */
          echo '<tr class="q ' . $fitness  . '">' .
               '<td class="q">'
               . $question .
               '</td>' .
               '<td class="timestamp">'
               . $startTime->format('H:i:s.v Y-m-d').
               '</td>' .
               '</tr>' . "\n";
          echo '<tr class="time response ' . $fitness  . '">' .
               '<td style="height:'
               . round($rHeight) . 'px;">' .
               '</td>' .
               '<td>' .
               $responseTime .
               '</td>' .
               '</tr>' . "\n";
          echo '<tr class="a ' . $fitness  . '">' .
               '<td class="a">'
               . $answer .
               '</td>' .
               '<td class="timestamp">'
               . $endTime->format('H:i:s.v Y-m-d').
               '</td>' .
               '</tr>' . "\n";

          /* REMOVE RESPONSE FROM COLLECTION IF DISPLAYED
          -------------------------------------------------------- */
          unset($responsesByRID[$response['RID']]);
       }
       echo '</table>' . "\n";
    }

    /* PRINT REMAINING RESPONSES (IF ANY)
    -------------------------------------------------------------------- */
    if (!empty($responsesByRID)) {

      echo '<h1>' .
           'Beantwortete Fragen die inzwischen nicht mehr Teil dieser Route sind' .
           '</h1>' . "\n";
      echo '<table class="responses solo">' . "\n";
      foreach ($responsesByRID as $response) {

         $question = htmlspecialchars($response['question'] ?? '');
         $answer = htmlspecialchars($response['answer'] ?? '');
         $fitness = ($response['fitness'] == 100) ? 'y' : 'n';
         $startTime = DateTimeImmutable::createFromFormat(
             'Y-m-d H:i:s.v',
             $response['StartTime']
         );
         $endTime = DateTimeImmutable::createFromFormat(
             'Y-m-d H:i:s.v',
             $response['EndTime']
         );
         $rtms = (int) round((float) $response['responseTime'] * 1000);
         $responseTime = sprintf(
             '%02d:%02d:%02d.%03d',
             intdiv($rtms, 3600000),
             intdiv($rtms % 3600000, 60000),
             intdiv($rtms % 60000, 1000),
             $rtms % 1000
         );

         echo '<tr class="q ' . $fitness  . '">' .
              '<td class="q">'
              . $question .
              '</td>' .
              '<td class="timestamp">'
              . $startTime->format('H:i:s.v Y-m-d').
              '</td>' .
              '</tr>';
         echo '<tr class="time response ' . $fitness  . '">' .
              '<td style="height:'
              . round($rHeight) . 'px;">' .
              '</td>' .
              '<td>' .
              $responseTime .
              '</td>' .
              '</tr>';
         echo '<tr class="a ' . $fitness  . '">' .
              '<td class="a">'
              . $answer .
              '</td>' .
              '<td class="timestamp">'
              . $endTime->format('H:i:s.v Y-m-d').
              '</td>' .
              '</tr>';
      }
      echo '</table>' . "\n";
    } /*
    -------------------------------------------------------------------- */
}

/* PRINT A LIST OF RESPONSES FOR SOLO QUESTIONS
---------------------------------------------------------------------------- */
if (isset($_GET['uhash']) &&
    preg_match('/^[a-f0-9]{32}$/i',$_GET['uhash']) &&
    isset($_GET['solo'])) {

    $uHash = $_GET['uhash'];
    $responses = responsesForSoloQuestions($uHash);
    if (!empty($responses)) {

       echo '<h1>Antworten auf einzelne Fragen von ';
       echo '<a href="/stats/u/' . $uHash
             . '">Nutzer:in&nbsp;'
             . substr($uHash,0,12)
             .'</a>';
       echo '</h1>';
       echo '<table class="responses solo">' . "\n";
       foreach ($responses as $response) {

          $question = htmlspecialchars($response['question'] ?? '');
          $answer = htmlspecialchars($response['answer'] ?? '');
          $fitness = ($response['fitness'] == 100) ? 'y' : 'n';
          $startTime = DateTimeImmutable::createFromFormat(
              'Y-m-d H:i:s.v',
              $response['StartTime']
          );
          $endTime = DateTimeImmutable::createFromFormat(
              'Y-m-d H:i:s.v',
              $response['EndTime']
          );
          $rtms = (int) round((float) $response['responseTime'] * 1000);
          $responseTime = sprintf(
              '%02d:%02d:%02d.%03d',
              intdiv($rtms, 3600000),
              intdiv($rtms % 3600000, 60000),
              intdiv($rtms % 60000, 1000),
              $rtms % 1000
          );
          $betweenTime = formatMilliseconds($response['timeSincePrevious']);

          $minHeight = 10;
          $maxHeight = 200;
          $maxTime = 20_000; // IN MILLISECONDS
          $rTime = min(max($rtms, 0), $maxTime);
          $ratio = pow($rTime / $maxTime, 0.8);
          $rHeight = $minHeight + $ratio * ($maxHeight - $minHeight);

          if ( $betweenTime != null ) {

               $maxHeight = 500;
               $maxTime = 120_000; // IN MILLISECONDS
               $bTime = min(max($response['timeSincePrevious'] ?? 0, 0), $maxTime);
               $ratio = pow($bTime / $maxTime, 0.8);
               $bHeight = $minHeight + $ratio * ($maxHeight - $minHeight);

               echo '<tr class="time between">' .
                    '<td style="height:'
                    . round($bHeight) . 'px;">' .
                    '</td>' .
                    '<td>' .
                    $betweenTime .
                    '</td>' .
                    '</tr>';
          }

          echo '<tr class="q ' . $fitness  . '">' .
               '<td class="q">'
               . $question .
               '</td>' .
               '<td class="timestamp">'
               . $startTime->format('H:i:s.v Y-m-d').
               '</td>' .
               '</tr>';
          echo '<tr class="time response ' . $fitness  . '">' .
               '<td style="height:'
               . round($rHeight) . 'px;">' .
               '</td>' .
               '<td>' .
               $responseTime .
               '</td>' .
               '</tr>';
          echo '<tr class="a ' . $fitness  . '">' .
               '<td class="a">'
               . $answer .
               '</td>' .
               '<td class="timestamp">'
               . $endTime->format('H:i:s.v Y-m-d').
               '</td>' .
               '</tr>';
       }
       echo '</table>' . "\n";
    }
}

/* ------------------------------------------------------------------------- */
/* ========================================================================= */
/* HTML HEAD
============================================================================ */
?>

<script>
function sortTable(col) {
  const table = document.getElementById("table2sort");
  const tbody = table.tBodies[0];
  const rows = [...tbody.rows];
  const ascending = table.dataset.col != col ||
                    table.dataset.order != "asc";
  rows.sort((a, b) => {
    const x = a.cells[col].textContent.trim();
    const y = b.cells[col].textContent.trim();
    const primary = !isNaN(x) && !isNaN(y)
      ? Number(x) - Number(y)
      : x.localeCompare(y);
    if (primary !== 0) {
      return primary * (ascending ? 1 : -1);
    }
    const dateCompare = a.cells[1].textContent.trim()
      .localeCompare(b.cells[1].textContent.trim());
    if (dateCompare !== 1) return dateCompare;
    return a.cells[2].textContent.trim()
      .localeCompare(b.cells[2].textContent.trim());
  });
  rows.forEach(row => tbody.appendChild(row));
  table.dataset.col = col;
  table.dataset.order = ascending ? "asc" : "desc";
  table.querySelectorAll("th").forEach((th, i) => {
    th.classList.toggle("sorted", i === col);
  });
  if (col == 0 ) {
    table.querySelectorAll("tbody tr").forEach(row => {
      row.classList.remove("group", "group-first");
    });
  } else {
    groupRows(table, col);
  }
  if (location.hash) {
    document.getElementById(decodeURIComponent(location.hash.slice(1)))
      ?.scrollIntoView({
        behavior: "instant",
        block: "start"
      });
  }
}

function groupRows(table, col) {
  let previous;
  let alternate = false;

  [...table.tBodies[0].rows].forEach((row, i) => {
    const value = row.cells[col].textContent.trim();
    const isGroupStart = i === 0 || value !== previous;

    if (isGroupStart) {
      alternate = !alternate;
    }
    row.classList.toggle("group", alternate);
    row.classList.toggle("group-first", isGroupStart);

    previous = value;
  });
}
</script>
<script>
// SELECT/DESELECT ALL JOURNEYS
document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('.journeyCheckbox').forEach(function(checkbox) {
        checkbox.checked = this.checked;
    }, this);
});
// EXPORT SELECTED JOURNEYS
document.getElementById('exportCSV').addEventListener('click', function() {
    const selected = [];
    document.querySelectorAll('.journeyCheckbox:checked').forEach(function(checkbox) {
        selected.push(checkbox.value);
    });
    if (selected.length === 0) {
        alert('Please select at least one journey.');
        return;
    }
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '/export/csv';
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'journeys';
    input.value = JSON.stringify(selected);
    form.appendChild(input);
    document.body.appendChild(form);
    form.submit();
    form.remove();
});
</script>

</body>
</html>
