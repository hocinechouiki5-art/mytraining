<?php
require __DIR__ . '/../../src/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { check_csrf(); $_SESSION = []; session_destroy(); }
go('/admin/login.php');
