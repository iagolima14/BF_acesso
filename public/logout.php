<?php
require_once __DIR__ . '/../config/config.php';
use App\Auth;
Auth::logout();
header('Location: login.php');
exit;
