<?php

/* ========================================================================= */
/* JOURNEY UTILITIES
============================================================================ */
/*
---------------------------------------------------------------------------- */
function setUser(): string {

    global $db;

    if (isset($_SESSION['UserHash'])) {
        return $_SESSION['UserHash'];
    }

    $UserHash = bin2hex(random_bytes(16));
    $_SESSION['UserHash'] = $UserHash;

    $clientIP = isset($_SERVER['REMOTE_ADDR'])
        ? pseudonymizeIP($_SERVER['REMOTE_ADDR'])
        : null;

    $query = $db->prepare("
        INSERT INTO users
            (UserHash, IP, Referrer)
        VALUES
            (?, ?, ?)
    ");
    $query->execute([
        $UserHash,
        $clientIP,
        $_SERVER['HTTP_REFERER'] ?? null
    ]);

    return $UserHash;
}
/*
---------------------------------------------------------------------------- */
const PSEUDONYM_SECRET = 'some-long-random-secret'; //TBD: PUT IN ENVIRONMENT VARIABLE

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
function setUserName(string $userName, string $userKey): bool {

    global $db;

    $userName = trim($userName);
    $userNameHash = hash('sha256', mb_strtolower($userName));

    // LOOK FOR EXISTING USER
    $query = $db->prepare("
        SELECT UserHash, UserKeyHash
        FROM users
        WHERE UserNameHash = ?
        LIMIT 1
    ");
    $query->execute([$userNameHash]);

    $user = $query->fetch(PDO::FETCH_ASSOC);

    // EXISTING USER -> VERIFY KEY
    if ($user) {

        if (!password_verify($userKey, $user['UserKeyHash'])) {
            return false;
        }

        session_regenerate_id(true);

        // SET/USE OLD USER HASH
        $_SESSION['UserHash'] = $user['UserHash'];
        // REMEMBER USER NAME FOR SESSION
        $_SESSION['UserName'] = $userName;
        // REMEMBER USER KEY FOR SESSION
        $_SESSION['UserKey']  = $userKey;

        return true;
    }

    // NEW USER -> CREATE ACCOUNT
    $userHash = setUser();

    $query = $db->prepare("
        UPDATE users
        SET UserNameHash = ?,
            UserKeyHash = ?
        WHERE UserHash = ?
    ");

    $query->execute([
        $userNameHash,
        password_hash($userKey, PASSWORD_DEFAULT),
        $userHash
    ]);

    $_SESSION['UserName'] = $userName;
    $_SESSION['UserKey']  = $userKey;

    return true;
}
/*
---------------------------------------------------------------------------- */
function setJourney(int $routeID, string $seed = ''): string {

    global $db;

    $UserHash = setUser();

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

    // SAVE IN DATABASE
    $query = $db->prepare("
        INSERT INTO journeys
            (JourneyHash, UserHash, RouteID, Referrer)
        VALUES
            (?, ?, ?, ?)
    ");
    $query->execute([
        $JourneyHash,
        $UserHash,
        $routeID,
        $_SERVER['HTTP_REFERER'] ?? ''
    ]);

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

    global $rid;

    // RESET ONGOING (~START NEW) JOURNEY
    unset($_SESSION['journeys'][$rid]);
    $_SESSION[$JourneyHash] = []; // CLEAR JOURNEY
}
/*
---------------------------------------------------------------------------- */
function storeAnswer(PDO $db, int $nid, int $qid, int $aid,
                     int $timebonus = 0): void {

    global $JourneyHash;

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

    $query = $db->prepare("
        INSERT INTO responses
            (JourneyHash, QuestionID, AnswerID, StartTime, EndTime)
        VALUES
            (?, ?, ?, ?, ?)
    ");
    $query->execute([
        $JourneyHash,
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
        FROM responses r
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
function getQuickestResponseForUser(string $UserHash): ?array {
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
        FROM journeys j
        INNER JOIN responses r
            ON r.JourneyHash = j.JourneyHash
        LEFT JOIN q_a_fit qaf
            ON qaf.questionID = r.QuestionID
           AND qaf.answerID = r.AnswerID
        WHERE j.UserHash = ?
          AND r.EndTime IS NOT NULL
        ORDER BY responseTime ASC
        LIMIT 1
    ");
    $query->execute([$UserHash]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}
/*
---------------------------------------------------------------------------- */
function getUserStats(string $UserHash): array
{
    global $db;

    $query = $db->prepare("
        SELECT
            COUNT(*) AS questionsAnswered,
            COUNT(DISTINCT r.QuestionID) AS uniqueQuestions,

            COUNT(DISTINCT CASE
                WHEN qaf.fitness = 100 THEN r.QuestionID
            END) AS uniqueCorrect,

            COUNT(DISTINCT CASE
                WHEN qaf.fitness = 0 THEN r.QuestionID
            END) AS uniqueFalse,

            MIN(
                TIMESTAMPDIFF(
                    MICROSECOND,
                    r.StartTime,
                    r.EndTime
                ) / 1000000
            ) AS quickestResponse,

            ROUND(
                AVG(
                    TIMESTAMPDIFF(
                        MICROSECOND,
                        r.StartTime,
                        r.EndTime
                    ) / 1000000
                ),
                2
            ) AS averageResponse

        FROM journeys j
        INNER JOIN responses r
            ON r.JourneyHash = j.JourneyHash
        LEFT JOIN q_a_fit qaf
            ON qaf.questionID = r.QuestionID
           AND qaf.answerID = r.AnswerID
        WHERE j.UserHash = ?
          AND r.EndTime IS NOT NULL
    ");
    $query->execute([$UserHash]);

    $stats = $query->fetch(PDO::FETCH_ASSOC) ?: [];
    // GET UNIQUE QUESTIONS WITH THEIR RESULT
    $query = $db->prepare("
        SELECT
            r.QuestionID,
            MAX(CASE WHEN qaf.fitness = 100 THEN 1 ELSE 0 END) AS wasCorrect,
            MAX(CASE WHEN qaf.fitness = 0 THEN 1 ELSE 0 END) AS wasFalse
        FROM journeys j
        INNER JOIN responses r
            ON r.JourneyHash = j.JourneyHash
        LEFT JOIN q_a_fit qaf
            ON qaf.questionID = r.QuestionID
           AND qaf.answerID = r.AnswerID
        WHERE j.UserHash = ?
        GROUP BY r.QuestionID
        ORDER BY r.QuestionID
    ");
    $query->execute([$UserHash]);

    $uniqueCorrect = [];
    $uniqueFalse = [];
    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        if ((int)$row['wasCorrect'] === 1) {
            $uniqueCorrect[] = (int)$row['QuestionID'];
        }

        if ((int)$row['wasFalse'] === 1) {
            $uniqueFalse[] = (int)$row['QuestionID'];
        }
    }
    $stats['uniqueCorrectQuestions'] = $uniqueCorrect;
    $stats['uniqueFalseQuestions'] = $uniqueFalse;

    return $stats;
}

/*
---------------------------------------------------------------------------- */
/* ========================================================================= */
