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
/* CREATE YOURLS ENTRY
============================================================================ */
function createYourlsUrl($apiUrl, $signature, $shortUrl, $targetUrl)
{
    $postData = [
        'action'    => 'shorturl',
        'format'    => 'json',
        'keyword'   => $shortUrl,
        'url'       => $targetUrl,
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
        die('Invalid YOURLS response.');
    }
    return $data;
}
/* POST NOW
---------------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['createYourls'])) {

    $shortUrl  = trim($_POST['shortUrl'] ?? '');
    $targetUrl = trim($_POST['targetUrl'] ?? '');

    if (!filter_var($targetUrl, FILTER_VALIDATE_URL)) {
        die('Invalid URL.');
    }
    $result = createYourlsUrl(
        $yourlsApiUrl,
        $yourlsSignature,
        $shortUrl,
        $targetUrl
    );
    if (
        isset($result['status']) &&
        $result['status'] === 'success'
    ) {
        // RELOAD PAGE SO NEWLY CREATED URL APPEARS NORMALLY
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
    die(
        'YOURLS error: ' .
        htmlspecialchars($result['message'] ?? 'Unknown error')
    );
}


/* ========================================================================= */
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/base.css" />
    <link rel="stylesheet" href="/assets/css/cms.css" />
<script>document.documentElement.classList.add('js');</script>
<title>Glossar Check</title>
</head>
<body class="cms glossar">

<table class="glossarcheck">
<?php foreach ($links as $glossarTerm): ?>
  <tr>
        <td class="term"><?= htmlspecialchars($glossarTerm, ENT_QUOTES, 'UTF-8') ?></td>
<?php if (isset($shortUrls[$glossarTerm])): ?>
        <td class="input is set">
            <a href="<?= htmlspecialchars($shortUrls[$glossarTerm], ENT_QUOTES, 'UTF-8') ?>">
             <input value="<?= htmlspecialchars($shortUrls[$glossarTerm], ENT_QUOTES, 'UTF-8') ?>">
            </a>
        </td>
        <td><a href="<?= $yourlsBaseUrl ?>/admin" class="button">Login zum Bearbeiten</a></td>
<?php else: ?>
<?php $formID = 'create-yourls-' . md5($glossarTerm); ?>
        <td class="input not set">
            <form method="post" id="<?= $formID ?>">
                <input
                    type="text"
                    name="shortUrl"
                    value="<?= htmlspecialchars($glossarTerm, ENT_QUOTES, 'UTF-8') ?>"
                    required hidden
                >
                <input
                    type="url"
                    name="targetUrl"
                    placeholder="Ziel URL"
                    required
                >
            </form>
        </td>
        <td><button type="submit"
                    name="createYourls"
                    form="<?= $formID ?>">
                    Eintrag anlegen
            </button>
        </td>
<?php endif; ?>
  </tr>
<?php endforeach; ?>
</table>
<?php include __DIR__ . '/cms-footer.php'; ?>
</body>
</html>
