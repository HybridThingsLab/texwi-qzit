<?php

/* ========================================================================= */
/* STATISTIC UTILITIES
============================================================================ */

/* RETURN A LIST OF ALL USERS
---------------------------------------------------------------------------- */
function listAllUsers(): array {

    global $db;

    $query = $db->prepare("
        SELECT
            UID,
            UserHash,
            Referrer,
            LandingPage,
            UTMParams,
            CreatedAt
        FROM _users
        ORDER BY CreatedAt ASC
    ");
    $query->execute();
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* RETURN A LIST OF ALL JOURNEYS
---------------------------------------------------------------------------- */
function listAllJourneys(): array {

    global $db;

    $query = $db->prepare("
        SELECT
            J.JID,
            J.JourneyHash,
            J.UserHash,
            J.RouteID,
            J.StartTime,
            J.EndTime,
            J.Referrer,
            J.UTMParams,
            R.RouteName,
            U.LandingPage
        FROM _journeys J
        LEFT JOIN routes R ON R.RID = J.RouteID
        LEFT JOIN _users U ON U.UserHash = J.UserHash
        WHERE J.RouteID != -1
        ORDER BY J.StartTime ASC
    ");
    $query->execute();
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* RETURN A LIST OF JOURNEYS WITH AT LEAST ONE RESPONSE
---------------------------------------------------------------------------- */
function listJourneys(): array {

    global $db;

    $query = $db->prepare("
        SELECT
            J.JID,
            J.JourneyHash,
            J.UserHash,
            J.RouteID,
            J.StartTime,
            J.EndTime,
            J.Referrer,
            J.UTMParams,
            R.RouteName,
            U.LandingPage
        FROM _journeys J
        LEFT JOIN routes R ON R.RID = J.RouteID
        LEFT JOIN _users U ON U.UserHash = J.UserHash
        WHERE
            J.RouteID != -1
            AND EXISTS (
                SELECT 1
                FROM _responses RES
                WHERE RES.JourneyHash = J.JourneyHash
            )
        ORDER BY J.StartTime ASC
    ");
    $query->execute();
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* RETURN NICKNAME FOR A USER (HASH)
---------------------------------------------------------------------------- */
function getNickname(string $uHash): ?string {

    global $db;

    $query = $db->prepare("
        SELECT NickName
        FROM _users
        WHERE UserHash = ?
        LIMIT 1
    ");
    $query->execute([$uHash]);
    $nickName = $query->fetchColumn();

    return $nickName !== false ? $nickName : null;
}

/* RETURN NODES FOR A ROUTE (ID)
---------------------------------------------------------------------------- */
function getRoute(int $routeID): array {

    global $db;

    $query = $db->prepare("
        SELECT
            nr.*,
            q.question
        FROM nodes_route nr
        LEFT JOIN questions q
            ON nr.isType='question'
           AND nr.isID=q.QID
        WHERE nr.routeID=?
        ORDER BY nr.position
    ");
    $query->execute([$routeID]);

    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* RETURN A LIST OF JOURNEYS FOR A USER HASH
---------------------------------------------------------------------------- */
function journeysPerUser(string $uHash): array {

    global $db;

    $query = $db->prepare("
        SELECT
            j.JID,
            j.JourneyHash,
            j.UserHash,
            j.RouteID,
            j.StartTime,
            rt.routeName,
            j.Referrer
        FROM _journeys j
        LEFT JOIN routes rt
            ON rt.RID = j.RouteID
        WHERE j.UserHash = ?
          AND j.RouteID <> -1
          AND EXISTS (
              SELECT 1
              FROM _responses r
              WHERE r.JourneyHash = j.JourneyHash
          )
        ORDER BY j.JID ASC
    ");
    $query->execute([$uHash]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* RETURN A LIST OF RESPONSES FOR A JOURNEY HASH
---------------------------------------------------------------------------- */
function responsesPerJourney(string $jHash): array {

    global $db;

    $query = $db->prepare("
        SELECT
            r.RID,
            r.NodeID,
            r.QuestionID,
            q.question,
            r.AnswerID,
            a.answer,
            r.StartTime,
            r.EndTime,
            TIMESTAMPDIFF(
                MICROSECOND,
                r.StartTime,
                r.EndTime
            ) / 1000000 AS responseTime,
            qaf.fitness,
            j.StartTime AS journeyStartTime,
            j.EndTime AS journeyEndTime,
            j.RouteID,
            rt.routeName
        FROM _responses r
        INNER JOIN _journeys j
            ON j.JourneyHash = r.JourneyHash
        LEFT JOIN routes rt
            ON rt.RID = j.RouteID
        LEFT JOIN q_a_fit qaf
            ON qaf.questionID = r.QuestionID
           AND qaf.answerID = r.AnswerID
        LEFT JOIN questions q
            ON q.QID = r.QuestionID
        LEFT JOIN answers a
            ON a.AID = r.AnswerID
        WHERE r.JourneyHash = ?
        ORDER BY r.RID ASC
    ");
    $query->execute([$jHash]);
    $responses = $query->fetchAll(PDO::FETCH_ASSOC);

    $previousEndTime = null;
    foreach ($responses as &$response) {
        $currentStart = !empty($response['StartTime'])
            ? DateTimeImmutable::createFromFormat(
                'Y-m-d H:i:s.v',
                $response['StartTime']
            )
            : false;
        $previousEnd = !empty($previousEndTime)
            ? DateTimeImmutable::createFromFormat(
                'Y-m-d H:i:s.v',
                $previousEndTime
            )
            : false;
        $response['timeSincePrevious'] =
            ($currentStart !== false && $previousEnd !== false)
                ? (int) round(
                    ($currentStart->format('U.u') -
                     $previousEnd->format('U.u')) * 1000
                )
                : null;
        $previousEndTime = $response['EndTime'];
    }
    unset($response);

    return $responses;
}

/* RETURN A LIST OF RESPONSES FOR SOLO QUESTIONS
---------------------------------------------------------------------------- */
function responsesForSoloQuestions(string $uHash): array {

    global $db;

    $query = $db->prepare("
        SELECT
            r.RID,
            r.QuestionID,
            q.question,
            r.AnswerID,
            a.answer,
            r.StartTime,
            r.EndTime,
            TIMESTAMPDIFF(
                MICROSECOND,
                r.StartTime,
                r.EndTime
            ) / 1000000 AS responseTime,
            qaf.fitness
        FROM _responses r
        INNER JOIN _journeys j
            ON j.JourneyHash = r.JourneyHash
        LEFT JOIN q_a_fit qaf
            ON qaf.questionID = r.QuestionID
           AND qaf.answerID = r.AnswerID
        LEFT JOIN questions q
            ON q.QID = r.QuestionID
        LEFT JOIN answers a
            ON a.AID = r.AnswerID
        WHERE j.UserHash = ?
          AND j.RouteID = -1
        ORDER BY r.RID ASC
    ");
    $query->execute([$uHash]);
    $responses = $query->fetchAll(PDO::FETCH_ASSOC);

    $previousEndTime = null;
    foreach ($responses as &$response) {
        $currentStart = !empty($response['StartTime'])
            ? DateTimeImmutable::createFromFormat(
                'Y-m-d H:i:s.v',
                $response['StartTime']
            )
            : false;
        $previousEnd = !empty($previousEndTime)
            ? DateTimeImmutable::createFromFormat(
                'Y-m-d H:i:s.v',
                $previousEndTime
            )
            : false;
        $response['timeSincePrevious'] =
            ($currentStart !== false && $previousEnd !== false)
                ? (int) round(
                    ($currentStart->format('U.u') -
                     $previousEnd->format('U.u')) * 1000
                )
                : null;
        $previousEndTime = $response['EndTime'];
    }
    unset($response);

    return $responses;
}
/* RETURN HH:MM:SS.MLS FOR $milliseconds
---------------------------------------------------------------------------- */
function formatMilliseconds(?int $milliseconds): ?string {
    if ($milliseconds === null) {
        return null;
    }

    $sign = $milliseconds < 0 ? '-' : '';
    $milliseconds = abs($milliseconds);

    return $sign . sprintf(
        '%02d:%02d:%02d.%03d',
        intdiv($milliseconds, 3600000),
        intdiv($milliseconds % 3600000, 60000),
        intdiv($milliseconds % 60000, 1000),
        $milliseconds % 1000
    );
}

/* CHECK RESPONSE: RETURN TRUE/FALSE AND TIME FOR A RESPONSE ID
---------------------------------------------------------------------------- */
// function checkResponse()

/* RETURN ROUTE ID FOR A JOURNEY HASH
---------------------------------------------------------------------------- */
function getRouteID(string $journeyHash): ?int {

    global $db;

    $query = $db->prepare("
        SELECT RouteID
        FROM _journeys
        WHERE JourneyHash = ?
        LIMIT 1
    ");
    $query->execute([$journeyHash]);
    $routeID = $query->fetchColumn();
    return $routeID !== false
        ? (int)$routeID
        : null;
}

/* CALCULATE JOURNEY SCORE
---------------------------------------------------------------------------- */
function journeyScore(string $journeyHash, int $nid): ?array {

    global $db;

    $nid = (int)$nid;
    $query = $db->prepare("
        SELECT
            r.RID,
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
        ORDER BY r.RID ASC
        LIMIT $nid
    ");
    $query->execute([
        $journeyHash
    ]);
    $responses = $query->fetchAll(PDO::FETCH_ASSOC);

    $count = 0;
    $totalScore = 0;
    $totalSpeed = 0;
    $totalFitness = 0;
    $totalResponseTime = 0;
    $correctAnswers = 0;

    foreach ($responses as $response) {

       if ($response['fitness'] === null) {
           continue;
       }
       $fitness = (float)$response['fitness'];
       $responseTime = (float)$response['responseTime'];
       // CONVERT RESPONSE TIME TO ABSTRACT SPEED SCORE
       $speed = 100 * exp(-$responseTime / 15);
       // FITNESS IS PRIMARY, SPEED SECONDARY
       $responseScore = $fitness + ($speed * 0.2);

       $totalScore += $responseScore;
       $totalSpeed += $speed;
       $totalFitness += $fitness;
       $totalResponseTime += $responseTime;
       $count++;
       if ($response['fitness'] === 100) {
         $correctAnswers++;
       }
   }
   if ($count === 0) {
       return null;
   }

   return [
       'score' => round($totalScore / $count, 1),
       'speed' => round($totalSpeed / $count, 1),
       'averageHits' => round($totalFitness / $count, 1),
       'averageTime' => round($totalResponseTime / $count, 2),
       'numQuestions' => $count,
       'correctAnswers' => $correctAnswers
   ];
}

/* RETURN ONE JOURNEY PER USER (HASH)
---------------------------------------------------------------------------- */
function journeyPerUser(array $journeys): array {

    $users = [];
    foreach ($journeys as $journey) {
        $userHash = $journey['UserHash'];

        if (!isset($users[$userHash])) {
            $users[$userHash] = $journey;
        }
    }
    return array_values($users);
}

/* RETURN A LIST OF JOURNEYS FOR A ROUTE ID
---------------------------------------------------------------------------- */
function journeysPerRoute(int $routeID): array {

    global $db;

    $query = $db->prepare("
        SELECT
            JID,
            JourneyHash,
            UserHash,
            RouteID,
            StartTime,
            Referrer
        FROM _journeys
        WHERE RouteID = ?
        ORDER BY StartTime DESC
    ");
    $query->execute([$routeID]);

    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* CREATE A GROUP OF JOURNEYS (SESSION) BY TIME FRAME
---------------------------------------------------------------------------- */
function journeysPerRouteByTime(int $routeID): array {

    global $db;

    $query = $db->prepare("
        SELECT
            JID,
            JourneyHash,
            UserHash,
            RouteID,
            StartTime,
            Referrer
        FROM _journeys
        WHERE RouteID = ?
          AND StartTime >= NOW() - INTERVAL 1 DAY
        ORDER BY StartTime DESC
    ");
    $query->execute([$routeID]);

    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* GET THE REFERRER FOR A JOURNEY
---------------------------------------------------------------------------- */
function referrerForJourney(string $journeyHash): ?string {

    global $db;

    $query = $db->prepare("
        SELECT Referrer
        FROM _journeys
        WHERE JourneyHash = ?
        LIMIT 1
    ");
    $query->execute([$journeyHash]);

    $referrer = $query->fetchColumn();

    return $referrer === false || $referrer === null
        ? null
        : (string)$referrer;
}

/* NORMALIZE REFERRER
---------------------------------------------------------------------------- */
function normalizeReferrer(string $referrer): string {
    $referrer = trim($referrer);
    // REMOVE PROTOCOL
    $referrer = preg_replace('#^https?://#i', '', $referrer);
    // REMOVE www.
    $referrer = preg_replace('#^www\.#i', '', $referrer);
    // REMOVE TRALING SLASH
    $referrer = rtrim($referrer, '/');

    return strtolower($referrer);
}

/* CREATE A GROUP OF JOURNEYS (SESSION) BY REFERRER
---------------------------------------------------------------------------- */
function journeysPerRouteByReferrer(int $routeID, string $referrer): array {

    global $db;

    $referrer = normalizeReferrer($referrer);

    $query = $db->prepare("
        SELECT
            JID,
            JourneyHash,
            UserHash,
            RouteID,
            StartTime,
            Referrer
        FROM _journeys
        WHERE RouteID = ?
          AND Referrer = ?
        ORDER BY StartTime DESC
    ");
    $query->execute([$routeID, $referrer]);

    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* CREATE A GROUP OF JOURNEYS (SESSION) BY TIME + REFERRER 
---------------------------------------------------------------------------- */
function journeysPerRouteByReferrerTime(int $routeID, string $referrer): array {

    global $db;

    $referrer = normalizeReferrer($referrer);

    $query = $db->prepare("
        SELECT
            JID,
            JourneyHash,
            UserHash,
            RouteID,
            StartTime,
            Referrer
        FROM _journeys
        WHERE RouteID = ?
          AND Referrer = ?
          AND StartTime >= NOW() - INTERVAL 1 DAY
        ORDER BY StartTime DESC
    ");
    $query->execute([$routeID, $referrer]);

    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* EXPORT SELECTED JOURNEYS AS CSV
---------------------------------------------------------------------------- */
function exportJourneysCSV(array $journeys): void {

    global $db;

    if (empty($journeys)) {
        exit('No journeys selected.');
    }
    // PREPARE CSV DOWNLOAD
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="journeys-export.csv"');
    $output = fopen('php://output', 'w');
    // UTF-8 BOM for Excel
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    // CSV HEADER
    fputcsv($output, [
        'JourneyHash',
        'UserHash',
        'RouteName',
        'JourneyStart',
        'JourneyEnd',
        'Referrer',
        'UTMParams',
        'ResponseID',
        'NodeID',
        'QuestionID',
        'Question',
        'AnswerID',
        'Answer',
        'ResponseStart',
        'ResponseEnd',
        'ResponseTime',
        'Fitness',
        'TimeSincePrevious'
    ], ';');
    // PREPARE JOURNEY QUERY ONCE
    $journeyQuery = $db->prepare("
        SELECT
            J.JourneyHash,
            J.UserHash,
            J.StartTime,
            J.EndTime,
            J.Referrer,
            J.UTMParams,
            R.RouteName
        FROM _journeys J
        LEFT JOIN routes R ON R.RID = J.RouteID
        WHERE J.JourneyHash = ?
        AND J.RouteID != -1
        AND EXISTS (
            SELECT 1
            FROM _responses RES
            WHERE RES.JourneyHash = J.JourneyHash
        )
    ");
    foreach ($journeys as $jHash) {
        $journeyQuery->execute([$jHash]);
        $journey = $journeyQuery->fetch(PDO::FETCH_ASSOC);

        if (!$journey) {
            continue;
        }
        // GET ALL RESPONSES FOR THIS JOURNEY
        $responses = responsesPerJourney($jHash);
        foreach ($responses as $response) {
            fputcsv($output, [
                $journey['JourneyHash'],
                $journey['UserHash'],
                $journey['RouteName'],
                $journey['StartTime'],
                $journey['EndTime'],
                $journey['Referrer'],
                $journey['UTMParams'],
                $response['RID'],
                $response['NodeID'],
                $response['QuestionID'],
                $response['question'],
                $response['AnswerID'],
                $response['answer'],
                $response['StartTime'],
                $response['EndTime'],
                $response['responseTime'],
                $response['fitness'],
                $response['timeSincePrevious']
            ], ';');

        }
    }
    fclose($output);
    exit;
}

/*
---------------------------------------------------------------------------- */
/* ========================================================================= */
