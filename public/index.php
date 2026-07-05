<?php
require_once __DIR__ . '/../app/helpers/auth.php';

if (isAuthenticated()) {
    header('Location: dashboard.php');
    exit;
}

header('Location: login.php');
exit;
