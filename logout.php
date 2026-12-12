<?php
require __DIR__ . '/app/helpers.php';
$_SESSION = []; session_destroy(); redirect('login.php');
