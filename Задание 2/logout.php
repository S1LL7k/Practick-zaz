<?php require_once __DIR__.'/includes/Auth.php'; Auth::start(); session_destroy();
header('Location: index.php'); exit;
