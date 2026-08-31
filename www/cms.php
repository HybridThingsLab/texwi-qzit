<?php

if (session_status() === PHP_SESSION_NONE) { session_start(); }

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

/* ROUTE MANAGER
---------------------------------------------------------------------------- */
if (isset($_GET['rid']) && 
    $_GET['rid'] === 'manager') {

    require __DIR__ . '/assets/php/cms-routemanager.php';
    exit;
}

/* ROUTE EDITOR
---------------------------------------------------------------------------- */
if (($_SERVER['REQUEST_METHOD'] === 'POST'
    && (isset($_POST['action']))
    ) ||
    isset($_GET['rid'])) {

    require __DIR__ . '/assets/php/cms-routeeditor.php';
    exit;    
}

/* GLOSSAR CHECKER
---------------------------------------------------------------------------- */
if (isset($_GET['glossar'])) {

    require __DIR__ . '/assets/php/cms-glossar.php';
    exit;
}

/* ------------------------------------------------------------------------- */
