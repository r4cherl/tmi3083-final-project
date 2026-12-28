<?php
ini_set('display_errors','0');
define('STAFF_API','admin');
require __DIR__.'/core.php';
requireAdmin();
require __DIR__.'/../staff/api.php';
