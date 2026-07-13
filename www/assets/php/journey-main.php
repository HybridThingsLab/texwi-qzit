<?php

$shareCode = htmlspecialchars($_GET['route']);

// CHECK/SET NODE (NUMBER)
if (!isset($_GET['node'])) {
  $nodeNum = 0;
} elseif (is_numeric($_GET['node'])) {
  $nodeNum = (int)($_GET['node'] - 1 );
} else {
    $nodeNum = -1;
}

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

if (!isset($routes[$shareCode])) {
    echo "NO SUCH ROUTE";
    exit;
}
$rid = $routes[$shareCode]["RID"];
$routeName = $routes[$shareCode]["routeName"];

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
$nodeMax = count($route);

if ($nodeNum >= $nodeMax) {
    $nodeNum = -1; // UNVALIDATE $nodeNum
} else {

  $question = $route[$nodeNum]["question"];
       $qid = $route[$nodeNum]["isID"];
      $type = $route[$nodeNum]["isType"];
}

/* ========================================================================= */

?>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $routeName ?></title>
<link rel="stylesheet" href="/assets/css/base.css" />
</head>
<body class="journey main">
<?php if ($nodeNum > -1): ?>
<?php require __DIR__ . '/journey-qaff.php';

 $routeUrl = "https://texquizit.h-t-t-p.de/"
          . $shareCode;

 $data = loadQuestion($db, $qid);

 $question      = $data['question'];
 $answers       = $data['answers'];
 $allAnswers    = $data['allAnswers'];
 $factsheet     = $data['factsheet'];

 echo '<h1>' . $question['question'] . '</h1>' . "\n";

 echo '<ul>' . "\n";
 foreach ($data['answers'] as $answer) {
    echo '<li>';
    echo $answer['answer'];
    echo '</li>' . "\n";
 }
 echo '</ul>' . "\n";

 echo '<br><br><br>';

 $nodeNext = $nodeNum + 2;
 if ($nodeNext <= $nodeMax) {

     echo '<a href="'
        . $routeUrl . '/'
        . $nodeNext . '">'
        . 'Weiter' . '</a>';
 }

?>

<?php else: ?>
 NO NODE. GO TO START.
<?php endif; ?>

</body>
</html>
