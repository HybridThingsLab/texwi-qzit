<?php

  $rid = (int)($_GET['rid'] ?? 0);

/* ========================================================================= */
/* POST DATA
============================================================================ */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* ADD NODE
    ------------------------------------------------------------------- */
    if ($_POST['action'] === 'add_node') {

       [$type, $qid] = explode(':', $_POST['node']);    
       $qid = (int)$qid;

       // DETERMINE NEXT POSITION
       $query = $db->prepare("
           SELECT COALESCE(MAX(position), 0) + 1
           FROM nodes_route
           WHERE routeID = ?
       ");
       $query->execute([$rid]);
       $nextPosition = $query->fetchColumn();

       // INSERT NODE
       $insert = $db->prepare("
           INSERT INTO nodes_route
               (routeID, isType, isID, position)
           VALUES
               (?, ?, ?, ?)
       ");
       $insert->execute([
           $rid,
           $type,
           $qid,
           $nextPosition
       ]);
       header("Location: cms.php?rid=".$rid);
       exit;
    }
}

/* ========================================================================= */
/* GET ALL QUESTIONS
============================================================================ */
$queryQuestions = $db->prepare("
    SELECT QID, question
    FROM questions
");
$queryQuestions->execute();
$allQuestions = $queryQuestions->fetchAll(PDO::FETCH_ASSOC);
/* ========================================================================= */

?>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/assets/css/cms.css" />
</head>
<body class="cms routes">


<form method="post">
<select name="node">
<option value="">-- Node hinzufügen --</option>
    <optgroup label="Fragen">
        <?php foreach ($allQuestions as $question): ?>
            <option value="question:<?= (int)$question['QID'] ?>">
                <?= htmlspecialchars($question['question']) ?>
            </option>
        <?php endforeach; ?>
    </optgroup>
    <optgroup label="Factsheets">
        <option value="factsheet:1">Factsheet #1</option>
        <option value="factsheet:2">Factsheet #2</option>
    </optgroup>
</select>
    <button type="submit" name="action" value="add_node">
        Add
    </button>
</form>

</body>
</html>
