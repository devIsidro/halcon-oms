<?php
// dashboard.php — redirige al dashboard según el rol
require_once __DIR__ . '/config/auth.php';

requireLogin();
redirectByRole($_SESSION['user_rol']);
