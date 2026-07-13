<?php

  $journey = 'tmpquiz'; // TBD. PER USER/ETCPP+

$shareCode = htmlspecialchars($_GET['route']);
 $routeUrl = "https://texquizit.h-t-t-p.de/" . $shareCode;

// CHECK/SET NODE (NUMBER)
if (!isset($_GET['node'])) {
   $nid = 0;
} elseif (is_numeric($_GET['node'])) {
   $nid = (int)($_GET['node'] - 1 );
} else {
   $nid = -1;
}

$nodeUrl =  $routeUrl . '/' . (int)($nid + 1);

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

/* ========================================================================= */
/* POST DATA
============================================================================ */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nid = (int)$nid;
    $qid = (int)$_POST['qid'];
    $aid = (int)$_POST['answer'];

    $_SESSION['journey']['nodes'][$nid]['questions'][$qid] = [
        'answer' => $aid
    ];
    header("Location: " . $nodeUrl);
    exit;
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

<?php require __DIR__ . '/journey-nodes.php';

 renderNode($db, $route, $nid);

?>

<br><br><br><br>
<?php var_dump($_SESSION['journey']); ?>

</body>
</html>
