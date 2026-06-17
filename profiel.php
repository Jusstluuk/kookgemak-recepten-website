<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require 'db_connect.php';   // sets $conn → kookgemak
require 'db_login.php';     // sets $conn → login (loaded last, so $conn is now login)
$conn_login = $conn;        // correct: this is now the login DB
// Now open the recipe DB under a different variable
$conn_recipes = new mysqli("localhost", "root", "", "kookgemak");
if ($conn_recipes->connect_error) die("DB fout: " . $conn_recipes->connect_error);

$user_id  = (int)$_SESSION['user_id'];
$username = $_SESSION['username'];

// ── Handle password change ──────────────────────────────────────────────
$msg_type = '';
$msg_text = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current  = $_POST['current_password']  ?? '';
    $new      = $_POST['new_password']      ?? '';
    $confirm  = $_POST['confirm_password']  ?? '';

    // Fetch current hash
    $s = $conn_login->prepare("SELECT password FROM users WHERE id = ?");
    $s->bind_param("i", $user_id);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    $s->close();

    if (!$row || !password_verify($current, $row['password'])) {
        $msg_type = 'error';
        $msg_text = 'Huidig wachtwoord is onjuist.';
    } elseif (strlen($new) < 6) {
        $msg_type = 'error';
        $msg_text = 'Nieuw wachtwoord moet minimaal 6 tekens zijn.';
    } elseif ($new !== $confirm) {
        $msg_type = 'error';
        $msg_text = 'Wachtwoorden komen niet overeen.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $u = $conn_login->prepare("UPDATE users SET password = ? WHERE id = ?");
        $u->bind_param("si", $hash, $user_id);
        $u->execute();
        $u->close();
        $msg_type = 'success';
        $msg_text = 'Wachtwoord succesvol gewijzigd!';
    }
}

// ── Fetch favourite recipe IDs ──────────────────────────────────────────
$fav_ids = [];
$fRes = $conn_login->prepare("SELECT gerecht_id FROM favorieten WHERE user_id = ? ORDER BY created_at DESC");
$fRes->bind_param("i", $user_id);
$fRes->execute();
$fRows = $fRes->get_result();
while ($fr = $fRows->fetch_assoc()) $fav_ids[] = (int)$fr['gerecht_id'];
$fRes->close();

// ── Fetch favourite recipe details ─────────────────────────────────────
$fav_recipes = [];
if (!empty($fav_ids)) {
    $placeholders = implode(',', array_fill(0, count($fav_ids), '?'));
    $types        = str_repeat('i', count($fav_ids));
    $stmt = $conn_recipes->prepare("
        SELECT g.id, g.titel AS title, g.duur AS time, g.kcal AS kcal, g.image AS img,
               c.naam AS category, l.naam AS country
        FROM gerechten g
        JOIN categorieen c ON g.categorie_id = c.id
        JOIN landen l      ON g.country_id   = l.id
        WHERE g.id IN ($placeholders)
    ");
    $stmt->bind_param($types, ...$fav_ids);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) $fav_recipes[] = $row;
    $stmt->close();
}

// ── Fetch recently viewed IDs ───────────────────────────────────────────
$recent_ids = [];
$rRes = $conn_login->prepare("SELECT gerecht_id FROM recent_bekeken WHERE user_id = ? ORDER BY bekeken_op DESC LIMIT 8");
$rRes->bind_param("i", $user_id);
$rRes->execute();
$rRows = $rRes->get_result();
while ($rr = $rRows->fetch_assoc()) $recent_ids[] = (int)$rr['gerecht_id'];
$rRes->close();

