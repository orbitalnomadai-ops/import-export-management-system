<?php
require_once __DIR__ . '/../includes/security.php';
$mode = $argv[1] ?? 'valid';
if ($mode === 'get') {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    iems_require_post();
    echo 'ERROR: GET was accepted by a POST-only route.';
    exit(1);
}
if ($mode === 'invalid') {
    $_POST['csrf_token'] = 'invalid-token';
    iems_verify_csrf();
    echo 'ERROR: invalid CSRF token was accepted.';
    exit(1);
}
if ($mode === 'forbidden') {
    $_SESSION['email'] = 'test@example.invalid';
$_SESSION['user_id'] = 1;
$_SESSION['user_type'] = 'employee';
    iems_require_admin();
    echo 'ERROR: insufficient role was accepted.';
    exit(1);
}
$token = iems_csrf_token();
if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
    fwrite(STDERR, "CSRF token format is invalid.\n");
    exit(1);
}
$_POST['csrf_token'] = $token;
iems_verify_csrf();
echo "CSRF token generation and acceptance passed.\n";
