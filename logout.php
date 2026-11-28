<?php
require_once __DIR__ . '/helpers.php';
// Clearing the session is enough: helpers.php removes the signed cookie at shutdown.
$_SESSION = [];
redirect('index.php');
