<?php
/** @var string|null $error */
/** @var bool $passwordConfigured */
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GSG Flight Desk | Operator</title>
    <style>
        :root { color-scheme: dark; font-family: "Bahnschrift", "Segoe UI", sans-serif; color: #eef0e7; background: #10191e; }
        * { box-sizing: border-box; }
        body { display: grid; min-height: 100vh; margin: 0; place-items: center; padding: 22px; background-image: linear-gradient(rgba(141,174,170,.05) 1px, transparent 1px), linear-gradient(90deg, rgba(141,174,170,.05) 1px, transparent 1px); background-size: 32px 32px; }
        main { width: min(100%, 430px); padding: 30px; border: 1px solid #34434a; border-top: 3px solid #d7ee83; background: #19252b; }
        .mark { color: #d7ee83; font-size: .8rem; font-weight: 800; }
        h1 { margin: 34px 0 8px; font-size: 2rem; }
        p { color: #a3b2ac; line-height: 1.55; }
        label { display: block; margin: 24px 0 7px; color: #c8d3cd; font-size: .85rem; font-weight: 700; }
        input, button { width: 100%; min-height: 46px; padding: 10px 12px; border: 1px solid #485b62; border-radius: 2px; font: inherit; }
        input { background: #111a1f; color: #eef0e7; }
        button { margin-top: 15px; border-color: #d7ee83; background: #d7ee83; color: #1c2822; font-weight: 800; cursor: pointer; }
        .error { padding: 10px; border-left: 2px solid #f0ad6c; background: rgba(240,173,108,.09); color: #f0c196; }
        @media (max-width: 480px) { main { padding: 23px; } }
    </style>
</head>
<body>
<main>
    <span class="mark">GSG / FLIGHT DESK</span>
    <h1>Akses operator</h1>
    <p>Masuk untuk mengelola armada dan jadwal penerbangan.</p>
    <?php if (! $passwordConfigured): ?>
        <p class="error">Atur APP_ADMIN_PASSWORD minimal 16 karakter pada environment server.</p>
    <?php elseif (is_string($error) && $error !== ''): ?>
        <p class="error" role="alert"><?= esc($error) ?></p>
    <?php endif ?>
    <form method="post" action="<?= esc(site_url('login'), 'attr') ?>">
        <?= csrf_field() ?>
        <label for="password">Kata sandi operator</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button type="submit">Masuk ke GSG</button>
    </form>
</main>
</body>
</html>