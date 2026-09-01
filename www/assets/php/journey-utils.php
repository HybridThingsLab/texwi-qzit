<?php

/* ========================================================================= */
/* JOURNEY UTILITIES
============================================================================ */
/*
---------------------------------------------------------------------------- */
function storeAnswer(PDO $db, int $nid, int $qid, int $aid): void {

    global $journey;

    $_SESSION[$journey]['nodes'][$nid]['qid'] = $qid;
    $_SESSION[$journey]['nodes'][$nid]['answer'] = $aid;
    $_SESSION[$journey]['nodes'][$nid]['EndTime'] = microtime(true);

    $startTime = $_SESSION[$journey]['nodes'][$nid]['StartTime'];
      $endTime = $_SESSION[$journey]['nodes'][$nid]['EndTime'];

    $startDateTime = DateTimeImmutable::createFromFormat(
        'U.u',
        sprintf('%.6F', $startTime)
    );
    $endDateTime = DateTimeImmutable::createFromFormat(
        'U.u',
        sprintf('%.6F', $endTime)
    );

    $query = $db->prepare("
        INSERT INTO responses
            (JourneyID, QuestionID, AnswerID, StartTime, EndTime)
        VALUES
            (?, ?, ?, ?, ?)
    ");
    $query->execute([
        $journey,
        $qid,
        $aid,
        $startDateTime->format('Y-m-d H:i:s.u'),
        $endDateTime->format('Y-m-d H:i:s.u')
    ]);
}
/*
---------------------------------------------------------------------------- */
function getStoredAnswer(int $nid): ?int {

    global $journey;
    return $_SESSION[$journey]['nodes'][$nid]['answer'] ?? null;
}
/*
---------------------------------------------------------------------------- */
function getStoredResponse(int $nid): ?array
{
    global $journey, $route, $db;
    $node = $route[$nid] ?? null;
    if (!$node || $node['isType'] !== 'question') {
        return null;
    }
    $query = $db->prepare("
        SELECT
            r.RID,
            r.JourneyID,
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
        WHERE r.JourneyID = ?
          AND r.QuestionID = ?
        ORDER BY r.RID DESC
        LIMIT 1
    ");
    $query->execute([
        $journey,
        $node['isID']
    ]);
    $response = $query->fetch(PDO::FETCH_ASSOC);

    return $response ?: null;
}
/*
---------------------------------------------------------------------------- */
/* ========================================================================= */
