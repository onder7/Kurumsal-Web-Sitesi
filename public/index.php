<?php
/**
 * Mikrop Bilgisayar - Public Front Controller
 */

// Boot application
$app = require dirname(__DIR__) . '/config/bootstrap.php';

// Run app
$app->run();
