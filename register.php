<?php
session_start();

// Al ingelogd? Stuur door naar home
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require 'db_login.php';

$message     = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm_password'] ?? '');

    if (strlen($username) < 3) {
        $message     = "Gebruikersnaam moet minimaal 3 tekens zijn.";
        $messageType = "error";
    } elseif (strlen($password) < 6) {
        $message     = "Wachtwoord moet minimaal 6 tekens zijn.";
        $messageType = "error";
    } elseif ($password !== $confirm) {
        $message     = "Wachtwoorden komen niet overeen.";
        $messageType = "error";
    } else {
        // Controleer of gebruikersnaam al bestaat
        $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message     = "Deze gebruikersnaam is al in gebruik.";
            $messageType = "error";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'user')");
            $ins->bind_param("ss", $username, $hash);

            if ($ins->execute()) {
                $_SESSION['user_id']  = $conn->insert_id;
                $_SESSION['username'] = $username;
                $_SESSION['role']     = 'user';
                $ins->close();
                $check->close();
                $conn->close();
                header("Location: index.php");
                exit();
            } else {
                $message     = "Er is iets misgegaan. Probeer het opnieuw.";
                $messageType = "error";
            }
            $ins->close();
        }
        $check->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="nl" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registreren — Kookgemak</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

  <style>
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

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--cream); color: var(--text);
      min-height: 100vh; display: flex; flex-direction: column;
      transition: background .35s, color .35s;
    }
    a { color: inherit; text-decoration: none; }

    /* NAV */
    nav {
      position: sticky; top: 0; z-index: 100;
      background: var(--nav-bg); backdrop-filter: blur(14px);
      border-bottom: 1px solid var(--border);
      transition: background .35s, border-color .35s;
    }
    .nav-inner {
      max-width: 1200px; margin: 0 auto;
      display: flex; align-items: center; justify-content: space-between;
      padding: 0 28px; height: 68px;
    }
    .nav-logo {
      display: flex; align-items: center; gap: 10px;
      font-family: 'Playfair Display', serif;
      font-size: 1.4rem; font-weight: 900; color: var(--accent);
    }
    .nav-logo svg { width: 28px; height: 28px; }
    .nav-right { display: flex; align-items: center; gap: 12px; }
    .btn-nav {
      padding: 8px 20px; border-radius: 999px;
      background: var(--accent); color: #fff;
      font-size: .85rem; font-weight: 500;
      border: none; cursor: pointer;
      transition: background .2s, transform .15s;
    }
    .btn-nav:hover { background: var(--accent2); transform: translateY(-1px); }
    .btn-nav-ghost {
      padding: 8px 20px; border-radius: 999px;
      background: transparent; color: var(--muted);
      font-size: .85rem; font-weight: 500;
      border: 1.5px solid var(--border); cursor: pointer;
      transition: border-color .2s, color .2s;
      text-decoration: none; display: inline-block;
    }
    .btn-nav-ghost:hover { border-color: var(--accent); color: var(--accent); }
    .theme-toggle {
      width: 38px; height: 38px; border-radius: 50%;
      border: 1.5px solid var(--border); background: var(--card);
      cursor: pointer; display: flex; align-items: center; justify-content: center;
      font-size: 1rem; transition: background .25s, transform .2s;
    }
    .theme-toggle:hover { transform: rotate(20deg); }

    /* PAGE */
    .page {
      flex: 1; display: flex; align-items: center; justify-content: center;
      padding: 60px 24px;
    }
    .auth-wrap { width: 100%; max-width: 440px; }

    .auth-eyebrow {
      font-size: .75rem; font-weight: 500; letter-spacing: 1.2px;
      text-transform: uppercase; color: var(--accent);
      margin-bottom: 6px; text-align: center;
    }
    .auth-title {
      font-family: 'Playfair Display', serif;
      font-size: clamp(2rem, 5vw, 2.8rem);
      font-weight: 900; letter-spacing: -1px; line-height: 1.1;
      color: var(--text); text-align: center; margin-bottom: 8px;
    }
    .auth-title em { font-style: italic; color: var(--accent); }
    .auth-sub {
      text-align: center; font-size: .9rem; color: var(--muted);
      margin-bottom: 32px; line-height: 1.6;
    }

    /* CARD */
    .auth-card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: var(--r); padding: 36px;
      box-shadow: var(--shadow);
    }

    /* MESSAGE */
    .msg {
      border-radius: 10px; padding: 12px 16px;
      font-size: .88rem; margin-bottom: 20px; line-height: 1.5;
    }
    .msg.error   { background: rgba(192,57,43,.08); border: 1px solid rgba(192,57,43,.3); color: #c0392b; }
    .msg.success { background: rgba(39,174,96,.08);  border: 1px solid rgba(39,174,96,.3);  color: #27ae60; }

    /* FORM */
    .form-group { margin-bottom: 18px; }
    .form-group label {
      display: block; font-size: .78rem; font-weight: 500;
      letter-spacing: .5px; text-transform: uppercase;
      color: var(--muted); margin-bottom: 7px;
    }
    .form-group input {
      width: 100%; padding: 12px 14px;
      border-radius: 10px; border: 1.5px solid var(--border);
      background: var(--cream); color: var(--text);
      font-family: 'DM Sans', sans-serif; font-size: .95rem;
      outline: none; transition: border-color .2s, background .2s;
    }
    .form-group input:focus { border-color: var(--accent); background: var(--card); }
    .form-group input::placeholder { color: var(--muted); opacity: .6; }

    .hint {
      font-size: .75rem; color: var(--muted);
      margin-top: 5px; display: block;
    }

    /* PASSWORD STRENGTH */
    .strength-bar {
      height: 4px; border-radius: 999px;
      background: var(--border); margin-top: 8px; overflow: hidden;
    }
    .strength-fill {
      height: 100%; border-radius: 999px;
      width: 0%; transition: width .3s, background .3s;
    }
    .strength-label {
      font-size: .72rem; color: var(--muted); margin-top: 4px;
    }

    /* SUBMIT */
    .btn-submit {
      width: 100%; padding: 13px;
      background: var(--accent); color: #fff;
      border: none; border-radius: 999px; cursor: pointer;
      font-family: 'DM Sans', sans-serif; font-size: 1rem; font-weight: 500;
      margin-top: 8px;
      transition: background .2s, transform .15s, box-shadow .2s;
      box-shadow: 0 4px 16px rgba(201,79,30,.30);
    }
    .btn-submit:hover { background: var(--accent2); transform: translateY(-1px); }

    /* DIVIDER */
    .auth-divider {
      display: flex; align-items: center; gap: 12px;
      margin: 24px 0; color: var(--muted); font-size: .8rem;
    }
    .auth-divider::before, .auth-divider::after {
      content: ''; flex: 1; height: 1px; background: var(--border);
    }

    .auth-footer {
      text-align: center; font-size: .88rem; color: var(--muted); margin-top: 20px;
    }
    .auth-footer a { color: var(--accent); font-weight: 500; }
    .auth-footer a:hover { text-decoration: underline; }

    /* FOOTER */
    footer {
      background: var(--warm); border-top: 1px solid var(--border);
      padding: 28px; text-align: center;
      font-size: .82rem; color: var(--muted);
      transition: background .35s;
    }
  </style>
</head>
<body>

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
    <div class="nav-right">
      <button class="theme-toggle" id="themeToggle" aria-label="Toggle dark mode">🌙</button>
      <a href="login.php" class="btn-nav-ghost">Inloggen</a>
    </div>
  </div>
</nav>

<main class="page">
  <div class="auth-wrap">

    <div class="auth-eyebrow">Welkom bij Kookgemak</div>
    <h1 class="auth-title">Maak een <em>account</em></h1>
    <p class="auth-sub">Sla je favoriete recepten op en beheer je profiel.</p>

    <div class="auth-card">

      <?php if ($message): ?>
        <div class="msg <?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>

      <form method="POST" action="" id="registerForm">

        <div class="form-group">
          <label for="username">Gebruikersnaam</label>
          <input type="text" id="username" name="username" required
                 placeholder="bijv. jandevries"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                 autocomplete="username">
          <span class="hint">Minimaal 3 tekens, alleen letters en cijfers.</span>
        </div>

        <div class="form-group">
          <label for="password">Wachtwoord</label>
          <input type="password" id="password" name="password" required
                 placeholder="Min. 6 tekens"
                 autocomplete="new-password">
          <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
          <span class="strength-label" id="strengthLabel"></span>
        </div>

        <div class="form-group">
          <label for="confirm_password">Wachtwoord bevestigen</label>
          <input type="password" id="confirm_password" name="confirm_password" required
                 placeholder="Herhaal je wachtwoord"
                 autocomplete="new-password">
        </div>

        <button type="submit" class="btn-submit">Account aanmaken →</button>

      </form>

      <div class="auth-divider">of</div>

      <div class="auth-footer">
        Al een account? <a href="login.php">Inloggen</a>
      </div>

    </div>
  </div>
</main>

<footer>
  © <?= date('Y') ?> Kookgemak. Alle rechten voorbehouden.
</footer>

<script>
// Dark mode
const html   = document.documentElement;
const toggle = document.getElementById('themeToggle');
function applyTheme(t) {
  html.setAttribute('data-theme', t);
  toggle.textContent = t === 'dark' ? '☀️' : '🌙';
  localStorage.setItem('kookgemak-theme', t);
}
const saved = localStorage.getItem('kookgemak-theme');
if (saved) applyTheme(saved);
else if (window.matchMedia('(prefers-color-scheme: dark)').matches) applyTheme('dark');
toggle.addEventListener('click', () => applyTheme(html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark'));

// Password strength meter
const pwInput = document.getElementById('password');
const fill    = document.getElementById('strengthFill');
const label   = document.getElementById('strengthLabel');

pwInput.addEventListener('input', () => {
  const v = pwInput.value;
  let score = 0;
  if (v.length >= 6)  score++;
  if (v.length >= 10) score++;
  if (/[A-Z]/.test(v)) score++;
  if (/[0-9]/.test(v)) score++;
  if (/[^A-Za-z0-9]/.test(v)) score++;

  const levels = [
    { pct: '0%',   color: 'transparent', text: '' },
    { pct: '25%',  color: '#e74c3c',     text: 'Zwak' },
    { pct: '50%',  color: '#e67e22',     text: 'Matig' },
    { pct: '75%',  color: '#f1c40f',     text: 'Goed' },
    { pct: '90%',  color: '#2ecc71',     text: 'Sterk' },
    { pct: '100%', color: '#27ae60',     text: 'Zeer sterk' },
  ];
  const l = levels[Math.min(score, 5)];
  fill.style.width      = v.length ? l.pct : '0%';
  fill.style.background = l.color;
  label.textContent     = v.length ? l.text : '';
});

// Client-side confirm check
document.getElementById('registerForm').addEventListener('submit', e => {
  const pw  = document.getElementById('password').value;
  const cfm = document.getElementById('confirm_password').value;
  if (pw !== cfm) {
    e.preventDefault();
    alert('Wachtwoorden komen niet overeen.');
  }
});
</script>

</body>
</html>