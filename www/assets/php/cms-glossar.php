<?php

/* ========================================================================= */
/* YOURLS CONFIG
============================================================================ */
$yourlsBaseUrl  = 'https://textilwissen.h-t-t-p.de';
$yourlsApiUrl   = 'https://textilwissen.h-t-t-p.de/yourls-api.php';
$yourlsKeyFile  = __DIR__ . '/../../../inc/yourls-api-key.php';
if (!is_readable($yourlsKeyFile)) {
    die('YOURLS API key file not found.');
}
$yourlsSignature = require $yourlsKeyFile;
if (!is_string($yourlsSignature) || trim($yourlsSignature) === '') {
    die('YOURLS API key is missing.');
}
$yourlsSignature = trim($yourlsSignature);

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
/* COLLECT LINKS
============================================================================ */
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
        // ONE ENTRY PER REF
        $links[$href] = $href;
    endforeach;
endforeach;
// SORT ALPHABETICALLY
natcasesort($links);

/* ========================================================================= */
/* YOURLS LOOKUP
============================================================================ */
function getYourlsUrls($apiUrl, $signature)
{
    $postData = [
        'action'   => 'stats',
        'filter'   => 'last',
        'limit'    => 1000,
        'format'   => 'json',
        'signature' => $signature
    ];
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $postData,
        CURLOPT_TIMEOUT        => 30
    ]);
    $response = curl_exec($ch);
    if ($response === false) {
        die('YOURLS cURL error: ' . curl_error($ch));
    }
    curl_close($ch);
    $data = json_decode($response, true);
    if (!is_array($data)) {
        die('Invalid YOURLS response: ' . htmlspecialchars($response));
    }
    return $data;
}

$yourlsData = getYourlsUrls(
    $yourlsApiUrl,
    $yourlsSignature
);

$shortUrls = [];
foreach ($yourlsData['links'] ?? [] as $item) {
    $longUrl = trim($item['url'] ?? '');
    $shortUrl = trim($item['shorturl'] ?? '');
    if ($longUrl && $shortUrl) {
        $shortUrl = preg_replace(
            '#^' . preg_quote($yourlsBaseUrl, '#') . '/?#',
            '',
            $shortUrl
        );
        $shortUrls[$shortUrl] = $longUrl;
    }
}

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

<?php
foreach ($links as $href):
    if (isset($shortUrls[$href])) {
        echo htmlspecialchars($href);
        echo ' → ';
        echo htmlspecialchars($shortUrls[$href]);
    } else {
        echo htmlspecialchars($href);
        echo ' → NO SHORT URL';
    }
    echo '<br>';
endforeach;
?>

<?php include __DIR__ . '/cms-footer.php'; ?>
</body>
</html>
