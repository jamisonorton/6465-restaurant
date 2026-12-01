<?php
require_once __DIR__ . '/../includes/auth.php';

startSecureSession();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Logout must be submitted using POST.');
}

verifyCsrfToken($_POST);
logoutSession();

header('Location: /security/login.php?logged_out=1', true, 303);
exit;
