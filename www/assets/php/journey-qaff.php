<?php

/* ========================================================================= */
/* LOAD DATA (PER QID)
============================================================================ */

function loadQuestion(PDO $db, int $qid): array
{
    /* QUESTION ------------------------------------------------------------ */
    $query = $db->prepare("
        SELECT QID, question
        FROM questions
        WHERE QID = ?
    ");
    $query->execute([$qid]);
    $question = $query->fetch(PDO::FETCH_ASSOC);

    /* ANSWERS ------------------------------------------------------------- */
    $query = $db->prepare("
        SELECT a.AID, a.answer, qaf.fitness
        FROM q_a_fit qaf
        JOIN answers a ON a.AID = qaf.answerID
        WHERE qaf.questionID = ?
        ORDER BY qaf.fitness DESC
    ");
    $query->execute([$qid]);
    $answers = $query->fetchAll(PDO::FETCH_ASSOC);

    /* AVAILABLE ANSWERS --------------------------------------------------- */
    $query = $db->prepare("
        SELECT a.AID, a.answer
        FROM answers a
        WHERE a.AID NOT IN (
            SELECT answerID
            FROM q_a_fit
            WHERE questionID = ?
        )
        ORDER BY a.answer
    ");
    $query->execute([$qid]);
    $allAnswers = $query->fetchAll(PDO::FETCH_ASSOC);

    /* FACTSHEET ----------------------------------------------------------- */
    $query = $db->prepare("
        SELECT f.FID, f.factsheet
        FROM question_factsheet qf
        JOIN factsheets f ON f.FID = qf.factsheetID
        WHERE qf.questionID = ?
        LIMIT 1
    ");
    $query->execute([$qid]);
    $factsheet = $query->fetch(PDO::FETCH_ASSOC);

    return [
        'question'      => $question,
        'answers'       => $answers,
        'allAnswers'    => $allAnswers,
        'factsheet'     => $factsheet,
    ];
}

/* ========================================================================= */
