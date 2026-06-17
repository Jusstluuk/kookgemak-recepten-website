<?php
session_start();
require 'db_login.php';

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($id, $hashed_password, $role);

    if ($stmt->num_rows > 0) {
        $stmt->fetch();
        if (password_verify($password, $hashed_password)) {
            $_SESSION['user_id']  = $id;
            $_SESSION['username'] = $username;
            $_SESSION['role']     = $role;
            header("Location: " . ($role === 'admin' ? "admin.php" : "index.php"));
            exit();
        } else {
            $message     = "Onjuist wachtwoord. Probeer het opnieuw.";
            $messageType = "error";
        }
    } else {
        $message     = "Geen account gevonden met deze gebruikersnaam.";
        $messageType = "error";
    }
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="nl" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inloggen — Kookgemak</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

  <style>
    /* ═══════════════════════════ TOKENS ═══════════════════════════ */
    :root {
      --cream:   #fdf6ee;
      --warm:    #f5ebe0;
      --accent:  #c94f1e;
      --accent2: #e07b39;
      --text:    #1a1208;
      --muted:   #7a6a58;
      --card:    #ffffff;
      --border:  #e8ddd0;
      --nav-bg:  rgba(253,246,238,0.92);
      --shadow:  0 8px 40px rgba(26,18,8,0.12);
      --r:       16px;
    }
    [data-theme="dark"] {
      --cream:   #110e09;
      --warm:    #1c1610;
      --accent:  #e06030;
      --accent2: #d48040;
      --text:    #f0e8dc;
      --muted:   #9c8e7e;
      --card:    #1e1912;
      --border:  #2e2820;
      --nav-bg:  rgba(17,14,9,0.94);
      --shadow:  0 8px 40px rgba(0,0,0,0.5);
    }

    /* ═══════════════════════════ RESET ═══════════════════════════ */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--cream);
      color: var(--text);
      min-height: 100vh;
      transition: background .35s, color .35s;
      overflow-x: hidden;
    }

    /* ═══════════════════════════ NAV ═══════════════════════════ */
    nav {
      position: fixed; top: 0; left: 0; right: 0; z-index: 100;
      background: var(--nav-bg);
      backdrop-filter: blur(14px);
      border-bottom: 1px solid var(--border);
      transition: background .35s, border-color .35s;
    }
    .nav-inner {
      max-width: 1200px; margin: 0 auto;
      display: flex; align-items: center; justify-content: space-between;
      padding: 0 24px; height: 68px;
    }
    .nav-logo {
      display: flex; align-items: center; gap: 10px;
      font-family: 'Playfair Display', serif;
      font-size: 1.4rem; font-weight: 900;
      color: var(--accent); text-decoration: none;
    }
    .nav-logo svg { width: 28px; height: 28px; }
    .theme-toggle {
      width: 40px; height: 40px; border-radius: 50%;
      border: 1.5px solid var(--border);
      background: var(--card); cursor: pointer;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem;
      transition: background .25s, border-color .25s, transform .2s;
    }
    .theme-toggle:hover { transform: rotate(20deg); }

    /* ═══════════════════════════ PAGE LAYOUT ═══════════════════════════ */
    .page {
      min-height: 100vh;
      display: grid;
      grid-template-columns: 1fr 1fr;
    }

    /* ── Left panel: decorative ── */
    .panel-left {
      position: relative;
      background: var(--accent);
      overflow: hidden;
      display: flex; flex-direction: column;
      justify-content: flex-end;
      padding: 60px 56px;
      min-height: 100vh;
    }
    .panel-left-bg {
      position: absolute; inset: 0; z-index: 0;
      background:
        radial-gradient(circle at 20% 30%, rgba(255,255,255,.15) 0%, transparent 50%),
        radial-gradient(circle at 80% 80%, rgba(0,0,0,.2) 0%, transparent 50%);
    }
    .panel-left-img {
      position: absolute; inset: 0; z-index: 0;
      background-image: url('https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=900&q=80');
      background-size: cover; background-position: center;
      opacity: .35;
      transition: opacity .35s;
    }
    [data-theme="dark"] .panel-left-img { opacity: .2; }

    /* Floating recipe cards decoration */
    .deco-cards {
      position: absolute; top: 100px; left: 40px; right: 40px; z-index: 1;
      display: flex; flex-direction: column; gap: 14px;
    }
    .deco-card {
      background: rgba(255,255,255,.15);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255,255,255,.25);
      border-radius: 14px;
      padding: 16px 20px;
      display: flex; align-items: center; gap: 14px;
      color: #fff;
      animation: floatCard 4s ease-in-out infinite;
    }
    .deco-card:nth-child(2) { animation-delay: .8s; margin-left: 28px; }
    .deco-card:nth-child(3) { animation-delay: 1.6s; margin-left: 14px; }
    @keyframes floatCard {
      0%, 100% { transform: translateY(0); }
      50%       { transform: translateY(-6px); }
    }
    .deco-card-icon {
      width: 42px; height: 42px; border-radius: 10px;
      background: rgba(255,255,255,.2);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.3rem; flex-shrink: 0;
    }
    .deco-card-text { flex: 1; }
    .deco-card-title { font-weight: 600; font-size: .9rem; margin-bottom: 2px; }
    .deco-card-sub   { font-size: .75rem; opacity: .75; }
    .deco-card-badge {
      background: rgba(255,255,255,.25);
      padding: 4px 10px; border-radius: 999px;
      font-size: .72rem; font-weight: 600; letter-spacing: .4px;
    }

    /* Panel left bottom copy */
    .panel-left-copy { position: relative; z-index: 2; }
    .panel-tagline {
      font-family: 'Playfair Display', serif;
      font-size: clamp(1.8rem, 3vw, 2.6rem);
      font-weight: 900; line-height: 1.1;
      color: #fff; margin-bottom: 14px;
      letter-spacing: -1px;
    }
    .panel-tagline em { font-style: italic; opacity: .85; display: block; }
    .panel-sub {
      font-size: .95rem; color: rgba(255,255,255,.75);
      line-height: 1.7; max-width: 340px; font-weight: 300;
    }
    .panel-dots {
      display: flex; gap: 6px; margin-top: 24px;
    }
    .panel-dots span {
      width: 8px; height: 8px; border-radius: 50%;
      background: rgba(255,255,255,.4);
    }
    .panel-dots span:first-child { background: #fff; width: 24px; border-radius: 4px; }

    /* ── Right panel: form ── */
    .panel-right {
      display: flex; flex-direction: column;
      justify-content: center; align-items: center;
      padding: 100px 48px 60px;
      background: var(--cream);
      transition: background .35s;
    }
    .form-wrap {
      width: 100%; max-width: 400px;
      animation: fadeUp .6s ease both;
    }
    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(20px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    /* Form header */
    .form-eyebrow {
      display: inline-flex; align-items: center; gap: 7px;
      background: var(--warm); border: 1px solid var(--border);
      padding: 5px 14px; border-radius: 999px;
      font-size: .75rem; font-weight: 500; letter-spacing: .8px;
      text-transform: uppercase; color: var(--muted);
      margin-bottom: 18px;
    }
    .form-eyebrow span { width: 5px; height: 5px; border-radius: 50%; background: var(--accent); }
    .form-title {
      font-family: 'Playfair Display', serif;
      font-size: 2.2rem; font-weight: 900;
      letter-spacing: -1px; line-height: 1.1;
      color: var(--text); margin-bottom: 6px;
    }
    .form-title em { font-style: italic; color: var(--accent); }
    .form-subtitle {
      font-size: .92rem; color: var(--muted); font-weight: 300;
      line-height: 1.6; margin-bottom: 36px;
    }

    /* Message */
    .msg {
      display: flex; align-items: flex-start; gap: 10px;
      padding: 14px 16px; border-radius: 10px;
      font-size: .88rem; font-weight: 500; margin-bottom: 22px;
      animation: fadeUp .4s ease both;
    }
    .msg.error {
      background: rgba(201,79,30,.1); border: 1px solid rgba(201,79,30,.3);
      color: var(--accent);
    }
    .msg.success {
      background: rgba(34,139,34,.1); border: 1px solid rgba(34,139,34,.3);
      color: #228b22;
    }
    .msg-icon { font-size: 1.1rem; flex-shrink: 0; margin-top: 1px; }

    /* Fields */
    .field { margin-bottom: 18px; }
    .field label {
      display: block; font-size: .82rem; font-weight: 500;
      letter-spacing: .3px; color: var(--muted);
      margin-bottom: 7px;
      text-transform: uppercase;
    }
    .field-inner {
      position: relative;
    }
    .field-icon {
      position: absolute; left: 14px; top: 50%;
      transform: translateY(-50%);
      font-size: 1rem; pointer-events: none;
      opacity: .5;
    }
    .field input {
      width: 100%;
      padding: 13px 14px 13px 42px;
      border: 1.5px solid var(--border);
      border-radius: 12px;
      background: var(--card);
      color: var(--text);
      font-family: 'DM Sans', sans-serif;
      font-size: .95rem;
      transition: border-color .2s, box-shadow .2s, background .35s;
      outline: none;
    }
    .field input:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(201,79,30,.12);
    }
    .field input::placeholder { color: var(--muted); opacity: .6; }

    /* Password toggle */
    .pw-toggle {
      position: absolute; right: 14px; top: 50%;
      transform: translateY(-50%);
      background: none; border: none; cursor: pointer;
      font-size: .95rem; opacity: .5; padding: 4px;
      transition: opacity .2s;
    }
    .pw-toggle:hover { opacity: 1; }

    /* Remember + forgot row */
    .form-row-options {
      display: flex; justify-content: space-between; align-items: center;
      margin-bottom: 24px;
    }
    .checkbox-label {
      display: flex; align-items: center; gap: 8px;
      font-size: .86rem; color: var(--muted); cursor: pointer;
    }
    .checkbox-label input[type="checkbox"] {
      accent-color: var(--accent);
      width: 15px; height: 15px;
    }
    .forgot-link {
      font-size: .86rem; color: var(--accent); font-weight: 500;
      text-decoration: none; transition: color .2s;
    }
    .forgot-link:hover { color: var(--accent2); text-decoration: underline; }

    /* Submit */
    .btn-submit {
      width: 100%;
      padding: 14px;
      background: var(--accent); color: #fff;
      font-family: 'DM Sans', sans-serif;
      font-size: 1rem; font-weight: 500;
      border: none; border-radius: 12px; cursor: pointer;
      box-shadow: 0 4px 20px rgba(201,79,30,.35);
      transition: background .2s, transform .15s, box-shadow .2s;
      position: relative; overflow: hidden;
    }
    .btn-submit:hover {
      background: var(--accent2);
      transform: translateY(-1px);
      box-shadow: 0 8px 28px rgba(201,79,30,.45);
    }
    .btn-submit:active { transform: translateY(0); }

    /* Loading ripple on submit */
    .btn-submit.loading { pointer-events: none; }
    .btn-submit.loading::after {
      content: '';
      position: absolute; inset: 0;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,.2), transparent);
      animation: shimmer 1.2s infinite;
    }
    @keyframes shimmer {
      from { transform: translateX(-100%); }
      to   { transform: translateX(100%); }
    }

    /* Divider */
    .or-divider {
      display: flex; align-items: center; gap: 12px;
      margin: 28px 0; color: var(--muted); font-size: .82rem;
    }
    .or-divider::before, .or-divider::after {
      content: ''; flex: 1;
      height: 1px; background: var(--border);
    }

    /* Register link */
    .register-cta {
      text-align: center;
      font-size: .9rem; color: var(--muted);
    }
    .register-cta a {
      color: var(--accent); font-weight: 600;
      text-decoration: none; transition: color .2s;
    }
    .register-cta a:hover { color: var(--accent2); text-decoration: underline; }

    /* Trust badges */
    .trust-badges {
      display: flex; justify-content: center; gap: 20px;
      margin-top: 32px; padding-top: 24px;
      border-top: 1px solid var(--border);
    }
    .trust-item {
      display: flex; flex-direction: column; align-items: center; gap: 4px;
      font-size: .73rem; color: var(--muted); text-align: center;
    }
    .trust-item span:first-child { font-size: 1.3rem; }

    /* ═══════════════════════════ RESPONSIVE ═══════════════════════════ */
    @media (max-width: 820px) {
      .page { grid-template-columns: 1fr; }
      .panel-left { display: none; }
      .panel-right { padding: 100px 24px 60px; }
    }
  </style>
