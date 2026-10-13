<?php

if (session_status() === PHP_SESSION_NONE) { session_start(); }

/* ========================================================================= */
/* CONNECT TO DATABASE
============================================================================ */
require __DIR__ . '/core/db.php';
/* ========================================================================= */
/* INCLUDE STATISTIC UTILITIES
============================================================================ */
require __DIR__ . '/core/stat-utils.php';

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

    echo '<table border="1">' . "\n";
    echo '<thead>';
    echo '<tr>';
    echo '<th>User</th>';
    echo '<th>Created At</th>';
    echo '<th>Landing Page</th>';
    echo '<th>Refererrer</th>';
    echo '<th>URL Parameters</th>';
    echo '</tr>';
    echo '</thead>' . "\n";
    echo '<tbody>'  . "\n";
    foreach ($users as $user) {

       $uHash = $user['UserHash'];

       if ( !empty(journeysPerUser($uHash)) ||
            !empty(responsesForSoloQuestions($uHash)) ) {

         $createdAt = date('Y-m-d H:i:s',strtotime($user['CreatedAt']));
         echo '<tr>';
         echo '<td>'
                     . '<a href="/stats/u/'
                     . $uHash
                     . '">'
                     . $uHash
                     . '</a>' .
              '</td>';
         echo '<td>' . $createdAt           . '</td>';
         echo '<td>' . $user['LandingPage'] . '</td>';
         echo '<td>' . $user['Referrer']    . '</td>';
         echo '<td>';
         $utmParams = json_decode($user['UTMParams'], true);
         if (is_array($utmParams)) {
             echo '<ul>';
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
    echo '<h1>PRINT A LIST OF JOURNEYS PER USER HASH</h1>';
    $journeys = journeysPerUser($uHash);
    echo '<ul>';
    foreach ($journeys as $journey) {
       echo '<li>';
       echo '<span>JourneyHash: '
                   . '<a href="/stats/j/'
                   . $journey['JourneyHash']
                   . '">'
                   . $journey['JourneyHash']
                   . '</a>' .
            '</span> | ';
       echo '<span>RouteID: '  . $journey['RouteID'] . '</span> | ';
       echo '<span>Referrer: ' . $journey['Referrer'] . '</span>';
       echo '</li>';
    }
    echo '</ul>';

    if (!empty(responsesForSoloQuestions($uHash))) {
      echo '<ul>';
      echo '<li><a href="/stats/u/' . $uHash . '/solo">solo questions</a></li>';
      echo '</ul>';
    }
}

/* PRINT A LIST OF RESPONSES PER JOURNEY
---------------------------------------------------------------------------- */
if (isset($_GET['jhash']) &&
    preg_match('/^[a-f0-9]{32}$/i',$_GET['jhash']) ) {

    $jHash = $_GET['jhash'];
    echo '<h1>PRINT A LIST OF RESPONSES PER JOURNEY</h1>';
    $responses = responsesPerJourney($jHash);
    echo '<ul>';
    foreach ($responses as $response) {
       echo '<li>';
       echo '<span>RID: ' . $response['RID'] . '</span> | ';
       echo '<span>fitness: ' . $response['fitness'] . '</span> | ';
       echo '<span>StartTime: ' . $response['StartTime'] . '</span> | ';
       echo '<span>responseTime: ' . $response['responseTime'] . '</span>';
       echo '</li>';
    }
    echo '</ul>';
}

/* PRINT A LIST OF RESPONSES FOR SOLO QUESTIONS
---------------------------------------------------------------------------- */
if (isset($_GET['uhash']) &&
    preg_match('/^[a-f0-9]{32}$/i',$_GET['uhash']) &&
    isset($_GET['solo'])) {

    $uHash = $_GET['uhash'];
    echo '<h1>PRINT A LIST OF RESPONSES FOR SOLO QUESTIONS</h1>';
    $responses = responsesForSoloQuestions($uHash);
    echo '<ul>';
    foreach ($responses as $response) {
       echo '<li>';
       echo '<span>RID: ' . $response['RID'] . '</span> | ';
       echo '<span>fitness: ' . $response['fitness'] . '</span> | ';
       echo '<span>StartTime: ' . $response['StartTime'] . '</span> | ';
       echo '<span>responseTime: ' . $response['responseTime'] . '</span>';
       echo '</li>';
    }
    echo '</ul>';
}

/* ------------------------------------------------------------------------- */
/* ========================================================================= */
/* HTML HEAD
============================================================================ */
?>

</body>
</html>
