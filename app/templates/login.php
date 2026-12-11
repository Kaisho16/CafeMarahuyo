<?php
/** @var ?string $error @var ?string $notice @var string $username @var string $next */
use App\Csrf;
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · Cafe Marahuyo Inventory</title>
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<main class="auth">
    <div class="auth-card">
        <header class="auth-head">
            <h1 class="brand-title" aria-label="Cafe Marahuyo"><span class="brand-initial">C</span>afe <span class="brand-initial">M</span>arahuyo</h1>
            <p class="brand-sub">Inventory Management System</p>
        </header>

        <h2 class="auth-heading">Sign in</h2>
        <p class="auth-lead">Enter your username and password to continue.</p>

        <?php if ($notice): ?>
            <div class="notice"><?= icon('info') ?><span><?= e($notice) ?></span></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="notice red" role="alert"><?= icon('circle-alert') ?><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <form method="post" action="/login.php" novalidate>
            <input type="hidden" name="csrf" value="<?= e(Csrf::token()) ?>">
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="input" value="<?= e($username) ?>"
                       autocomplete="username" autocapitalize="none" spellcheck="false" required <?= $username === '' ? 'autofocus' : '' ?>>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" class="input" autocomplete="current-password" required <?= $username !== '' ? 'autofocus' : '' ?>>
                    <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password"><?= icon('eye', 'icon-sm') ?></button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block auth-submit">Sign in</button>
        </form>

        <p class="auth-help">Forgot your password? Ask your administrator.</p>
    </div>
</main>
<script src="<?= e(asset('js/login.js')) ?>"></script>
</body>
</html>
