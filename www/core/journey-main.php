<?php

require __DIR__ . '/journey-utils.php';
require __DIR__ . '/journey-nodes.php';
require __DIR__ . '/journey-specials.php';
require __DIR__ . '/stat-utils.php';

/* STORE (SESSION) PARAMETERS AND CLEAN URL
---------------------------------------------------------------------------- */
cleanTrackingUrl();

/* BOTCHECK/BLOCK
---------------------------------------------------------------------------- */
botBlock();

/* SET DEFAULTS/FALLBACKS
---------------------------------------------------------------------------- */
$shareCode = ''; $routeUrl = ''; $nodeUrl = '';

/* CHECK/SET NODE (NUMBER)
---------------------------------------------------------------------------- */
if (!isset($_GET['node'])) { // IF NOT PROVIDED
  $nid = 0; // SET TO ZERO
} elseif (is_numeric($_GET['node'])) { // IF NUMERIC
  $nid = (int)(max($_GET['node'] - 1,0)); // TRANSFORM COUNT
} else { // FALLBACK
  $nid = -1; // DE-VALIDATE
}
/* CHECK/SET NODE FOR SOLO QUESTION
---------------------------------------------------------------------------- */
if (isset($_GET['qid']) &&
    filter_var($_GET['qid'], FILTER_VALIDATE_INT) !== false &&
    isset($_GET['special']) && $_GET['special'] === 'question') {
  $nid = $_GET['qid']; // NID = QUID
  $shareCode = '';

  if (isset($_GET['wrong'])) {
    $routeUrl = $siteUrl . "/a";
  } else {
    $routeUrl = $siteUrl . "/q";
  }
  $nodeUrl =  $routeUrl . '/' . (int)($nid);
}
/* CHECK/SET ROUTING
---------------------------------------------------------------------------- */
if (isset($_GET['route'])) {
  $shareCode = htmlspecialchars($_GET['route']);
  $routeUrl = $siteUrl . "/" . $shareCode;
  $nodeUrl =  $routeUrl . '/' . (int)($nid + 1);
}
/* CHECK/SET VIEW
---------------------------------------------------------------------------- */
if (isset($_GET['view'])) { $view = $_GET['view']; } else { $view = ''; }

