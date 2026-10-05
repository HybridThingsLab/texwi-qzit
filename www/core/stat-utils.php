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
            CreatedAt
        FROM _users
        ORDER BY CreatedAt ASC
    ");
    $query->execute();
    return $query->fetchAll(PDO::FETCH_ASSOC);
}
/* RETURN A LIST OF JOURNEYS FOR A USER HASH
---------------------------------------------------------------------------- */
function journeysPerUser(string $uHash): array {

    global $db;

    $query = $db->prepare("
        SELECT
            JID,
            JourneyHash,
            UserHash,
            RouteID,
            Referrer
        FROM _journeys
        WHERE UserHash = ?
          AND RouteID <> 0
        ORDER BY JID DESC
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
        ORDER BY RID ASC
    ");
    $query->execute([$jHash]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* RETURN A LIST OF RESPONSES FOR SOLO QUESTIONS
---------------------------------------------------------------------------- */
function responsesForSoloQuestions(string $uHash): array {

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
        FROM _responses r
        INNER JOIN _journeys j
            ON j.JourneyHash = r.JourneyHash
        LEFT JOIN q_a_fit qaf
            ON qaf.questionID = r.QuestionID
           AND qaf.answerID = r.AnswerID
        WHERE j.UserHash = ?
          AND j.RouteID = 0
        ORDER BY r.RID ASC
    ");

    $query->execute([$uHash]);

    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* CHECK RESPONSE: RETURN TRUE/FALSE AND TIME FOR A RESPONSE ID
---------------------------------------------------------------------------- */
// function checkResponse()

/* CALCULATE JOURNEY SCORE
---------------------------------------------------------------------------- */
// function journeyScore()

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

/* CREATE A SESSION (GROUP OF JOURNEYS) BY TIME FRAME
---------------------------------------------------------------------------- */
// function sessionByTime()

/* CREATE A SESSION (GROUP OF JOURNEYS) BY REFERRER 
---------------------------------------------------------------------------- */
// function sessionByReferrer()

/* CREATE A SESSION (GROUP OF JOURNEYS) BY TIME + REFERRER 
---------------------------------------------------------------------------- */
// function sessionByTimeAndReferrer()

/*
---------------------------------------------------------------------------- */
/* ========================================================================= */
