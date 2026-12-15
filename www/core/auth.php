<?php

$passwordFile = __DIR__ . '/../../inc/backend.htpasswd';

/* HANDLE LOGOUT
---------------------------------------------------------------------------- */
if (isset($_GET['logout'])) {
    $_SESSION = [];
    // RREMOVE THE SESSION COOKIE
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
    header('Location: /');
    exit;
}

/* ALREADY AUTHENTICATED
---------------------------------------------------------------------------- */
if (($_SESSION['authenticated'] ?? false) === true) {
    return;
}

/* HANDLE LOGIN 
---------------------------------------------------------------------------- */
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    if (is_string($username) && is_string($password)) {
        if (is_readable($passwordFile)) {
            $lines = file(
                $passwordFile,
                FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES
            );
            foreach ($lines ?: [] as $line) {
                $parts = explode(':', $line, 2);
                if (count($parts) !== 2) {
                    continue;
                }
                [$storedUser, $storedHash] = $parts;
                if (
                    hash_equals($storedUser, $username)
                    && password_verify($password, $storedHash)
                ) {
                    session_regenerate_id(true);

                    $_SESSION['authenticated'] = true;
                    $_SESSION['username'] = $username;
                    // CLEAR USER HASH
                    unset($_SESSION['UserHash']);

                    $redirect = $_SERVER['REQUEST_URI'] ?? '/';
                    // ONLY ALLOW RELATIVE URLS TO PREVENT OPEN REDIRECT
                    if (!is_string($redirect) ||
                        $redirect === '' ||
                        $redirect[0] !== '/' ||
                        str_starts_with($redirect, '//') ||
                        str_contains($redirect, "\r") ||
                        str_contains($redirect, "\n")
                    ) {
                        $redirect = '/';
                    }
                    header('Location: ' . $redirect);
                    exit;
                }
            }
        }
        $error = 'Nutzer:in oder Passwort ungültig';
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/css/base.css" />
    <link rel="stylesheet" href="/assets/css/cms.css" />
</head>
<body class="auth">
    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <form method="post">
        <div>
            <label for="username">Nutzer:in</label>
            <input
                type="text"
                id="username"
                name="username"
                autocomplete="username"
                required
            >
        </div>
        <div>
            <label for="password">Passwort</label>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
            >
        </div>
        <button type="submit">Einloggen</button>
    </form>
<?php include __DIR__ . '/cms-footer.php'; ?>
</body>
</html>
<?php exit; ?>
