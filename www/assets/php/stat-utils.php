<?php

/* ========================================================================= */
/* STATISTIC UTILITIES
============================================================================ */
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
        FROM journeys
        WHERE UserHash = ?
        ORDER BY JID DESC
    ");
    $query->execute([$uHash]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/* RETURN A LIST OF RESPONSES FOR A JOURNEY HASH
---------------------------------------------------------------------------- */
// function responsesPerJourney()

/* CHECK RESPONSE: RETURN TRUE/FALSE AND TIME FOR A RESPONSE ID
---------------------------------------------------------------------------- */
// function checkResponse()

/* CALCULATE JOURNEY SCORE
---------------------------------------------------------------------------- */
// function journeyScore()

/* RETURN A LIST OF JOURNEYS FOR A ROUTE ID
---------------------------------------------------------------------------- */
// function journeysPerRoute()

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