/* ========================================================================= */
/* GET DATA
============================================================================ */
/* GET ALL ROUTES
---------------------------------------------------------------------------- */
$query = $db->query("
    SELECT
        r.shareCode,
        r.RID,
        r.routeName,
        COUNT(n.NID) AS nodeCount
    FROM routes r
    LEFT JOIN nodes_route n
        ON n.routeID = r.RID
    GROUP BY r.RID
    ORDER BY r.routeName
");
$routes = $query->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

if (!isset($routes[$shareCode]) &&
    !isset($_GET['special'])) {
  //echo "NO SUCH ROUTE";
  renderLanding($shareCode);
  exit;
}
if ( $shareCode != '' ) {
  $rid = $routes[$shareCode]["RID"];
  $routeName = $routes[$shareCode]["routeName"];
} else {
  $rid = null;
}

/* SET JOURNEY HASH BASED ON ROUTE ID
---------------------------------------------------------------------------- */
if ( $rid != '' ) {
  $JourneyHash = setJourney($rid);
} /* else {
  $JourneyHash = setJourney(-1,0); // NO ROUTE
} */

/* LOAD EXISTING NODES
---------------------------------------------------------------------------- */
$query = $db->prepare("
    SELECT
        nr.*,
        q.question
    FROM nodes_route nr
    LEFT JOIN questions q
        ON nr.isType='question'
       AND nr.isID=q.QID
    WHERE nr.routeID=?
    ORDER BY nr.position
");
$query->execute([$rid]);
$route = $query->fetchAll(PDO::FETCH_ASSOC);

/* ========================================================================= */
/* POST DATA
============================================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nickName = $_POST['NickName'] ?? '';
    $pinCode  = $_POST['PinCode'] ?? '';
    $action   = $_POST['action'] ?? '';

    /*
    -------------------------------------------------------------------- */
    if ( $action == 'setnick' ||
         $action == 'keepon' ) {

        if ($pinCode === '') {
            echo 'Please enter your PIN.';
            exit;
        }
        // AUTHENTICATE VIA PIN
        if (!loginWithPin($pinCode)) {
            echo 'Invalid PIN.';
            exit;
        }
        // CHANGE NICKNAME
        if ($action === 'setnick') {
            if ($nickName === '') {
                echo 'Please enter a nickname.';
                exit;
            }
            if (!setNickName($nickName)) {
                echo 'Could not change nickname.';
                exit;
            }
        }
      // CONTINUE TO DASHBOARD
      header('Location: /pin');
      exit;
    }

    /* HANDLE RESPONSES
    ==================================================================== */
    $isAjax = str_contains(
        $_SERVER['HTTP_ACCEPT'] ?? '',
        'application/json'
    );

    $nid = (int)$nid;
    $qid = filter_input(INPUT_POST, 'qid', FILTER_VALIDATE_INT);
    $aid = filter_input(INPUT_POST, 'answer', FILTER_VALIDATE_INT);
    $timebonus = filter_input(INPUT_POST, 'timebonus', FILTER_VALIDATE_INT);
    if ($timebonus === false || $timebonus === null) {
        $timebonus = 0;
    }

    /* HANDLE BOTCHECK
    -------------------------------------------------------------------- */
    if ($qid === 0 && $aid === -1) {
      $_SESSION['botcheckdone'] = true;
      $requestUrl = $_SERVER['REQUEST_URI'] ?? '';
      $nodeUrl = $siteUrl . $requestUrl;
      header("Location: " . $nodeUrl);
      exit;
    }
    if ($qid === 0 && $aid === -2) {
      $_SESSION['botcheckdone'] = true;
      $requestUrl = $_SERVER['REQUEST_URI'] ?? '';
      $nodeUrl = $siteUrl . $requestUrl;
      $_SESSION['botcheckcount'] = ($_SESSION['botcheckcount'] ?? 0) + 1;
      header("Location: " . $nodeUrl);
      exit;
    }

    /* INVALID ANSWER
    -------------------------------------------------------------------- */
    if (!$qid || !$aid) {
        http_response_code(400);

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error' => 'Invalid answer.'
            ]);
            exit;
        }
        exit('Invalid answer.');
    }

    /* STORE ANSWER
    -------------------------------------------------------------------- */
    storeAnswer($nid, $qid, $aid, $timebonus);
    $debugResponse = getStoredResponse($JourneyHash, $nid);

    // AJAX ENHANCED REQUEST
    if ($isAjax) {

        $answers = loadQuestion($qid);

        $options = [];
        $correct = false;
        foreach ($answers['answers'] as $answer) {
            $isCorrect = (int)$answer['fitness'] >= 100;
            $options[(int)$answer['AID']] = $isCorrect;
            if ((int)$answer['AID'] === $aid) {
                $correct = $isCorrect;
            }
        }
        $factsheet = $answers['factsheet'] ?? null;
        $hasFactsheet = is_array($factsheet)
                      && !empty(trim((string)($factsheet['factsheet'] ?? '')));

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => true,
            'answer' => $aid,
            'correct' => $correct,
            'options' => $options,
            'factsheet' => $hasFactsheet,
            'factsheetUrl' => $routeUrl . '/' . ($nid + 1) . '/info',
            'nextUrl' => $routeUrl . '/' . ($nid + 2),
            'debugResponse' => $debugResponse
        ]);

        exit;
    }

    header("Location: " . $nodeUrl . "/#check");
    exit;
}

