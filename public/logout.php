<?php
require_once dirname(__DIR__) . '/bootstrap.php';
Auth::logout();
header('Location: ' . BASE_URL . '/login.php');
exit;
