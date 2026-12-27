<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';

$token = iems_csrf_token();
if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
    throw new RuntimeException('CSRF token must be 32 random bytes represented as 64 hexadecimal characters.');
}
if (iems_escape('<script>alert("x")</script>') !== '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;') {
    throw new RuntimeException('HTML escaping contract failed.');
}

$_SESSION['email'] = 'administrator@example.invalid';
$_SESSION['user_id'] = 1;
$_SESSION['user_type'] = 'admin';
iems_require_admin();

echo "Import/Export security unit tests passed.\n";
