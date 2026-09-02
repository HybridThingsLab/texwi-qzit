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

    $clientIP = $_SERVER['REMOTE_ADDR'] ?? null;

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

}
/*
---------------------------------------------------------------------------- */
function storeAnswer(PDO $db, int $nid, int $qid, int $aid): void {

    global $JourneyHash;

    $_SESSION[$JourneyHash]['nodes'][$nid]['qid'] = $qid;
    $_SESSION[$JourneyHash]['nodes'][$nid]['answer'] = $aid;
    $_SESSION[$JourneyHash]['nodes'][$nid]['EndTime'] = microtime(true);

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
function getStoredAnswer(int $nid): ?int {

    global $JourneyHash;
    return $_SESSION[$JourneyHash]['nodes'][$nid]['answer'] ?? null;
}
/*
---------------------------------------------------------------------------- */
function getStoredResponse(int $nid): ?array
{
    global $JourneyHash, $route, $db;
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
/* ========================================================================= */
