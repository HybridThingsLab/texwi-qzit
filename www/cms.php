<?php

/* ========================================================================= */
/* CONNECT TO DATABASE
============================================================================ */
require __DIR__ . '/assets/php/db.php';

/* ========================================================================= */
/* DECIDE + DO WHAT TO DO
============================================================================ */

/* LIST ALL QUESTIONS
---------------------------------------------------------------------------- */
if (isset($_GET['qid']) && 
    $_GET['qid'] === 'all') {

    require __DIR__ . '/assets/php/cms-lsq.php';
    exit;
}

/* Q/A BACKEND
---------------------------------------------------------------------------- */
if (($_SERVER['REQUEST_METHOD'] === 'POST' &&
    (isset($_POST['create_question']) ||
     isset($_POST['question']) ||
     isset($_POST['create_factsheet']))
    ) ||
    isset($_GET['qid'])) {

    require __DIR__ . '/assets/php/cms-qa.php';
    exit;    
}

/* ROUTE BACKEND
---------------------------------------------------------------------------- */
if (($_SERVER['REQUEST_METHOD'] === 'POST' &&
    (isset($_POST['add_node']) ||
     isset($_POST['rm_node']))
    ) ||
    isset($_GET['rid'])) {

    require __DIR__ . '/assets/php/cms-routes.php';
    exit;    
} /*
---------------------------------------------------------------------------- */

