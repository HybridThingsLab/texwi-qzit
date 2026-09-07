<?php

$baseUrl = '/cms/q/';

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
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/base.css" />
    <link rel="stylesheet" href="/assets/css/cms.css" />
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

<?php include __DIR__ . '/cms-footer.php'; ?>

</body>
</html>
