<?php

if (session_status() === PHP_SESSION_NONE) { session_start(); }

/* ========================================================================= */
/* CONNECT TO DATABASE
============================================================================ */
require __DIR__ . '/assets/php/db.php';
/* ========================================================================= */
/* INCLUDE STATISTIC UTILITIES
============================================================================ */
require __DIR__ . '/assets/php/stat-utils.php';

/* ========================================================================= */
/* DECIDE + DO WHAT TO DO
============================================================================ */

/* PRINT A LIST OF JOURNEYS PER USER HASH
---------------------------------------------------------------------------- */
if (isset($_GET['uhash']) &&
    preg_match('/^[a-f0-9]{32}$/i',$_GET['uhash']) ) {

    echo 'PRINT A LIST OF JOURNEYS PER USER HASH';
    exit;
}

/* PRINT A LIST OF RESPONSES PER JOURNEY
---------------------------------------------------------------------------- */
if (isset($_GET['jhash']) &&
    preg_match('/^[a-f0-9]{32}$/i',$_GET['jhash']) ) {

    echo 'PRINT A LIST OF RESPONSES PER JOURNEY';
    exit;
}


/* ------------------------------------------------------------------------- */
