<?php

$baseUrl = '/cms.php?qid=';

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
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <ul>
    <?php foreach ($allQuestions as $q): ?>
            <li><a href="<?= $baseUrl . 
                htmlspecialchars($q['QID'])
            ?>"><?= 
                htmlspecialchars($q['question'])
                ?></a></li>
    <?PHP ENDforeach; ?>
    </ul>

<footer></footer>

</body>
</html>