// ── Fetch recently viewed recipe details ───────────────────────────────
$recent_recipes = [];
if (!empty($recent_ids)) {
    $placeholders = implode(',', array_fill(0, count($recent_ids), '?'));
    $types        = str_repeat('i', count($recent_ids));
    $stmt2 = $conn_recipes->prepare("
        SELECT g.id, g.titel AS title, g.duur AS time, g.kcal AS kcal, g.image AS img,
               c.naam AS category, l.naam AS country
        FROM gerechten g
        JOIN categorieen c ON g.categorie_id = c.id
        JOIN landen l      ON g.country_id   = l.id
        WHERE g.id IN ($placeholders)
    ");
    $stmt2->bind_param($types, ...$recent_ids);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    // Keep order of recent_ids
    $tmp = [];
    while ($row = $res2->fetch_assoc()) $tmp[$row['id']] = $row;
    foreach ($recent_ids as $rid) { if (isset($tmp[$rid])) $recent_recipes[] = $tmp[$rid]; }
    $stmt2->close();
}

// ── Member since ────────────────────────────────────────────────────────
$ms = $conn_login->prepare("SELECT created_at FROM users WHERE id = ?");
$ms->bind_param("i", $user_id);
$ms->execute();
$ms_row = $ms->get_result()->fetch_assoc();
$ms->close();
$member_since = $ms_row ? date('d F Y', strtotime($ms_row['created_at'])) : '—';

$conn_login->close();
$conn_recipes->close();
?>
<!DOCTYPE html>
<html lang="nl" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mijn profiel — Kookgemak</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

  <style>
    /* ════════ TOKENS ════════ */
    :root {
      --cream:  #fdf6ee; --warm:   #f5ebe0;
      --accent: #c94f1e; --accent2:#e07b39;
      --text:   #1a1208; --muted:  #7a6a58;
      --card:   #ffffff; --border: #e8ddd0;
      --nav-bg: rgba(253,246,238,0.92);
      --shadow: 0 8px 40px rgba(26,18,8,0.10); --r: 16px;
    }
    [data-theme="dark"] {
      --cream:  #110e09; --warm:  #1c1610;
      --accent: #e06030; --accent2:#d48040;
      --text:   #f0e8dc; --muted: #9c8e7e;
      --card:   #1e1912; --border:#2e2820;
      --nav-bg: rgba(17,14,9,0.94);
      --shadow: 0 8px 40px rgba(0,0,0,0.45);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--cream); color: var(--text);
      transition: background .35s, color .35s; min-height: 100vh;
    }
    a { color: inherit; text-decoration: none; }
    img { display: block; max-width: 100%; }

    /* ════════ NAV ════════ */
    nav {
      position: sticky; top: 0; z-index: 100;
      background: var(--nav-bg); backdrop-filter: blur(14px);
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
      font-size: 1.5rem; font-weight: 900; color: var(--accent);
    }
    .nav-logo svg { width: 32px; height: 32px; }
    .nav-links { display: flex; gap: 28px; list-style: none; }
    .nav-links a { font-size: .9rem; font-weight: 500; color: var(--muted); transition: color .2s; }
    .nav-links a:hover, .nav-links a.active { color: var(--accent); }
    .nav-right { display: flex; align-items: center; gap: 12px; }
    .btn-nav {
      padding: 8px 20px; border-radius: 999px;
      background: var(--accent); color: #fff;
      font-size: .85rem; font-weight: 500;
      border: none; cursor: pointer; transition: background .2s, transform .15s;
    }
    .btn-nav:hover { background: var(--accent2); transform: translateY(-1px); }
    .profile-btn {
      display: flex; align-items: center; gap: 8px;
      padding: 6px 14px 6px 6px;
      border-radius: 999px;
      border: 1.5px solid var(--border);
      background: var(--card);
      color: var(--text);
      font-family: 'DM Sans', sans-serif;
      font-size: .85rem; font-weight: 500;
      cursor: pointer; text-decoration: none;
      transition: border-color .2s, background .2s, transform .15s;
    }
    .profile-btn:hover { border-color: var(--accent); background: var(--warm); transform: translateY(-1px); }
    .profile-nav-avatar {
      width: 28px; height: 28px; border-radius: 50%;
      background: linear-gradient(135deg, var(--accent), var(--accent2));
      color: #fff;
      font-family: 'Playfair Display', serif;
      font-size: .85rem; font-weight: 700;
      display: flex; align-items: center; justify-content: center;
      flex-shrink: 0;
    }
    .theme-toggle {
      width: 40px; height: 40px; border-radius: 50%;
      border: 1.5px solid var(--border); background: var(--card);
      cursor: pointer; display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem; transition: background .25s, transform .2s;
    }
    .theme-toggle:hover { transform: rotate(20deg); }

    /* ════════ PAGE LAYOUT ════════ */
    .page { max-width: 1200px; margin: 0 auto; padding: 48px 24px 100px; }

    /* ════════ PROFILE HEADER ════════ */
    .profile-header {
      display: flex; align-items: center; gap: 28px;
      background: var(--card); border: 1px solid var(--border);
      border-radius: var(--r); padding: 32px 36px;
      box-shadow: var(--shadow); margin-bottom: 40px;
      flex-wrap: wrap;
    }
    .avatar {
      width: 80px; height: 80px; border-radius: 50%;
      background: linear-gradient(135deg, var(--accent), var(--accent2));
      display: flex; align-items: center; justify-content: center;
      font-family: 'Playfair Display', serif;
      font-size: 2rem; font-weight: 900; color: #fff;
      flex-shrink: 0;
    }
    .profile-info h1 {
      font-family: 'Playfair Display', serif;
      font-size: clamp(1.6rem, 3vw, 2.2rem);
      font-weight: 900; letter-spacing: -1px; color: var(--text);
      margin-bottom: 4px;
    }
    .profile-info p { font-size: .88rem; color: var(--muted); }
    .profile-stats {
      display: flex; gap: 24px; margin-left: auto; flex-wrap: wrap;
    }
    .pstat {
      text-align: center; padding: 12px 20px;
      background: var(--warm); border: 1px solid var(--border);
      border-radius: 12px; min-width: 90px;
    }
    .pstat-val {
      font-family: 'Playfair Display', serif;
      font-size: 1.6rem; font-weight: 900; color: var(--accent);
      display: block; line-height: 1;
    }
    .pstat-lbl { font-size: .72rem; color: var(--muted); letter-spacing: .4px; margin-top: 3px; }

    /* ════════ TABS ════════ */
    .tabs {
      display: flex; gap: 4px; margin-bottom: 32px;
      border-bottom: 2px solid var(--border);
    }
    .tab-btn {
      padding: 12px 24px; border: none; border-bottom: 2px solid transparent;
      background: none; cursor: pointer;
      font-family: 'DM Sans', sans-serif; font-size: .9rem; font-weight: 500;
      color: var(--muted); margin-bottom: -2px;
      transition: color .2s, border-color .2s;
    }
    .tab-btn.active { color: var(--accent); border-bottom-color: var(--accent); }
    .tab-btn:hover:not(.active) { color: var(--text); }

    /* ════════ TAB PANELS ════════ */
    .tab-panel { display: none; }
    .tab-panel.active { display: block; }

    /* ════════ SECTION TITLE ════════ */
    .section-eyebrow {
      font-size: .75rem; font-weight: 500; letter-spacing: 1.1px;
      text-transform: uppercase; color: var(--accent); margin-bottom: 6px;
    }
    .section-title {
      font-family: 'Playfair Display', serif;
      font-size: 1.6rem; font-weight: 700; letter-spacing: -.8px;
      color: var(--text); margin-bottom: 24px;
    }

    /* ════════ RECIPE GRID ════════ */
    .recipe-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
      gap: 20px;
    }
    .recipe-card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: var(--r); overflow: hidden;
      transition: transform .3s, box-shadow .3s;
      cursor: pointer;
    }
    .recipe-card:hover { transform: translateY(-5px); box-shadow: var(--shadow); }
    .rc-img-wrap { overflow: hidden; position: relative; }
    .rc-img {
      width: 100%; height: 170px; object-fit: cover;
      transition: transform .5s;
    }
    .recipe-card:hover .rc-img { transform: scale(1.04); }
    .rc-fav-btn {
      position: absolute; top: 10px; right: 10px;
      width: 34px; height: 34px; border-radius: 50%;
      background: rgba(255,255,255,.85); backdrop-filter: blur(6px);
      border: none; font-size: 1rem; cursor: pointer;
      display: flex; align-items: center; justify-content: center;
      transition: transform .2s, background .2s;
    }
    .rc-fav-btn:hover { transform: scale(1.15); }
    .rc-body { padding: 16px 18px 20px; }
    .rc-cat {
      font-size: .72rem; font-weight: 500; letter-spacing: .7px;
      text-transform: uppercase; color: var(--accent); margin-bottom: 4px;
    }
    .rc-title {
      font-family: 'Playfair Display', serif;
      font-size: 1rem; font-weight: 700; color: var(--text);
      margin-bottom: 10px; line-height: 1.3;
    }
    .rc-meta { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; }
    .tag {
      display: inline-flex; align-items: center; gap: 3px;
      background: var(--warm); border: 1px solid var(--border);
      border-radius: 6px; padding: 3px 8px;
      font-size: .73rem; color: var(--muted); font-weight: 500;
    }
    .btn-view {
      width: 100%; padding: 9px; border-radius: 8px;
      background: var(--accent); color: #fff;
      font-family: 'DM Sans', sans-serif; font-size: .82rem; font-weight: 500;
      border: none; cursor: pointer;
      transition: background .2s, transform .15s;
    }
    .btn-view:hover { background: var(--accent2); transform: translateY(-1px); }

    /* Empty state */
    .empty-state {
      text-align: center; padding: 60px 24px;
      background: var(--card); border: 1px dashed var(--border);
      border-radius: var(--r);
    }
    .empty-icon { font-size: 2.5rem; margin-bottom: 12px; }
    .empty-state h3 { font-family: 'Playfair Display', serif; font-size: 1.2rem; margin-bottom: 6px; }
    .empty-state p  { font-size: .9rem; color: var(--muted); margin-bottom: 16px; }
    .btn-outline {
      display: inline-block; padding: 10px 24px; border-radius: 999px;
      border: 1.5px solid var(--accent); color: var(--accent);
      font-family: 'DM Sans', sans-serif; font-size: .88rem; font-weight: 500;
      transition: background .2s, color .2s;
    }
    .btn-outline:hover { background: var(--accent); color: #fff; }

    /* ════════ SETTINGS FORM ════════ */
    .settings-grid {
      display: grid; grid-template-columns: 1fr 1fr; gap: 32px;
    }
    @media (max-width: 700px) { .settings-grid { grid-template-columns: 1fr; } }

    .settings-card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: var(--r); padding: 28px 30px;
      box-shadow: var(--shadow);
    }
    .settings-card h3 {
      font-family: 'Playfair Display', serif;
      font-size: 1.15rem; font-weight: 700;
      color: var(--text); margin-bottom: 20px;
    }
    .form-group { margin-bottom: 18px; }
    .form-group label {
      display: block; font-size: .8rem; font-weight: 500;
      letter-spacing: .3px; color: var(--muted);
      text-transform: uppercase; margin-bottom: 6px;
    }
    .form-group input {
      width: 100%; padding: 11px 14px;
      border-radius: 10px; border: 1.5px solid var(--border);
      background: var(--cream); color: var(--text);
      font-family: 'DM Sans', sans-serif; font-size: .95rem;
      outline: none; transition: border-color .2s, background .2s;
    }
    .form-group input:focus { border-color: var(--accent); background: var(--card); }
    .form-group input[readonly] { opacity: .6; cursor: not-allowed; }

    .btn-save {
      padding: 11px 26px; border-radius: 999px;
      background: var(--accent); color: #fff;
      font-family: 'DM Sans', sans-serif; font-size: .9rem; font-weight: 500;
      border: none; cursor: pointer;
      transition: background .2s, transform .15s, box-shadow .2s;
      box-shadow: 0 4px 14px rgba(201,79,30,.28);
    }
    .btn-save:hover { background: var(--accent2); transform: translateY(-1px); }

    .msg {
      padding: 12px 16px; border-radius: 10px;
      font-size: .88rem; margin-bottom: 18px; font-weight: 500;
    }
    .msg.success { background: rgba(39,174,96,.1); border: 1px solid rgba(39,174,96,.3); color: #1e8449; }
    .msg.error   { background: rgba(192,57,43,.08); border: 1px solid rgba(192,57,43,.3); color: #c0392b; }

    .info-row {
      display: flex; align-items: center; gap: 12px;
      padding: 12px 0; border-bottom: 1px solid var(--border);
      font-size: .9rem;
    }
    .info-row:last-child { border-bottom: none; }
    .info-label { color: var(--muted); min-width: 140px; font-size: .82rem; }
    .info-value { color: var(--text); font-weight: 500; }

    /* ════════ RESPONSIVE ════════ */
    @media (max-width: 600px) {
      .profile-header { flex-direction: column; align-items: flex-start; }
      .profile-stats  { margin-left: 0; }
      .nav-links      { display: none; }
    }
  </style>
</head>
<body>

<!-- ══════════ NAV ══════════ -->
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
    <ul class="nav-links">
      <li><a href="index.php">Home</a></li>
      <li><a href="recepten.php">Recepten</a></li>
      <li><a href="profiel.php" class="active">Profiel</a></li>
    </ul>
    <div class="nav-right">
      <button class="theme-toggle" id="themeToggle" aria-label="Toggle dark mode">🌙</button>
      <a href="profiel.php" class="profile-btn" style="border-color: var(--accent); background: rgba(201,79,30,.06);">
        <div class="profile-nav-avatar"><?= strtoupper(mb_substr($username, 0, 1)) ?></div>
        Profiel
      </a>
      <a href="logout.php"><button class="btn-nav">Uitloggen</button></a>
    </div>
  </div>
</nav>

<!-- ══════════ MAIN ══════════ -->
<main class="page">

  <!-- Profile header card -->
  <div class="profile-header">
    <div class="avatar"><?= strtoupper(mb_substr($username, 0, 1)) ?></div>
    <div class="profile-info">
      <h1><?= htmlspecialchars($username) ?></h1>
      <p>Lid sinds <?= $member_since ?></p>
    </div>
    <div class="profile-stats">
      <div class="pstat">
        <span class="pstat-val"><?= count($fav_recipes) ?></span>
        <div class="pstat-lbl">Favorieten</div>
      </div>
      <div class="pstat">
        <span class="pstat-val"><?= count($recent_recipes) ?></span>
        <div class="pstat-lbl">Recent bekeken</div>
      </div>
    </div>
  </div>

  <!-- Tabs -->
  <div class="tabs">
    <button class="tab-btn active" data-tab="favorieten">❤️ Favorieten</button>
    <button class="tab-btn" data-tab="recent">🕐 Recent bekeken</button>
    <button class="tab-btn" data-tab="instellingen">⚙️ Instellingen</button>
  </div>

  <!-- Tab: Favorieten -->
  <div class="tab-panel active" id="tab-favorieten">
    <div class="section-eyebrow">Opgeslagen recepten</div>
    <div class="section-title">Mijn favorieten</div>

    <?php if (empty($fav_recipes)): ?>
      <div class="empty-state">
        <div class="empty-icon">🤍</div>
        <h3>Nog geen favorieten</h3>
        <p>Klik op het hartje op een recept om het hier op te slaan.</p>
        <a href="recepten.php" class="btn-outline">Recepten bekijken</a>
      </div>
    <?php else: ?>
      <div class="recipe-grid" id="favGrid">
        <?php foreach ($fav_recipes as $r): ?>
        <div class="recipe-card" data-id="<?= $r['id'] ?>">
            <div class="rc-img-wrap">
              <img class="rc-img" src="<?= htmlspecialchars($r['img']) ?>" alt="<?= htmlspecialchars($r['title']) ?>" loading="lazy">
              <button class="rc-fav-btn fav-active" data-id="<?= $r['id'] ?>" title="Verwijder favoriet">❤️</button>
            </div>
            <div class="rc-body">
              <div class="rc-cat"><?= htmlspecialchars($r['category']) ?> · <?= htmlspecialchars($r['country']) ?></div>
              <div class="rc-title"><?= htmlspecialchars($r['title']) ?></div>
              <div class="rc-meta">
                <span class="tag">⏱ <?= (int)$r['time'] ?> min</span>
                <span class="tag">🔥 <?= (int)$r['kcal'] ?> kcal</span>
              </div>
              <button class="btn-view" onclick="location.href='detail.php?id=<?= (int)$r['id'] ?>'">Bekijk recept →</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Tab: Recent bekeken -->
  <div class="tab-panel" id="tab-recent">
    <div class="section-eyebrow">Jouw geschiedenis</div>
    <div class="section-title">Recent bekeken</div>

    <?php if (empty($recent_recipes)): ?>
      <div class="empty-state">
        <div class="empty-icon">🕐</div>
        <h3>Nog niets bekeken</h3>
        <p>Recepten die je bezoekt verschijnen hier automatisch.</p>
        <a href="recepten.php" class="btn-outline">Ontdek recepten</a>
      </div>
    <?php else: ?>
      <div class="recipe-grid">
        <?php foreach ($recent_recipes as $r): ?>
          <div class="recipe-card" onclick="location.href='detail.php?id=<?= (int)$r['id'] ?>'">
            <div class="rc-img-wrap">
              <img class="rc-img" src="<?= htmlspecialchars($r['img']) ?>" alt="<?= htmlspecialchars($r['title']) ?>" loading="lazy">
            </div>
            <div class="rc-body">
              <div class="rc-cat"><?= htmlspecialchars($r['category']) ?> · <?= htmlspecialchars($r['country']) ?></div>
              <div class="rc-title"><?= htmlspecialchars($r['title']) ?></div>
              <div class="rc-meta">
                <span class="tag">⏱ <?= (int)$r['time'] ?> min</span>
                <span class="tag">🔥 <?= (int)$r['kcal'] ?> kcal</span>
              </div>
              <button class="btn-view">Bekijk recept →</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Tab: Instellingen -->
  <div class="tab-panel" id="tab-instellingen">
    <div class="section-eyebrow">Accountbeheer</div>
    <div class="section-title">Instellingen</div>

    <div class="settings-grid">

      <!-- Account info (read-only) -->
      <div class="settings-card">
        <h3>Accountgegevens</h3>
        <div class="info-row">
          <span class="info-label">Gebruikersnaam</span>
          <span class="info-value"><?= htmlspecialchars($username) ?></span>
        </div>
        <div class="info-row">
          <span class="info-label">Lid sinds</span>
          <span class="info-value"><?= $member_since ?></span>
        </div>
        <div class="info-row">
          <span class="info-label">Favorieten</span>
          <span class="info-value"><?= count($fav_recipes) ?> recepten</span>
        </div>
      </div>

      <!-- Change password -->
      <div class="settings-card">
        <h3>Wachtwoord wijzigen</h3>

        <?php if ($msg_text): ?>
          <div class="msg <?= $msg_type ?>"><?= htmlspecialchars($msg_text) ?></div>
        <?php endif; ?>

        <form method="POST" action="profiel.php#tab-instellingen">
          <input type="hidden" name="action" value="change_password">

          <div class="form-group">
            <label for="current_password">Huidig wachtwoord</label>
            <input type="password" id="current_password" name="current_password" required placeholder="••••••••">
          </div>
          <div class="form-group">
            <label for="new_password">Nieuw wachtwoord</label>
            <input type="password" id="new_password" name="new_password" required placeholder="Min. 6 tekens">
          </div>
          <div class="form-group">
            <label for="confirm_password">Bevestig nieuw wachtwoord</label>
            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Herhaal wachtwoord">
          </div>
          <button type="submit" class="btn-save">Wachtwoord opslaan</button>
        </form>
      </div>

    </div>
  </div>

</main>

<script>
// ══════════════════════
// DARK MODE
// ══════════════════════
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

// ══════════════════════
// TABS
// ══════════════════════
const tabBtns   = document.querySelectorAll('.tab-btn');
const tabPanels = document.querySelectorAll('.tab-panel');

// If URL has #tab-xxx open that tab
const hash = location.hash.replace('#', '');
if (hash) activateTab(hash);

tabBtns.forEach(btn => {
  btn.addEventListener('click', () => {
    activateTab(btn.dataset.tab);
    history.replaceState(null, '', '#' + btn.dataset.tab);
  });
});

function activateTab(name) {
  tabBtns.forEach(b => b.classList.toggle('active', b.dataset.tab === name));
  tabPanels.forEach(p => p.classList.toggle('active', p.id === 'tab-' + name));
}

// ══════════════════════
// UNFAVOURITE from profile
// ══════════════════════
document.querySelectorAll('.rc-fav-btn').forEach(btn => {
  btn.addEventListener('click', async e => {
    e.stopPropagation();
    const id   = parseInt(btn.dataset.id);
    const card = btn.closest('.recipe-card');

    const res  = await fetch('favoriet.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ gerecht_id: id })
    });
    const data = await res.json();

    if (data.ok && data.action === 'removed') {
      // Animate out and remove from grid
      card.style.transition = 'opacity .3s, transform .3s';
      card.style.opacity    = '0';
      card.style.transform  = 'scale(.92)';
      setTimeout(() => {
        card.remove();
        // Update counter
        const val = document.querySelector('.pstat-val');
        const cnt = document.querySelectorAll('#favGrid .recipe-card').length;
        val.textContent = cnt;
        if (cnt === 0) {
          document.getElementById('favGrid').outerHTML = `
            <div class="empty-state">
              <div class="empty-icon">🤍</div>
              <h3>Geen favorieten meer</h3>
              <p>Klik op het hartje op een recept om het op te slaan.</p>
              <a href="recepten.php" class="btn-outline">Recepten bekijken</a>
            </div>`;
        }
      }, 300);
    }
  });
});
</script>

</body>
</html>