<?php

/* ========================================================================= */
/* JOURNEY UTILITIES
============================================================================ */
/*
---------------------------------------------------------------------------- */
function getQuestion(int $qid): ?string {

    global $db;

    $query = $db->prepare("
        SELECT question
        FROM questions
        WHERE QID = ?
        LIMIT 1
    ");
    $query->execute([$qid]);
    $question = $query->fetchColumn();
    return $question !== false ? $question : null;
}
/*
---------------------------------------------------------------------------- */
function getSoloQuestion(): int {

    global $db;

    $UserHash = setUser();
    $_SESSION['rndqseed'] = rand(); // RESET ANSWER SET
    $queryQuestions = $db->prepare("
        SELECT
            q.QID,
            CASE
                -- Never answered
                WHEN COUNT(r.RID) = 0 THEN 1
                -- Most recent answer was incorrect
                WHEN latest.fitness = 0 THEN 2
                -- Latest answer was correct
                WHEN latest.fitness = 100
                     AND latest.EndTime > NOW() - INTERVAL 5 MINUTE THEN 5
                -- Most recent answer was correct,
                -- but previous answers were less than 50% correct
                WHEN AVG(qaf.fitness) <= 50 THEN 3
                -- Consistently correct
                ELSE 4
            END AS priority
        FROM questions q
        LEFT JOIN _responses r
            ON r.QuestionID = q.QID
           AND r.JourneyHash IN (
                SELECT j.JourneyHash
                FROM _journeys j
                WHERE j.UserHash = ?
           )
        LEFT JOIN q_a_fit qaf
            ON qaf.questionID = r.QuestionID
           AND qaf.answerID = r.AnswerID
        LEFT JOIN (
            SELECT
                r1.QuestionID,
                qaf1.fitness,
                r1.EndTime
            FROM _responses r1
            LEFT JOIN q_a_fit qaf1
                ON qaf1.questionID = r1.QuestionID
               AND qaf1.answerID = r1.AnswerID
            INNER JOIN (
                SELECT
                    r2.QuestionID,
                    MAX(r2.RID) AS maxRID
                FROM _responses r2
                INNER JOIN _journeys j2
                    ON j2.JourneyHash = r2.JourneyHash
                WHERE j2.UserHash = ?
                GROUP BY r2.QuestionID
            ) latest_r
                ON latest_r.QuestionID = r1.QuestionID
               AND latest_r.maxRID = r1.RID
        ) latest
            ON latest.QuestionID = q.QID
        WHERE q.question IS NOT NULL
          AND TRIM(q.question) <> ''
        GROUP BY
            q.QID,
            latest.fitness,
            latest.EndTime
        ORDER BY
            priority ASC,
            DATE_FORMAT(latest.EndTime, '%Y-%m-%d %H:%i') ASC,
            RAND()
        LIMIT 1
    ");
    $queryQuestions->execute([
        $UserHash,
        $UserHash
    ]);

    return (int) ($queryQuestions->fetchColumn() ?: 0);
}
/*
---------------------------------------------------------------------------- */
function getWrongAnswer(): int {

    global $db;

    $UserHash = setUser();
    $_SESSION['rndqseed'] = rand(); // RESET ANSWER SET
    $queryQuestions = $db->prepare("
        SELECT r.QuestionID
        FROM _responses r
        INNER JOIN (
            SELECT
                r2.QuestionID,
                MAX(r2.RID) AS maxRID
            FROM _responses r2
            INNER JOIN _journeys j
                ON j.JourneyHash = r2.JourneyHash
            WHERE j.UserHash = ?
            GROUP BY r2.QuestionID
        ) latest_r
            ON latest_r.QuestionID = r.QuestionID
           AND latest_r.maxRID = r.RID
        INNER JOIN _journeys j
            ON j.JourneyHash = r.JourneyHash
        INNER JOIN q_a_fit qaf
            ON qaf.questionID = r.QuestionID
           AND qaf.answerID = r.AnswerID
        INNER JOIN questions q
            ON q.QID = r.QuestionID
        WHERE j.UserHash = ?
          AND qaf.fitness = 0
          AND q.question IS NOT NULL
          AND TRIM(q.question) <> ''
        ORDER BY RAND()
        LIMIT 1
    ");
    $queryQuestions->execute([
        $UserHash,
        $UserHash
    ]);

    return (int) ($queryQuestions->fetchColumn() ?: 0);
}
/*
---------------------------------------------------------------------------- */
function setUser(): string {

    // SKIP USER STORAGE FOR HEAD REQUESTS (E.G. LINK PREVIEWS)
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
        return '00000000000000000000000000000000';
    }

    global $db;

    if (isset($_SESSION['UserHash'])) {
        return $_SESSION['UserHash'];
    }

    $UserHash = bin2hex(random_bytes(16));
    if (!empty($_SESSION['authenticated'])) {
      // MARKED AUTHENTICAED USERS WITH 8 LEADING ZEROS
      $UserHash = substr_replace($UserHash, '00000000', 0, 8);
    }
    $_SESSION['UserHash'] = $UserHash;

    $clientIP = isset($_SERVER['REMOTE_ADDR'])
        ? pseudonymizeIP($_SERVER['REMOTE_ADDR'])
        : null;

    // GENERATE A UNIQ 4 CHAR USER KEY
    do {
        $UserKey = '';
        $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        for ($i = 0; $i < 4; $i++) {
            $UserKey .= $characters[random_int(0, strlen($characters) - 1)];
        }
        $query = $db->prepare("
            SELECT 1
            FROM _users
            WHERE UserKey = ?
            LIMIT 1
        ");
        $query->execute([$UserKey]);

    } while ($query->fetchColumn());

    // GENERATE PIN
    // EXAMPLE: JDUC-1235-FK34
    $pinChars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $P1 = '';
    $P2 = '';
    for ($i = 0; $i < 4; $i++) {
        $P1 .= $pinChars[random_int(0, strlen($pinChars) - 1)];
        $P2 .= $pinChars[random_int(0, strlen($pinChars) - 1)];
    }
    $pinCode = $UserKey . '-' . $P1 . '-' . $P2;

    // RANDOM NICKNAME
    $nickName = generateName();

    // REFERRER WITHOUT QUERY STRING OR FRAGMENT
    $referrer = $_SERVER['HTTP_REFERER'] ?? null;
    if ($referrer) {
        $referrer = strtok($referrer, '?#');
    }
    // LANDING PAGE WITHOUT QUERY STRING OR FRAGMENT
    $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
    $LandingPage = parse_url($requestUri, PHP_URL_PATH) ?: '/';

    // GET/SET TRACKING PARAMETERS
    $utmParams = $_SESSION['UTMParams'] ?? [];
    $utmJson = !empty($utmParams)
        ? json_encode($utmParams, JSON_THROW_ON_ERROR)
        : null;

    // STORE USER
    $query = $db->prepare("
        INSERT INTO _users
            (UserHash, UserKey, NickName, PinCodeHash,
             IP, Referrer, LandingPage, UTMParams)
        VALUES
            (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $query->execute([
        $UserHash,
        $UserKey,
        $nickName,
        password_hash($pinCode, PASSWORD_DEFAULT),
        $clientIP,
        $referrer,
        $LandingPage,
        $utmJson
    ]);

    // UNSET TRACKING PARAMETERS TO ONLY STORE THEM ONCE
    unset($_SESSION['UTMParams']);

    // KEEP PLAINTEXT PIN TO DISPLAY
    $_SESSION['PinCode'] = $pinCode;
    $_SESSION['UserHash'] = $UserHash;
    $_SESSION['NickName'] = $nickName;

    return $UserHash;
}
/*
---------------------------------------------------------------------------- */
function pseudonymizeIP(string $ip): string {

    // NORMALIZE IPv6
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $binary = inet_pton($ip);
        // CONVERT THE 16-BYTE BINARY ADDRESS
        // BACK TO 8 HEXADECIMAL GROUPS
        $parts = unpack('n8', $binary);
        $parts = array_map(
            fn($part) => sprintf('%04x', $part),
            $parts
        );
        $delimiter = ':';
    } else {
        // IPv4
        $parts = explode('.', $ip);
        $delimiter = '.';
    }

    $hashed = [];
    foreach ($parts as $part) {
        $hash = substr(
            hash_hmac('sha256', $part, PSEUDONYM_SECRET),
            0,
            4
        );
        // MAP HEX CHARS TO NON-HEX CHARS
        $hash = strtr(
            $hash,
            '0123456789abcdef',
            'ghijklmnopqrstuv'
        );
        $hashed[] = $hash;
    }

    return implode($delimiter, $hashed);
}
/*
---------------------------------------------------------------------------- */
function loginWithPin(string $pinCode): bool {

    global $db;

    $pinCode = strtoupper(trim($pinCode));
    if ($pinCode === '') {
        return false;
    }
    if ($pinCode == ($_SESSION['PinCode'] ?? '')) {
        return true;
    }

    // CURRENT/SESSION USER
    $currentUserHash = $_SESSION['UserHash'];

    // UserKey IS THE FIRST 4 CHARS OF PIN
    $userKey = substr($pinCode, 0, 4);
    $query = $db->prepare("
        SELECT
            UserHash,
            NickName,
            PinCodeHash
        FROM _users
        WHERE UserKey = ?
        LIMIT 1
    ");
    $query->execute([$userKey]);

    $user = $query->fetch(PDO::FETCH_ASSOC);

    if (!$user) { return false;  }
    if (empty($user['PinCodeHash']) ||
        !password_verify($pinCode, $user['PinCodeHash'])) {
        return false;
    }
    // RESTORED/DATABASE USER
    $restoredUserHash = $user['UserHash'];
    // SAME USER
    if ($currentUserHash === $restoredUserHash) {
        return true;
    }

    // MERGE USERS: UPDATE DATABASE
    //error_log('CURRENT UserHash: ' . $currentUserHash);
    //error_log('RESTORED UserHash: ' . $restoredUserHash);
    try {
        $db->beginTransaction();
        // MOVE RESPONSES FROM CURRENT USER TO RESTORED USER
        $query = $db->prepare("
            UPDATE _journeys
            SET UserHash = ?
            WHERE UserHash = ?
        ");
        $query->execute([
            $restoredUserHash,
            $currentUserHash
        ]);
        // DELETE CURRENT / TEMPORARY USER
        $query = $db->prepare("
            DELETE FROM _users
            WHERE UserHash = ?
        ");
        $query->execute([
            $currentUserHash
        ]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('User merge failed: ' . $e->getMessage());
        return false;
    }

    // NEW SESSION ID AFTER SUCCESSFUL LOGIN
    session_regenerate_id(true);
    unset($_SESSION['journeys']);
    $_SESSION['PinCode'] = $pinCode;
    $_SESSION['UserHash'] = $user['UserHash'];
    $_SESSION['NickName'] = $user['NickName'];

    return true;
}
/*
---------------------------------------------------------------------------- */
function setNickName(string $currentNickName): bool {

    global $db;

    $nickName = generateName();

    $query = $db->prepare("
        UPDATE _users
        SET NickName = ?
        WHERE UserHash = ?
    ");
    $query->execute([
        $nickName,
        $_SESSION['UserHash']
    ]);

    $_SESSION['NickName'] = $nickName;

    return true;
}
/*
---------------------------------------------------------------------------- */
function generateName(): string {

    static $firstNames = null;
    static $lastNames = null;

    if ($firstNames === null) {
        $firstNames = file(
            __DIR__ . '/../assets/var/firstnames.txt',
            FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES
        );
        $lastNames = file(
            __DIR__ . '/../assets/var/lastnames.txt',
            FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES
        );
    }

    return $firstNames[array_rand($firstNames)]
         . ' '
         . $lastNames[array_rand($lastNames)];
}
/*
---------------------------------------------------------------------------- */
function setJourney(int $routeID, string $seed = ''): string {

    global $db;

    $UserHash = setUser();
    // SKIP JOURNEY STORAGE FOR HEAD/NON-USER REQUESTS
    if ($UserHash === '00000000000000000000000000000000') {
        return '00000000000000000000000000000000';
    }

    /* UNFINISHED JOURNEY FOR THIS ROUTE EXISTS
    ----------------------------------------------------------------- */
    if (isset($_SESSION['journeys'][$routeID]) &&
        $_SESSION['journeys'][$routeID]['status'] === 'active'
    ) { // RETURN SAVED HASH
        return $_SESSION['journeys'][$routeID]['JourneyHash'];
    }

    /* NO EXISTING JOURNEY
    ----------------------------------------------------------------- */
    if ($seed === '') { // NO CUSTOM SEED PROVIDED
        $seed = bin2hex(random_bytes(16));
    }

    // CREATE NEW HASH
    $JourneyHash = substr(md5($routeID), 0, 16)
                 . substr(md5($UserHash), 0, 8)
                 . substr(md5($seed), 0, 8);

    // START TIME
    $startDateTime = new DateTimeImmutable('now',
                          new DateTimeZone('Europe/Berlin'));

    // GET/SET TRACKING PARAMETERS
    $utmParams = $_SESSION['UTMParams'] ?? [];
    $utmJson = !empty($utmParams)
        ? json_encode($utmParams, JSON_THROW_ON_ERROR)
        : null;

    // SAVE IN DATABASE
    $query = $db->prepare("
        INSERT INTO _journeys
            (JourneyHash, UserHash, RouteID, StartTime, Referrer, UTMParams)
        VALUES
            (?, ?, ?, ?, ?, ?)
    ");
    $query->execute([
        $JourneyHash,
        $UserHash,
        $routeID,
        $startDateTime->format('Y-m-d H:i:s.u'),
        $_SERVER['HTTP_REFERER'] ?? '',
        $utmJson
    ]);

    // UNSET TRACKING PARAMETERS TO ONLY STORE THEM ONCE
    unset($_SESSION['UTMParams']);

    // SAVE IN SESSION DATA
    $_SESSION['journeys'][$routeID] = [
        'JourneyHash' => $JourneyHash,
        'seed'        => $seed,
        'status'      => 'active'
    ];

    // RETURN NEW HASH
    return $JourneyHash;
}
/*
---------------------------------------------------------------------------- */
function endJourney(): void {

    global $db;
    global $JourneyHash;

    // END TIME
    $endDateTime = new DateTimeImmutable('now',
                        new DateTimeZone('Europe/Berlin'));

    // SAVE STATUS=DONE IN SESSION
    $_SESSION[$JourneyHash]['status'] = 'done';

    // SAVE ENDTIME IN DATABASE
    $query = $db->prepare("
        UPDATE _journeys
        SET EndTime = ?
        WHERE JourneyHash = ?
    ");

    $query->execute([
        $endDateTime->format('Y-m-d H:i:s.u'),
        $JourneyHash
    ]);
}
/*
---------------------------------------------------------------------------- */
function storeAnswer(int $nid, int $qid, int $aid,
                     int $timebonus = 0): void {

    global $db;
    global $JourneyHash;
    if (empty($JourneyHash)) {
      $JourneyHash = setJourney(-1,0);
    }

    $_SESSION[$JourneyHash]['nodes'][$nid]['qid'] = $qid;
    $_SESSION[$JourneyHash]['nodes'][$nid]['answer'] = $aid;
    $_SESSION[$JourneyHash]['nodes'][$nid]['EndTime'] = microtime(true);
    $_SESSION[$JourneyHash]['nodes'][$nid]['timebonus'] = $timebonus;

    $startTime = $_SESSION[$JourneyHash]['nodes'][$nid]['StartTime'];
      $endTime = $_SESSION[$JourneyHash]['nodes'][$nid]['EndTime'];

    $startDateTime = DateTimeImmutable::createFromFormat(
        'U.u',
        sprintf('%.6F', $startTime)
    )->setTimezone(new DateTimeZone('Europe/Berlin'));
    $endDateTime = DateTimeImmutable::createFromFormat(
        'U.u',
        sprintf('%.6F', $endTime)
    )->setTimezone(new DateTimeZone('Europe/Berlin'));

    $checksolo = $db->prepare("
        SELECT RouteID
        FROM _journeys
        WHERE JourneyHash = ?
        LIMIT 1
    ");
    $checksolo->execute([$JourneyHash]);
    $routeID = $checksolo->fetchColumn();
    if ($routeID !== false && (int)$routeID === -1) {
        $nid = -1;
    }

    $query = $db->prepare("
        INSERT INTO _responses
            (JourneyHash, NodeID, QuestionID, AnswerID, StartTime, EndTime)
        VALUES
            (?, ?, ?, ?, ?, ?)
    ");
    $query->execute([
        $JourneyHash,
        $nid,
        $qid,
        $aid,
        $startDateTime->format('Y-m-d H:i:s.u'),
        $endDateTime->format('Y-m-d H:i:s.u')
    ]);
}
/*
---------------------------------------------------------------------------- */
function getStoredAnswer(string $JourneyHash, int $nid): ?int {

    return $_SESSION[$JourneyHash]['nodes'][$nid]['answer'] ?? null;
}
/*
---------------------------------------------------------------------------- */
function getStoredResponse(string $JourneyHash, int $nid): ?array
{
    global $db;
    global $route;

    $node = $route[$nid] ?? null;
    if (!$node || $node['isType'] !== 'question') {
        return null;
    }
    $query = $db->prepare("
        SELECT
            r.RID,
            r.JourneyHash,
            r.QuestionID,
            r.AnswerID,
            r.StartTime,
            r.EndTime,
            TIMESTAMPDIFF(
                MICROSECOND,
                r.StartTime,
                r.EndTime
            ) / 1000000 AS responseTime,
            qaf.fitness
        FROM _responses r
        LEFT JOIN q_a_fit qaf
            ON qaf.questionID = r.QuestionID
           AND qaf.answerID = r.AnswerID
        WHERE r.JourneyHash = ?
          AND r.QuestionID = ?
        ORDER BY r.RID DESC
        LIMIT 1
    ");
    $query->execute([
        $JourneyHash,
        $node['isID']
    ]);
    $response = $query->fetch(PDO::FETCH_ASSOC);

    return $response ?: null;
}
/*
---------------------------------------------------------------------------- */
function getUserResponses(string $UserHash): array {
    global $db;

    $query = $db->prepare("
        SELECT
            r.RID,
            r.JourneyHash,
            r.QuestionID,
            r.AnswerID,
            r.StartTime,
            r.EndTime,
            TIMESTAMPDIFF(
                MICROSECOND,
                r.StartTime,
                r.EndTime
            ) / 1000000 AS responseTime,
            qaf.fitness
        FROM _journeys j
        INNER JOIN _responses r
            ON r.JourneyHash = j.JourneyHash
        LEFT JOIN q_a_fit qaf
            ON qaf.questionID = r.QuestionID
           AND qaf.answerID = r.AnswerID
        WHERE j.UserHash = ?
        ORDER BY r.RID ASC
    ");

    $query->execute([$UserHash]);

    return $query->fetchAll(PDO::FETCH_ASSOC);
}
/*
---------------------------------------------------------------------------- */
function cleanTrackingUrl(): void {

    // DO CLEAN ONLY FOR GET
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        return;
    }
    $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';
    // TRACKING PARAMETERS TO RETAIN IN THE DATABASE
    $trackingKeys = [
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'utm_id',
        'utm_source_platform',
        'utm_creative_format',
        'utm_marketing_tactic',
        'fbclid',
        'gclid',
        'gbraid',
        'wbraid',
        'msclkid',
        'ttclid',
        'li_fat_id',
        'twclid',
        'yclid'
    ];
    // CAPTURE TRACKING PARAMETERS BEFORE CLEANING THE URL
    $trackingParams = array_intersect_key(
        $_GET,
        array_flip($trackingKeys)
    );
    if (!empty($trackingParams)) {
        $_SESSION['UTMParams'] = array_merge(
            $_SESSION['UTMParams'] ?? [],
            $trackingParams
        );
    }
    /*  CLEAN URL AND REDIRECT IF NECESSARY
    --------------------------------------- */
    if (!empty($trackingParams)) {
        $_SESSION['UTMParams'] = array_merge(
            $_SESSION['UTMParams'] ?? [],
            $trackingParams
        );
        // REMOVE ALL QUERY PARAMETERS FROM THE BROWSER URL
        if (parse_url($requestUri, PHP_URL_QUERY) !== null) {
            header('Location: ' . $path, true, 302);
            exit;
        }
    }
}
/*
---------------------------------------------------------------------------- */
function optimizeHTML(string $file): string {

    $root = realpath($_SERVER['DOCUMENT_ROOT']);
    if (!$root) return '';

    $source = realpath(
        str_starts_with($file, '/') ? $file : $root . '/' . $file
    );
    // ALLOW ONLY FILES INSIDE WEBROOT
    if (!$source ||
        !str_starts_with($source, $root . DIRECTORY_SEPARATOR) ||
        !is_file($source)) {
        return '';
    }

    $html = file_get_contents($source);
    if ($html === false) return '';

    $shrink = $root . '/.shrink';
    if (!is_dir($shrink) ||
        !is_writable($shrink)) {
      error_log('Optimizer: Shrink directory is not writable: ' . $shrink);
      return '';
    }

    // PARSE HTML
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();

    // RESOLVE IMAGE PATHS AND COLLECT DEPENDENCIES
    $imageFiles = [];
    foreach ($dom->getElementsByTagName('img') as $img) {
       $src = $img->getAttribute('src');
       if (!$src ||
           str_starts_with($src, 'data:') ||
           preg_match('~^(https?:)?//~i', $src)) {
           continue;
       }
       $urlPath = parse_url($src, PHP_URL_PATH);
       if (!$urlPath) continue;

       $path = str_starts_with($urlPath, '/')
           ? $root . $urlPath
           : dirname($source) . '/' . $urlPath;
       $real = realpath($path);
       if (!$real || !is_file($real) ||
           !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
           continue;
       }
       $imageFiles[$src] = $real;
    }

    // CACHE KEY: HTML + SOURCE PATH + IMAGE CONTENTS
    $dependencies = [];
    foreach ($imageFiles as $src => $path) {
       $dependencies[] = $src . ':' . hash_file('sha256', $path);
    }
    // COLLECT VIDEO DEPENDENCIES
    $videoDependencies = [];
    foreach ($dom->getElementsByTagName('video') as $video) {
       $src = $video->getAttribute('src');
       if (!$src) continue;

       $urlPath = parse_url($src, PHP_URL_PATH);
       if (!$urlPath) continue;

       $path = str_starts_with($urlPath, '/')
           ? $root . $urlPath
           : dirname($source) . '/' . $urlPath;
       $real = realpath($path);
       if (!$real || !is_file($real) ||
           !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
           continue;
       }

       $videoHash = hash_file('sha256', $real);
       $optimized = true;
       foreach ([720, 1280, 1920] as $width) {
          if (!is_file($shrink . '/' .
                       $videoHash . '-' .
                       str_pad($width, 4, '0', STR_PAD_LEFT) .
                       '.mp4')) {
              $optimized = false;
              break;
          }
       }
       $poster = is_file($shrink . '/' . $videoHash . '.webp');
       $videoDependencies[] = $src . ':' .
           $videoHash . ':' .
           (int)$optimized . ':' .
           (int)$poster;
    }

    $hash = substr(hash('sha256', $source),0,16) .
            substr(hash('sha256', $html),0,16) .
            substr(hash('sha256', implode('',$dependencies)),0,16) .
            substr(hash('sha256', implode('', $videoDependencies)),0,16);
    $baseHash = substr($hash, 0, 64);
    $cached = $shrink . '/' . $baseHash . '.html';

    // RETURN CACHED HTML
    if (is_file($cached)) {
        return file_get_contents($cached);
    }

    // OPTIMIZE IMAGES
    foreach ($dom->getElementsByTagName('img') as $img) {
       $src = $img->getAttribute('src');
       if (!isset($imageFiles[$src])) continue;

       $real = $imageFiles[$src];
       $info = @getimagesize($real);
       if (!$info) continue;

       [$width, $height, $type] = $info;
       $loaders = [
           IMAGETYPE_JPEG => 'imagecreatefromjpeg',
           IMAGETYPE_PNG  => 'imagecreatefrompng',
           IMAGETYPE_WEBP => 'imagecreatefromwebp'
       ];
       if (!isset($loaders[$type]) ||
           !function_exists($loaders[$type]) ||
           !function_exists('imagewebp')) {
           continue;
       }
       $original = @$loaders[$type]($real);
       if (!$original) continue;

       // IMAGE CACHE: HASH ORIGINAL IMAGE CONTENT
       $imageHash = hash_file('sha256', $real);
       $srcset = [];
       $widths = array_unique([480, 960, 1440, $width]);
       sort($widths);
       foreach ($widths as $targetWidth) {
           if ($targetWidth > $width) continue;

           $targetHeight = (int) round(
               $height * $targetWidth / $width
           );
           // SHARED IMAGE CACHE
           $name = $imageHash
                 . '-'
                 . str_pad($targetWidth, 4, '0', STR_PAD_LEFT)
                 . '.webp';
           $output = $shrink . '/' . $name;
           if (!is_file($output)) {
               $resized = imagecreatetruecolor(
                   $targetWidth,
                   $targetHeight
               );
               imagealphablending($resized, false);
               imagesavealpha($resized, true);
               imagecopyresampled(
                   $resized, $original,
                   0, 0, 0, 0,
                   $targetWidth, $targetHeight,
                   $width, $height
               );
               imagewebp($resized, $output, 80);
               imagedestroy($resized);
           }
           if (is_file($output)) {
               $srcset[] = '/.shrink/' . $name .
                   ' ' . $targetWidth . 'w';
           }
       }
       imagedestroy($original);
       if ($srcset) {
           $img->setAttribute('srcset', implode(', ', $srcset));

           if (!$img->hasAttribute('sizes')) {
               $img->setAttribute('sizes', '100vw');
           }
       }
    }
    // SAVE OPTIMIZED HTML
    $optimized = $dom->saveHTML();
    file_put_contents($cached, $optimized);

    return $optimized;
}
/*
---------------------------------------------------------------------------- */
function optimizeVideos(DOMDocument $dom, string $source): void {

    $root = realpath($_SERVER['DOCUMENT_ROOT']);
    if (!$root) return;

    $shrink = $root . '/.shrink';
    if (!is_dir($shrink) ||
        !is_writable($shrink)) {
      error_log('Optimizer: Shrink directory is not writable: ' . $shrink);
      return;
    }

    // COLLECT ELEMENTS FIRST (DOMNodeList IS LIVE)
    $videos = [];
    foreach ($dom->getElementsByTagName('video') as $video) {
       $videos[] = $video;
    }
    foreach ($videos as $video) {
       $src = $video->getAttribute('src');
       if (!$src) continue;

       // ONLY LOCAL FILES
       if (preg_match('~^(https?:)?//|^data:~i', $src)) {
           continue;
       }
       $urlPath = parse_url($src, PHP_URL_PATH);
       if (!$urlPath || !str_ends_with(strtolower($urlPath), '.mp4')) {
           continue;
       }

       // RESOLVE SOURCE
       $path = str_starts_with($urlPath, '/')
           ? $root . $urlPath
           : dirname($source) . '/' . $urlPath;
       $real = realpath($path);

       if (!$real || !is_file($real) ||
           !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
           continue;
       }

       // CONTENT HASH
       $hash = hash_file('sha256', $real);
       if (!$hash) continue;

       $task = $shrink . '/' . $hash . '.json';
       $poster = $shrink . '/' . $hash . '.webp';

       $variants = [720, 1280, 1920];
       $available = true;
       foreach ($variants as $width) {
           if (!is_file($shrink . '/' .
                        $hash . '-' .
                        str_pad($width, 4, '0', STR_PAD_LEFT) .
                        '.mp4')) {
               $available = false;
               break;
           }
       }

       // CREATE TASK ONLY IF NOT OPTIMIZED  AND NO TASK EXISTS
       if (!$available && !is_file($task)) {
           $data = [
               'hash' => $hash,
               'source' => ltrim(str_replace($root, '', $real), '/'),
               'filename' => basename($real),
               'status' => 'pending',
               'created' => time(),
               'poster' => true
           ];
           $json = json_encode(
               $data,
               JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
           );
           if ($json === false ||
               file_put_contents($task, $json, LOCK_EX) === false) {
               error_log('Video optimizer: Could not create task: ' . $task);
           }
       }
       // USE OPTIMIZED VERSION IF EXISTING
       if ($available) {

           $video->removeAttribute('src');
           // REMOVE EXISTING SOURCE ELEMENTS
           $sources = [];
           foreach ($video->getElementsByTagName('source') as $element) {
               $sources[] = $element;
           }
           foreach ($sources as $element) {
               $element->parentNode->removeChild($element);
           }
           // ADD RESPONSIVE SOURCES
           $firstChild = $video->firstChild;
           foreach ($variants as $width) {
               $sourceElement = $dom->createElement('source');
               $sourceElement->setAttribute(
                   'src',
                   '/.shrink/' . $hash . '-' . $width . '.mp4'
               );
               $sourceElement->setAttribute('type', 'video/mp4');
               if ($width === 720) {
                   $sourceElement->setAttribute(
                       'media',
                       '(max-width: 720px)'
                   );
               } elseif ($width === 1280) {
                   $sourceElement->setAttribute(
                       'media',
                       '(max-width: 1280px)'
                   );
               }
               $video->insertBefore(
                   $sourceElement,
                   $firstChild
               );
           }
           // POSTER
           if (is_file($poster) && !$video->hasAttribute('poster')) {
               $video->setAttribute(
                   'poster',
                   '/.shrink/' . $hash . '.webp'
               );
           }
       }
    }
}
/*
---------------------------------------------------------------------------- */
function botBlock(): void {

    global $db;

    if (($_SESSION['botcheckcount'] ?? 0) >= 5) {
      http_response_code(403);
    ?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="/assets/css/base.css" />
  <link rel="stylesheet" href="/assets/css/botcheck.css" />
</head>
<body>
<main>
<h1>Nicht für Bots. Sorrynotsorry.</h1>
</main>
</body>
</html>
    <?php

    // SAVE BOTCHECK IN DATABASE (ONCE)
    if (($_SESSION['botcheckcount'] ?? 0) == 5) {

      $UserHash = setUser();
      $blockTime = new DateTimeImmutable('now',
                        new DateTimeZone('Europe/Berlin'));
      $query = $db->prepare("
          INSERT INTO _botblock (UserHash, blockTime)
          VALUES (?, ?)
          ON DUPLICATE KEY UPDATE
              blockTime = VALUES(blockTime)
      ");
      $query->execute([
          $UserHash,
          $blockTime->format('Y-m-d H:i:s.u')
      ]);
    }

    $_SESSION['botcheckcount']++;
    exit;
    }
}
/*
---------------------------------------------------------------------------- */
/* ========================================================================= */
