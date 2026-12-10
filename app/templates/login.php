<?php
/** @var ?string $error @var ?string $notice @var string $username @var string $next @var bool $showDemoAccounts */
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
<div class="auth">
    <aside class="auth-aside">
        <div class="auth-brand">
            <span class="rail-logo"><?= icon('coffee') ?></span>
            <span>Cafe Marahuyo · Inventory</span>
        </div>
        <div>
            <div class="auth-logo-card"><img src="<?= e(asset('img/logo-wordmark.png')) ?>" alt="Cafe Marahuyo — Flavors of Comfort" width="560" height="289"></div>
            <h2 style="margin-top:36px">Know what is on the shelf before you run out.</h2>
            <ul class="auth-points">
                <li><?= icon('circle-check') ?> Live stock levels with reorder alerts</li>
                <li><?= icon('circle-check') ?> Batch expiry tracking, first expired first out</li>
                <li><?= icon('circle-check') ?> Usage, delivery and waste trends at a glance</li>
            </ul>
        </div>
        <p style="color:#a1a1aa;font-size:12.5px">Runs on your own computer · PHP · SQL Server</p>
    </aside>

    <main class="auth-main">
        <div class="auth-card">
            <h1>Sign in</h1>
            <p class="lead">Use the account given to you by the café administrator.</p>

            <?php if ($notice): ?>
                <div class="notice" style="margin-bottom:16px"><?= icon('info') ?><span><?= e($notice) ?></span></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="notice red" role="alert" style="margin-bottom:16px"><?= icon('circle-alert') ?><span><?= e($error) ?></span></div>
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
                <button type="submit" class="btn btn-primary btn-block" style="height:42px">Sign in</button>
            </form>

            <?php if ($showDemoAccounts): ?>
                <div class="demo-logins">
                    <strong>Demo accounts</strong>
                    <div><button type="button" data-fill="admin" data-pass="Admin@2026">admin</button> · <code>Admin@2026</code> — Administrator</div>
                    <div><button type="button" data-fill="manager" data-pass="Manager@2026">manager</button> · <code>Manager@2026</code> — Inventory manager</div>
                    <div><button type="button" data-fill="staff" data-pass="Staff@2026">staff</button> · <code>Staff@2026</code> — Staff</div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>
<script src="<?= e(asset('js/login.js')) ?>"></script>
</body>
</html>
