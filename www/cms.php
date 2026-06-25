<?php

/* ----------------------------------------------------------------------- - */
/* CONNECT TO DATABASE
---------------------------------------------------------------------------- */
require __DIR__ . '/../inc/database.php';

try {

    $dbconnection = "mysql:host=$dbhost;
                           port=$dbport;
                           dbname=$dbname;
                           charset=utf8mb4";
    $db = new PDO( $dbconnection,$dbuser,$dbpass,
                   [ PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, ]
                 );

} catch (PDOException $e) {

    die("Database connection failed: " . $e->getMessage());

}
/* ------------------------------------------------------------------------- */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/* ----------------------------------------------------------------------- - */
/* WIP: SHOW PAIRINGS
---------------------------------------------------------------------------- */
$qid = (int)($_GET['qid'] ?? 0);

$query = $db->prepare("
    SELECT
        q.QID,
        q.question,
        a.AID,
        a.answer,
        qaf.fitness
    FROM q_a_fit qaf
    JOIN questions q ON q.QID = qaf.questionID
    JOIN answers a ON a.AID = qaf.answerID
    WHERE qaf.questionID = ?
    ORDER BY qaf.fitness DESC
");

$query->execute([$qid]);
$results = $query->fetchAll();

/* ------------------------------------------------------------------------- */
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body>

<?php if (!empty($results)): ?>
    <h1><?= htmlspecialchars($results[0]['question']) ?></h1>
    <ul>
        <?php foreach ($results as $row): ?>
            <li>
                <?= htmlspecialchars($row['answer']) ?>
                (fitness: <?= (int)$row['fitness'] ?>)
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p>No results found.</p>
<?php endif; ?>

</body>
</html>