/* ========================================================================= */
/* HANDLE SPECIALS (1)
============================================================================ */
/* BACK TO START
---------------------------------------------------------------------------- */
if ($view === 'again') {
    // RESET ONGOING (~START NEW) JOURNEY
    unset($_SESSION['journeys'][$rid]);
    $_SESSION[$JourneyHash] = []; // CLEAR JOURNEY
    header("Location: " . $routeUrl );
    exit;
}
/* RANDOM QUIZ
---------------------------------------------------------------------------- */
else if (isset($_GET['special']) && $_GET['special'] === 'random-route') {

    $randomR = array_rand($routes);
    $randomRID = $routes[$randomR]['RID'];
    $randomShareCode = $randomR;
    $randomRouteUrl = $siteUrl . "/" . $randomShareCode;

    // IS THERE A ACTIVE JOURNEY
    $JourneyHash = $_SESSION['journeys'][$randomRID]['JourneyHash'] ?? null;
    if ($JourneyHash !== null) {
      $_SESSION[$JourneyHash] = []; // CLEAR JOURNEY
    }

    header("Location: " . $randomRouteUrl, true, 302);
    exit;
}
/* RANDOM QUESTION
---------------------------------------------------------------------------- */
else if (isset($_GET['special']) && $_GET['special'] === 'random-question') {

    $JourneyHash = setJourney(-1,0); // THIS JOURNEY IS S0L0 (N0 ROUTE)
    $_SESSION[$JourneyHash] = []; // CLEAR STORED ANSWERS

    $randomQID = getSoloQuestion();
    $randomQuestionUrl = $siteUrl . "/q/" . $randomQID;
    header("Location: " . $randomQuestionUrl, true, 302);
    exit;
}
/* FIX WRONG ANSWER
---------------------------------------------------------------------------- */
else if (isset($_GET['special']) && $_GET['special'] === 'wrong-answer') {

    $JourneyHash = setJourney(-1,0); // THIS JOURNEY IS S0L0 (N0 ROUTE)
    $_SESSION[$JourneyHash] = []; // CLEAR STORED ANSWERS

    $randomQID = getWrongAnswer();
    if ($randomQID == 0) {
      header("Location: /show/dashboard");
      exit;
    }
    $randomQuestionUrl = $siteUrl . "/a/" . $randomQID;
    header("Location: " . $randomQuestionUrl );
}
/* ========================================================================= */

?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>document.documentElement.classList.add('js');</script>
    <link rel="stylesheet" href="/assets/css/base.css" />
<?php
/* ========================================================================= */
/* HANDLE SPECIALS (2)
============================================================================ */
/* LIST ALL ROUTES
---------------------------------------------------------------------------- */
if (isset($_GET['special']) && $_GET['special'] === 'all-routes') {
    echo '</head>' . "\n";
    echo '<body>';
    echo '<h1>LIST ALL ROUTES</h1>';
}
/* SHOW DASHBOARD
..-------------------------------------------------------------------------- */
else if (isset($_GET['special']) && $_GET['special'] === 'dashboard') {
  showDashboard();
}
/* SHOW PINBOARD (SET PIN/NICKNAME)
..-------------------------------------------------------------------------- */
else if (isset($_GET['special']) && $_GET['special'] === 'pinboard') {
  showPinboard();
}
/* SHOW SOLO QUESTION
..-------------------------------------------------------------------------- */
else if (isset($_GET['qid']) &&
         filter_var($_GET['qid'], FILTER_VALIDATE_INT) !== false &&
         isset($_GET['special']) && $_GET['special'] === 'question') {

    $referrer = $_SERVER['HTTP_REFERER'] ?? '';
    $referrerPath = rtrim(parse_url($referrer, PHP_URL_PATH) ?? '', '/');
    $currentPath = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '', '/');
    if ($referrerPath !== $currentPath) {
       $JourneyHash = setJourney(-1,0); // THIS JOURNEY IS S0L0 (N0 ROUTE)
       $_SESSION[$JourneyHash] = []; // CLEAR STORED ANSWERS
    }

    $qid = (int) $_GET['qid'];

    if (isset($_GET['wrong'])) {
     soloQuestion($qid, 'wrong');
    } else {
     soloQuestion($qid);
    }
}
else if (isset($_GET['page']) &&
         isset($_GET['special']) && $_GET['special'] === 'page') {

    echo '</head>' . "\n";
    echo '<body class="page">' . "\n";
    $page = preg_replace('/[^A-Za-z0-9-]/', '', $_GET['page'] ?? '');
    showPage($page);
}
/* ========================================================================= */
/*  DEFAULT: RENDER NODE
============================================================================ */
else {

  renderNode($route, $nid);
}
?>
<?php include __DIR__ . '/journey-footer.php'; ?>
<script src="/assets/js/targetblank.js"></script>
</body>
</html>
