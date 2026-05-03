<?php
require_once __DIR__ . '/config.php';

Session::destroy();
header('Location: index.php');
exit;
