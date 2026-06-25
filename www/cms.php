<?php

/* ----------------------------------------------------------------------- - */
/* CONNECT TO DATABASE
---------------------------------------------------------------------------- */
require __DIR__ . '/../inc/database.php';

try {

    $dbconnection = "mysql:host=$dbhost;
                           port=$dbport;
                           dbname=$dbname;
                           charset=utf8mb4";
    $db = new PDO( $dbconnection,$dbuser,$dbpass,
                   [ PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, ]
                 );

} catch (PDOException $e) {

    die("Database connection failed: " . $e->getMessage());

}
/* ------------------------------------------------------------------------- */


$result = $db->query('SELECT 1')->fetchColumn();
if ($result == 1) { echo 'Database connection OK'; }