</head>
<body>

<!-- NAV -->
<nav>
  <div class="nav-inner">
    <a href="index.php" class="nav-logo">
      <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="14" cy="18" r="10" stroke="currentColor" stroke-width="2" fill="none"/>
        <path d="M24 18h6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        <path d="M14 4 C10 4, 7 7, 14 10 C21 7, 18 4, 14 4Z" fill="currentColor" opacity=".7"/>
      </svg>
      Kookgemak
    </a>
    <button class="theme-toggle" id="themeToggle" aria-label="Toggle dark mode">🌙</button>
  </div>
</nav>

<!-- PAGE GRID -->
<div class="page">

  <!-- ══ LEFT PANEL ══ -->
  <div class="panel-left">
    <div class="panel-left-bg"></div>
    <div class="panel-left-img"></div>

    <!-- Floating decoration cards -->
    <div class="deco-cards">
      <div class="deco-card">
        <div class="deco-card-icon">🍝</div>
        <div class="deco-card-text">
          <div class="deco-card-title">Pasta Carbonara</div>
          <div class="deco-card-sub">Hoofdgerecht · Italiaans</div>
        </div>
        <div class="deco-card-badge">25 min</div>
      </div>
      <div class="deco-card">
        <div class="deco-card-icon">🥗</div>
        <div class="deco-card-text">
          <div class="deco-card-title">Griekse Salade</div>
          <div class="deco-card-sub">Lunch · Grieks</div>
        </div>
        <div class="deco-card-badge">10 min</div>
      </div>
      <div class="deco-card">
        <div class="deco-card-icon">🍲</div>
        <div class="deco-card-text">
          <div class="deco-card-title">Stamppot Boerenkool</div>
          <div class="deco-card-sub">Hoofdgerecht · Nederlands</div>
        </div>
        <div class="deco-card-badge">45 min</div>
      </div>
    </div>

    <!-- Bottom copy -->
    <div class="panel-left-copy">
      <h2 class="panel-tagline">
        Jouw recepten,<br>
        <em>altijd bij de hand</em>
      </h2>
      <p class="panel-sub">
        Log in en ontdek honderden recepten voor elke gelegenheid. 
        Sla je favorieten op en kook elke dag iets lekkers.
      </p>
      <div class="panel-dots">
        <span></span><span></span><span></span>
      </div>
    </div>
  </div>

  <!-- ══ RIGHT PANEL (FORM) ══ -->
  <div class="panel-right">
    <div class="form-wrap">

      <div class="form-eyebrow">
        <span></span>
        Welkom terug
      </div>

      <h1 class="form-title">
        Inloggen bij<br><em>Kookgemak</em>
      </h1>
      <p class="form-subtitle">
        Vul je gegevens in om verder te gaan met koken.
      </p>

      <!-- Error / success message -->
      <?php if ($message): ?>
      <div class="msg <?= $messageType ?>">
        <span class="msg-icon"><?= $messageType === 'error' ? '⚠️' : '✅' ?></span>
        <span><?= htmlspecialchars($message) ?></span>
      </div>
      <?php endif; ?>

      <!-- Login form -->
      <form method="POST" action="" id="loginForm" novalidate>

        <div class="field">
          <label for="username">Gebruikersnaam</label>
          <div class="field-inner">
            <span class="field-icon">👤</span>
            <input
              type="text"
              id="username"
              name="username"
              placeholder="Jouw gebruikersnaam"
              value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
              autocomplete="username"
              required
            >
          </div>
        </div>

        <div class="field">
          <label for="password">Wachtwoord</label>
          <div class="field-inner">
            <span class="field-icon">🔒</span>
            <input
              type="password"
              id="password"
              name="password"
              placeholder="Jouw wachtwoord"
              autocomplete="current-password"
              required
            >
            <button type="button" class="pw-toggle" id="pwToggle" aria-label="Toon wachtwoord">👁</button>
          </div>
        </div>

        <div class="form-row-options">
          <label class="checkbox-label">
            <input type="checkbox" name="remember"> Onthoud mij
          </label>
          <a href="#" class="forgot-link">Wachtwoord vergeten?</a>
        </div>

        <button type="submit" class="btn-submit" id="submitBtn">
          Inloggen →
        </button>

      </form>

      <div class="or-divider">of</div>

      <p class="register-cta">
        Nog geen account?
        <a href="register.php">Gratis registreren</a>
      </p>

      <!-- Trust badges -->
      <div class="trust-badges">
        <div class="trust-item">
          <span>🔐</span>
          <span>Veilig & versleuteld</span>
        </div>
        <div class="trust-item">
          <span>🍽️</span>
          <span><?= isset($recipeCount) ? $recipeCount : '100+' ?> recepten</span>
        </div>
        <div class="trust-item">
          <span>⚡</span>
          <span>Altijd gratis</span>
        </div>
      </div>

    </div>
  </div>

</div><!-- end .page -->

<script>
  // ── Dark mode ──
  const html   = document.documentElement;
  const toggle = document.getElementById('themeToggle');
  const apply  = t => {
    html.setAttribute('data-theme', t);
    toggle.textContent = t === 'dark' ? '☀️' : '🌙';
    localStorage.setItem('kookgemak-theme', t);
  };
  const saved = localStorage.getItem('kookgemak-theme');
  if (saved) apply(saved);
  else if (window.matchMedia('(prefers-color-scheme: dark)').matches) apply('dark');
  toggle.addEventListener('click', () =>
    apply(html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark')
  );

  // ── Password show/hide ──
  const pwInput  = document.getElementById('password');
  const pwToggle = document.getElementById('pwToggle');
  pwToggle.addEventListener('click', () => {
    const show = pwInput.type === 'password';
    pwInput.type     = show ? 'text' : 'password';
    pwToggle.textContent = show ? '🙈' : '👁';
  });

  // ── Submit loading state ──
  document.getElementById('loginForm').addEventListener('submit', function () {
    const btn = document.getElementById('submitBtn');
    btn.classList.add('loading');
    btn.textContent = 'Bezig met inloggen…';
  });
</script>

</body>
</html>