<?php

/* ========================================================================= */
/* GET FACTSHEETS
============================================================================ */
$queryAllFactsheets = $db->prepare("
    SELECT f.FID, f.factsheet
    FROM factsheets f
    WHERE f.FID NOT IN (
        SELECT factsheetID
        FROM question_factsheet
        WHERE questionID = ?
    )
    ORDER BY f.FID
");
$queryAllFactsheets->execute([$qid]);
$allFactsheets = $queryAllFactsheets->fetchAll();

/* ========================================================================= */
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/assets/css/cms.css" />
<script>document.documentElement.classList.add('js');</script>
<title>Glossar Check</title>
</head>
<body class="cms glossar">
<ul>
<?php
$links = [];

foreach ($allFactsheets as $f):
    $dom = new DOMDocument();

    libxml_use_internal_errors(true);
    $dom->loadHTML(
        '<?xml encoding="UTF-8">' . $f['factsheet'],
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();

    foreach ($dom->getElementsByTagName('a') as $link):
        $href = trim($link->getAttribute('href'));

        if (!$href) {
            continue;
        }

        // REMOVE /-/ FROM THE BEGINNING
        $href = preg_replace('#^/-/#', '', $href);

        // One entry per href
        $links[$href] = $href;
    endforeach;
endforeach;

// SORT ALPHABETICALLY
natcasesort($links);

foreach ($links as $href):
?>
    <li>
        <a href="/-/<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>
        </a>
    </li>
<?php endforeach; ?>
</ul>
<?php include __DIR__ . '/cms-footer.php'; ?>
</body>
</html>
