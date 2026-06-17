<?php
session_start();
require 'db_connect.php';

// Laad favorieten uit DB als ingelogd
$dbFavIds = [];
if (isset($_SESSION['user_id'])) {
    $conn_fav = new mysqli("localhost", "root", "", "login");
    $fStmt = $conn_fav->prepare("SELECT gerecht_id FROM favorieten WHERE user_id = ?");
    $uid = (int)$_SESSION['user_id'];
    $fStmt->bind_param("i", $uid);
    $fStmt->execute();
    $fRows = $fStmt->get_result();
    while ($fr = $fRows->fetch_assoc()) $dbFavIds[] = (int)$fr['gerecht_id'];
    $fStmt->close();
    $conn_fav->close();
}

// Fetch all recipes with category + country
$sql = "
    SELECT
        g.id, g.titel, g.beschrijving, g.duur, g.kcal, g.image,
        c.naam AS category, l.naam AS country
    FROM gerechten g
    JOIN categorieen c ON g.categorie_id = c.id
    JOIN landen l ON g.country_id = l.id
    ORDER BY g.id DESC
";
$result  = $conn->query($sql);
$recipes = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $recipes[] = [
            'id'          => (int)$row['id'],
            'title'       => $row['titel'],
            'description' => $row['beschrijving'],
            'time'        => (int)$row['duur'],
            'kcal'        => (int)$row['kcal'],
            'img'         => $row['image'],
            'category'    => $row['category'],
            'country'     => $row['country'],
        ];
    }
}

// Collect unique categories + countries for filters
$categories = array_values(array_unique(array_column($recipes, 'category')));
$countries  = array_values(array_unique(array_column($recipes, 'country')));
sort($categories);
sort($countries);

$totalCount = count($recipes);
$conn->close();
?>
<!DOCTYPE html>
<html lang="nl" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recepten — Kookgemak</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

  <style>
    /* ════════════════════════════
       TOKENS
    ════════════════════════════ */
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
      --shadow:  0 8px 40px rgba(26,18,8,0.09);
      --r:       14px;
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
      --shadow:  0 8px 40px rgba(0,0,0,0.45);
    }

    /* ════════════════════════════
       RESET
    ════════════════════════════ */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--cream);
      color: var(--text);
      transition: background .35s, color .35s;
      overflow-x: hidden;
    }
    img { display: block; max-width: 100%; }
    a   { color: inherit; text-decoration: none; }
    button { font-family: inherit; }

    /* ════════════════════════════
       NAV
    ════════════════════════════ */
    nav {
      position: fixed; top: 0; left: 0; right: 0; z-index: 200;
      background: var(--nav-bg);
      backdrop-filter: blur(14px);
      border-bottom: 1px solid var(--border);
      transition: background .35s, border-color .35s;
    }
    .nav-inner {
      max-width: 1280px; margin: 0 auto;
      display: flex; align-items: center; justify-content: space-between;
      padding: 0 28px; height: 68px;
    }
    .nav-logo {
      display: flex; align-items: center; gap: 10px;
      font-family: 'Playfair Display', serif;
      font-size: 1.4rem; font-weight: 900;
      color: var(--accent);
    }
    .nav-logo svg { width: 28px; height: 28px; }
    .nav-links {
      display: flex; align-items: center; gap: 28px; list-style: none;
    }
    .nav-links a {
      font-size: .9rem; font-weight: 500; color: var(--muted);
      transition: color .2s;
    }
    .nav-links a:hover, .nav-links a.active { color: var(--accent); }
    .nav-right { display: flex; align-items: center; gap: 10px; }
    .btn-nav {
      padding: 8px 20px; border-radius: 999px;
      background: var(--accent); color: #fff;
      font-size: .85rem; font-weight: 500;
      border: none; cursor: pointer;
      transition: background .2s, transform .15s;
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
    .profile-avatar {
      width: 28px; height: 28px; border-radius: 50%;
      background: linear-gradient(135deg, var(--accent), var(--accent2));
      color: #fff;
      font-family: 'Playfair Display', serif;
      font-size: .85rem; font-weight: 700;
      display: flex; align-items: center; justify-content: center;
      flex-shrink: 0;
    }
      width: 40px; height: 40px; border-radius: 50%;
      border: 1.5px solid var(--border); background: var(--card);
      cursor: pointer; display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem; transition: background .25s, transform .2s;
    }
    .theme-toggle:hover { transform: rotate(20deg); }

    /* ════════════════════════════
       PAGE HERO STRIP
    ════════════════════════════ */
    .page-hero {
      padding: 120px 28px 56px;
      background:
        radial-gradient(ellipse 70% 50% at 50% 0%, rgba(201,79,30,.1) 0%, transparent 70%),
        var(--cream);
      text-align: center;
    }
    .page-hero-eyebrow {
      display: inline-flex; align-items: center; gap: 7px;
      background: var(--warm); border: 1px solid var(--border);
      padding: 5px 14px; border-radius: 999px;
      font-size: .75rem; font-weight: 500; letter-spacing: .8px;
      text-transform: uppercase; color: var(--muted); margin-bottom: 16px;
    }
    .page-hero-eyebrow span { width: 5px; height: 5px; border-radius: 50%; background: var(--accent); }
    .page-hero h1 {
      font-family: 'Playfair Display', serif;
      font-size: clamp(2.2rem, 5vw, 3.8rem);
      font-weight: 900; letter-spacing: -1.5px; line-height: 1.08;
      color: var(--text); margin-bottom: 14px;
    }
    .page-hero h1 em { font-style: italic; color: var(--accent); }
    .page-hero p {
      font-size: 1rem; color: var(--muted); font-weight: 300;
      max-width: 480px; margin: 0 auto; line-height: 1.7;
    }

    /* ════════════════════════════
       QUICK FILTER PILLS (top)
    ════════════════════════════ */
    .quick-filters {
      max-width: 1280px; margin: 0 auto;
      padding: 0 28px 36px;
      display: flex; flex-wrap: wrap; gap: 8px;
      justify-content: center;
    }
    .qpill {
      padding: 8px 18px; border-radius: 999px;
      border: 1.5px solid var(--border);
      background: var(--card); color: var(--muted);
      font-size: .84rem; font-weight: 500; cursor: pointer;
      transition: all .2s;
    }
    .qpill:hover  { border-color: var(--accent); color: var(--accent); }
    .qpill.active { background: var(--accent); border-color: var(--accent); color: #fff; }

    /* ════════════════════════════
       MAIN LAYOUT
    ════════════════════════════ */
    .main-layout {
      max-width: 1280px; margin: 0 auto;
      display: grid;
      grid-template-columns: 280px 1fr;
      gap: 32px;
      padding: 0 28px 80px;
      align-items: start;
    }

    /* ════════════════════════════
       SIDEBAR FILTERS
    ════════════════════════════ */
    .sidebar {
      position: sticky; top: 90px;
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 18px;
      padding: 28px 24px;
      transition: background .35s, border-color .35s;
    }
    .sidebar-title {
      font-family: 'Playfair Display', serif;
      font-size: 1.2rem; font-weight: 700;
      color: var(--text); margin-bottom: 24px;
      display: flex; align-items: center; justify-content: space-between;
    }
    .clear-btn {
      font-size: .76rem; font-weight: 500; color: var(--accent);
      background: none; border: none; cursor: pointer;
      padding: 0; transition: color .2s;
    }
    .clear-btn:hover { color: var(--accent2); text-decoration: underline; }

    .filter-group { margin-bottom: 24px; }
    .filter-group-label {
      font-size: .72rem; font-weight: 600; letter-spacing: 1px;
      text-transform: uppercase; color: var(--muted);
      margin-bottom: 10px; display: block;
    }

    /* Radio + checkbox items */
    .filter-item {
      display: flex; align-items: center; gap: 10px;
      padding: 9px 12px; border-radius: 10px;
      cursor: pointer; transition: background .15s;
      font-size: .88rem; color: var(--text);
      margin-bottom: 2px;
    }
    .filter-item:hover { background: var(--warm); }
    .filter-item input[type="radio"],
    .filter-item input[type="checkbox"] {
      accent-color: var(--accent);
      width: 15px; height: 15px; flex-shrink: 0;
    }
    .filter-item-count {
      margin-left: auto; font-size: .75rem;
      color: var(--muted); background: var(--warm);
      padding: 2px 8px; border-radius: 999px;
    }

    /* Range slider */
    .range-wrap { padding: 4px 0; }
    .range-labels { display: flex; justify-content: space-between; font-size: .78rem; color: var(--muted); margin-bottom: 8px; }
    input[type="range"] {
      width: 100%; accent-color: var(--accent);
      height: 4px; cursor: pointer;
    }

    .sidebar-divider { border: none; border-top: 1px solid var(--border); margin: 18px 0; }

    .apply-btn {
      width: 100%; padding: 12px;
      background: var(--accent); color: #fff;
      border: none; border-radius: 10px; cursor: pointer;
      font-size: .92rem; font-weight: 500;
      transition: background .2s, transform .15s;
    }
    .apply-btn:hover { background: var(--accent2); transform: translateY(-1px); }

    /* ════════════════════════════
       CONTENT AREA
    ════════════════════════════ */
    .content-area {}

    /* Toolbar */
    .toolbar {
      display: flex; align-items: center; justify-content: space-between;
      flex-wrap: wrap; gap: 12px;
      margin-bottom: 24px;
    }
    .toolbar-left { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }

    .results-count {
      font-size: .9rem; color: var(--muted);
    }
    .results-count strong { color: var(--text); font-weight: 600; }

    /* Active filter tags */
    .active-tags { display: flex; flex-wrap: wrap; gap: 6px; }
    .active-tag {
      display: inline-flex; align-items: center; gap: 5px;
      background: rgba(201,79,30,.12); border: 1px solid rgba(201,79,30,.3);
      color: var(--accent); border-radius: 999px;
      padding: 4px 10px 4px 12px; font-size: .78rem; font-weight: 500;
    }
    .active-tag button {
      background: none; border: none; cursor: pointer;
      color: var(--accent); font-size: .9rem; line-height: 1;
      padding: 0; margin-top: 1px;
    }

    .toolbar-right { display: flex; align-items: center; gap: 10px; }

    /* View toggle */
    .view-toggle {
      display: flex; gap: 4px;
      background: var(--warm); padding: 3px; border-radius: 8px;
    }
    .view-btn {
      width: 32px; height: 32px; border: none; border-radius: 6px;
      background: transparent; cursor: pointer; font-size: 1rem;
      color: var(--muted); transition: background .15s, color .15s;
    }
    .view-btn.active { background: var(--card); color: var(--text); box-shadow: 0 1px 4px rgba(0,0,0,.08); }

    /* Sort select */
    .sort-select {
      padding: 8px 14px; border-radius: 10px;
      border: 1.5px solid var(--border); background: var(--card);
      color: var(--text); font-size: .88rem; font-family: inherit;
      cursor: pointer; outline: none;
      transition: border-color .2s;
    }
    .sort-select:focus { border-color: var(--accent); }

    /* Search bar */
    .search-bar {
      position: relative; margin-bottom: 24px;
    }
    .search-bar input {
      width: 100%; padding: 13px 18px 13px 46px;
      border: 1.5px solid var(--border); border-radius: 12px;
      background: var(--card); color: var(--text);
      font-family: inherit; font-size: .95rem; outline: none;
      transition: border-color .2s, box-shadow .2s, background .35s;
    }
    .search-bar input:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(201,79,30,.1);
    }
    .search-bar input::placeholder { color: var(--muted); opacity: .7; }
    .search-icon {
      position: absolute; left: 16px; top: 50%;
      transform: translateY(-50%); font-size: 1rem; pointer-events: none; opacity: .5;
    }
    .search-bar .kbd {
      position: absolute; right: 14px; top: 50%; transform: translateY(-50%);
      font-size: .72rem; color: var(--muted); background: var(--warm);
      border: 1px solid var(--border); border-radius: 5px; padding: 2px 7px;
    }

    /* ════════════════════════════
       RECIPE GRID
    ════════════════════════════ */
    .recipes-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
      gap: 20px;
    }
    .recipes-grid.list-view {
      grid-template-columns: 1fr;
    }

    /* ── Card ── */
    .recipe-card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 16px; overflow: hidden;
      display: flex; flex-direction: column;
      cursor: pointer;
      transition: transform .3s, box-shadow .3s, border-color .3s;
      animation: cardIn .4s ease both;
    }
    .recipe-card:hover {
      transform: translateY(-5px);
      box-shadow: var(--shadow);
      border-color: var(--accent);
    }
    @keyframes cardIn {
      from { opacity: 0; transform: translateY(16px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    .card-img-wrap { position: relative; overflow: hidden; }
    .card-img {
      width: 100%; height: 190px; object-fit: cover;
      transition: transform .5s;
      display: block;
    }
    .recipe-card:hover .card-img { transform: scale(1.05); }

    /* Category badge on image */
    .card-badge {
      position: absolute; top: 12px; left: 12px;
      background: rgba(26,18,8,.65); backdrop-filter: blur(6px);
      color: #fff; font-size: .72rem; font-weight: 600;
      letter-spacing: .4px; text-transform: uppercase;
      padding: 4px 10px; border-radius: 999px;
    }
    /* Favourite btn */
    .card-fav {
      position: absolute; top: 10px; right: 10px;
      width: 32px; height: 32px; border-radius: 50%;
      background: rgba(253,246,238,.85); backdrop-filter: blur(6px);
      border: none; cursor: pointer; font-size: .95rem;
      display: flex; align-items: center; justify-content: center;
      transition: transform .2s, background .2s;
    }
    .card-fav:hover { transform: scale(1.15); background: #fff; }
    .card-fav.active { background: #ffe0d6; }

    .card-body { padding: 16px 18px 20px; flex: 1; display: flex; flex-direction: column; }
    .card-country {
      font-size: .72rem; font-weight: 500; letter-spacing: .6px;
      text-transform: uppercase; color: var(--accent); margin-bottom: 5px;
    }
    .card-title {
      font-family: 'Playfair Display', serif;
      font-size: 1.05rem; font-weight: 700; line-height: 1.3;
      color: var(--text); margin-bottom: 10px;
    }
    .card-desc {
      font-size: .82rem; color: var(--muted); line-height: 1.6;
      font-weight: 300; margin-bottom: 14px;
      display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
      overflow: hidden;
    }
    .card-meta {
      display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px;
    }
    .tag {
      display: inline-flex; align-items: center; gap: 4px;
      background: var(--warm); border: 1px solid var(--border);
      border-radius: 7px; padding: 4px 9px;
      font-size: .76rem; color: var(--muted); font-weight: 500;
    }
    .card-actions { margin-top: auto; display: flex; gap: 8px; }
    .btn-view {
      flex: 1; padding: 10px;
      background: var(--accent); color: #fff;
      border: none; border-radius: 9px; cursor: pointer;
      font-size: .85rem; font-weight: 500;
      transition: background .2s;
    }
    .btn-view:hover { background: var(--accent2); }

    /* ── List view card ── */
    .recipes-grid.list-view .recipe-card {
      flex-direction: row;
      height: 140px;
    }
    .recipes-grid.list-view .card-img-wrap { width: 200px; flex-shrink: 0; }
    .recipes-grid.list-view .card-img { height: 100%; width: 100%; }
    .recipes-grid.list-view .card-body { padding: 14px 18px; justify-content: center; }
    .recipes-grid.list-view .card-desc { -webkit-line-clamp: 1; }

    /* ════════════════════════════
       EMPTY STATE
    ════════════════════════════ */
    .empty-state {
      grid-column: 1 / -1;
      text-align: center; padding: 80px 20px;
    }
    .empty-state-icon { font-size: 3.5rem; margin-bottom: 16px; }
    .empty-state h3 {
      font-family: 'Playfair Display', serif;
      font-size: 1.5rem; color: var(--text); margin-bottom: 8px;
    }
    .empty-state p { font-size: .9rem; color: var(--muted); }

    /* ════════════════════════════
       LOAD MORE
    ════════════════════════════ */
    .load-more-wrap { text-align: center; margin-top: 40px; }
    .btn-load-more {
      padding: 13px 40px; border-radius: 999px;
      background: transparent; color: var(--accent);
      border: 1.5px solid var(--accent);
      font-size: .95rem; font-weight: 500; cursor: pointer;
      transition: background .2s, color .2s, transform .15s;
    }
    .btn-load-more:hover { background: var(--accent); color: #fff; transform: translateY(-1px); }
    .progress-bar-wrap { margin-top: 16px; }
    .progress-label { font-size: .78rem; color: var(--muted); margin-bottom: 6px; }
    .progress-bar {
      height: 4px; background: var(--border); border-radius: 999px;
      overflow: hidden; max-width: 300px; margin: 0 auto;
    }
    .progress-fill {
      height: 100%; background: var(--accent); border-radius: 999px;
      transition: width .4s ease;
    }

    /* ════════════════════════════
       FOOTER
    ════════════════════════════ */
    footer {
      background: var(--warm); border-top: 1px solid var(--border);
      padding: 48px 28px 28px; transition: background .35s, border-color .35s;
    }
    .footer-inner {
      max-width: 1280px; margin: 0 auto;
      display: flex; justify-content: space-between; align-items: center;
      flex-wrap: wrap; gap: 16px;
    }
    .footer-logo {
      font-family: 'Playfair Display', serif; font-size: 1.2rem;
      font-weight: 900; color: var(--accent);
      display: flex; align-items: center; gap: 8px;
    }
    .footer-logo svg { width: 22px; height: 22px; }
    .footer-copy { font-size: .82rem; color: var(--muted); }

    /* ════════════════════════════
       RESPONSIVE
    ════════════════════════════ */
    @media (max-width: 960px) {
      .main-layout { grid-template-columns: 1fr; }
      .sidebar { position: static; }
      .nav-links { display: none; }
    }
    @media (max-width: 600px) {
      .main-layout { padding: 0 16px 60px; }
      .quick-filters { padding: 0 16px 28px; }
      .toolbar { flex-direction: column; align-items: flex-start; }
      .recipes-grid.list-view .recipe-card { height: auto; flex-direction: column; }
      .recipes-grid.list-view .card-img-wrap { width: 100%; }
      .recipes-grid.list-view .card-img { height: 180px; }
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
      <li><a href="recepten.php" class="active">Recepten</a></li>
      <?php if (isset($_SESSION['username']) && strtolower($_SESSION['username']) === 'admin'): ?>
      <li><a href="admin.php">Admin</a></li>
      <?php endif; ?>
    </ul>
    <div class="nav-right">
      <button class="theme-toggle" id="themeToggle">🌙</button>
      <?php if (isset($_SESSION['username'])): ?>
        <a href="profiel.php" class="profile-btn">
          <div class="profile-avatar"><?= strtoupper(mb_substr($_SESSION['username'], 0, 1)) ?></div>
          Profiel
        </a>
        <a href="logout.php"><button class="btn-nav">Uitloggen</button></a>
      <?php else: ?>
        <a href="login.php"><button class="btn-nav">Inloggen</button></a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- ══════════ PAGE HERO ══════════ -->
<div class="page-hero">
  <div class="page-hero-eyebrow"><span></span><?= $totalCount ?> recepten beschikbaar</div>
  <h1>Ontdek alle<br><em>recepten</em></h1>
  <p>Filter op categorie, keuken of bereidingstijd en vind precies wat je zoekt.</p>
</div>

<!-- ══════════ QUICK FILTER PILLS ══════════ -->
<div class="quick-filters" id="quickFilters">
  <button class="qpill active" data-quick="all">🍽️ Alle recepten</button>
  <?php foreach ($categories as $cat): ?>
  <button class="qpill" data-quick="cat:<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></button>
  <?php endforeach; ?>
  <button class="qpill" data-quick="time:15">⚡ Snel (&lt;15 min)</button>
  <button class="qpill" data-quick="time:30">🕐 Onder 30 min</button>
  <button class="qpill" data-quick="kcal:500">🥗 Licht (&lt;500 kcal)</button>
</div>

<!-- ══════════ MAIN LAYOUT ══════════ -->
<div class="main-layout">

  <!-- ── SIDEBAR ── -->
  <aside class="sidebar">
    <div class="sidebar-title">
      Filters
      <button class="clear-btn" id="clearAllBtn">Alles wissen</button>
    </div>

    <!-- Soort gerecht -->
    <div class="filter-group">
      <span class="filter-group-label">Soort gerecht</span>
      <label class="filter-item">
        <input type="radio" name="category" value=""> Alle categorieën
        <span class="filter-item-count"><?= $totalCount ?></span>
      </label>
      <?php foreach ($categories as $cat):
        $cnt = count(array_filter($recipes, fn($r) => $r['category'] === $cat));
      ?>
      <label class="filter-item">
        <input type="radio" name="category" value="<?= htmlspecialchars($cat) ?>">
        <?= htmlspecialchars($cat) ?>
        <span class="filter-item-count"><?= $cnt ?></span>
      </label>
      <?php endforeach; ?>
    </div>

    <hr class="sidebar-divider">

    <!-- Land / keuken -->
    <div class="filter-group">
      <span class="filter-group-label">Keuken</span>
      <label class="filter-item">
        <input type="radio" name="country" value=""> Alle keukens
      </label>
      <?php foreach ($countries as $c):
        $cnt = count(array_filter($recipes, fn($r) => $r['country'] === $c));
      ?>
      <label class="filter-item">
        <input type="radio" name="country" value="<?= htmlspecialchars($c) ?>">
        <?= htmlspecialchars($c) ?>
        <span class="filter-item-count"><?= $cnt ?></span>
      </label>
      <?php endforeach; ?>
    </div>

    <hr class="sidebar-divider">

    <!-- Bereidingstijd -->
    <div class="filter-group">
      <span class="filter-group-label">Max. bereidingstijd</span>
      <div class="range-wrap">
        <div class="range-labels">
          <span>0 min</span>
          <span id="timeLabel">Alle</span>
        </div>
        <input type="range" id="timeRange" min="0" max="120" step="5" value="120">
      </div>
    </div>

    <hr class="sidebar-divider">

    <!-- Calorieën -->
    <div class="filter-group">
      <span class="filter-group-label">Max. calorieën</span>
      <div class="range-wrap">
        <div class="range-labels">
          <span>0 kcal</span>
          <span id="kcalLabel">Alle</span>
        </div>
        <input type="range" id="kcalRange" min="0" max="1200" step="50" value="1200">
      </div>
    </div>

    <hr class="sidebar-divider">

    <button class="apply-btn" id="applyBtn">Filters toepassen</button>
  </aside>

  <!-- ── CONTENT ── -->
  <div class="content-area">

    <!-- Search -->
    <div class="search-bar">
      <span class="search-icon">🔍</span>
      <input type="search" id="searchInput" placeholder="Zoek op naam of ingrediënt…">
      <span class="kbd">Enter</span>
    </div>

    <!-- Toolbar -->
    <div class="toolbar">
      <div class="toolbar-left">
        <span class="results-count"><strong id="countDisplay">0</strong> recepten</span>
        <div class="active-tags" id="activeTags"></div>
      </div>
      <div class="toolbar-right">
        <div class="view-toggle">
          <button class="view-btn active" id="gridViewBtn" title="Rasterweergave">⊞</button>
          <button class="view-btn" id="listViewBtn" title="Lijstweergave">☰</button>
        </div>
        <select class="sort-select" id="sortSelect">
          <option value="default">Standaard</option>
          <option value="time-asc">Snelste eerst</option>
          <option value="time-desc">Langste eerst</option>
          <option value="kcal-asc">Minste kcal</option>
          <option value="kcal-desc">Meeste kcal</option>
          <option value="alpha">A → Z</option>
        </select>
      </div>
    </div>

    <!-- Grid -->
    <div class="recipes-grid" id="recipesGrid"></div>

    <!-- Load more -->
    <div class="load-more-wrap" id="loadMoreWrap" style="display:none">
      <button class="btn-load-more" id="loadMoreBtn">Meer laden</button>
      <div class="progress-bar-wrap">
        <div class="progress-label" id="progressLabel"></div>
        <div class="progress-bar"><div class="progress-fill" id="progressFill"></div></div>
      </div>
    </div>

  </div><!-- end content-area -->
</div><!-- end main-layout -->

<!-- ══════════ FOOTER ══════════ -->
<footer>
  <div class="footer-inner">
    <div class="footer-logo">
      <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="14" cy="18" r="10" stroke="currentColor" stroke-width="2" fill="none"/>
        <path d="M24 18h6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        <path d="M14 4 C10 4, 7 7, 14 10 C21 7, 18 4, 14 4Z" fill="currentColor" opacity=".7"/>
      </svg>
      Kookgemak
    </div>
    <p class="footer-copy">© <?= date('Y') ?> Kookgemak. Alle rechten voorbehouden.</p>
  </div>
</footer>

<script>
// ══════════════════════════════════════
// DATA
// ══════════════════════════════════════
const ALL_RECIPES = <?= json_encode($recipes, JSON_UNESCAPED_UNICODE) ?>;

const PER_PAGE   = 12;
let   page       = 1;
let   filtered   = [...ALL_RECIPES];
let   isListView = false;
const LOGGED_IN = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
let   favs      = LOGGED_IN
    ? <?= json_encode($dbFavIds) ?>
    : JSON.parse(localStorage.getItem('kookgemak-favs') || '[]');

// ══════════════════════════════════════
// FILTER STATE
// ══════════════════════════════════════
let state = {
  search:   '',
  category: '',
  country:  '',
  maxTime:  120,
  maxKcal:  1200,
  sort:     'default',
};

// ══════════════════════════════════════
// FILTER + RENDER
// ══════════════════════════════════════
function applyFilters(reset = true) {
  if (reset) page = 1;

  filtered = ALL_RECIPES.filter(r => {
    if (state.search && !r.title.toLowerCase().includes(state.search.toLowerCase()) &&
        !r.description.toLowerCase().includes(state.search.toLowerCase())) return false;
    if (state.category && r.category !== state.category) return false;
    if (state.country  && r.country  !== state.country)  return false;
    if (r.time > state.maxTime)  return false;
    if (r.kcal > state.maxKcal)  return false;
    return true;
  });

  // Sort
  switch (state.sort) {
    case 'time-asc':   filtered.sort((a,b) => a.time - b.time); break;
    case 'time-desc':  filtered.sort((a,b) => b.time - a.time); break;
    case 'kcal-asc':   filtered.sort((a,b) => a.kcal - b.kcal); break;
    case 'kcal-desc':  filtered.sort((a,b) => b.kcal - a.kcal); break;
    case 'alpha':      filtered.sort((a,b) => a.title.localeCompare(b.title)); break;
  }

  renderGrid(reset);
  updateActiveTags();
  updateProgress();
}

function renderGrid(reset) {
  const grid = document.getElementById('recipesGrid');
  if (reset) grid.innerHTML = '';

  const paged = filtered.slice(0, page * PER_PAGE);

  if (filtered.length === 0) {
    grid.innerHTML = `
      <div class="empty-state">
        <div class="empty-state-icon">🍽️</div>
        <h3>Geen recepten gevonden</h3>
        <p>Probeer andere filters of een andere zoekterm.</p>
      </div>`;
    document.getElementById('loadMoreWrap').style.display = 'none';
    document.getElementById('countDisplay').textContent = '0';
    return;
  }

  if (reset) {
    paged.forEach((r, i) => {
      const el = buildCard(r);
      el.style.animationDelay = (i % PER_PAGE * 0.04) + 's';
      grid.appendChild(el);
    });
  } else {
    // appending next page
    const prev = (page - 1) * PER_PAGE;
    filtered.slice(prev, page * PER_PAGE).forEach((r, i) => {
      const el = buildCard(r);
      el.style.animationDelay = (i * 0.04) + 's';
      grid.appendChild(el);
    });
  }

  document.getElementById('countDisplay').textContent = filtered.length;
  document.getElementById('loadMoreWrap').style.display =
    page * PER_PAGE < filtered.length ? 'block' : 'none';
}

function buildCard(r) {
  const isFav = favs.includes(r.id);
  const el = document.createElement('article');
  el.className = 'recipe-card';
  if (isListView) el.classList.add('list-item');

  el.innerHTML = `
    <div class="card-img-wrap">
      <img class="card-img" src="${r.img}" alt="${esc(r.title)}" loading="lazy">
      <span class="card-badge">${esc(r.category)}</span>
      <button class="card-fav ${isFav ? 'active' : ''}" data-id="${r.id}" title="Favoriet">${isFav ? '❤️' : '🤍'}</button>
    </div>
    <div class="card-body">
      <div class="card-country">🌍 ${esc(r.country)}</div>
      <div class="card-title">${esc(r.title)}</div>
      <div class="card-desc">${esc(r.description)}</div>
      <div class="card-meta">
        <span class="tag">⏱ ${r.time} min</span>
        <span class="tag">🔥 ${r.kcal} kcal</span>
        <span class="tag">👥 4 pers.</span>
      </div>
      <div class="card-actions">
        <button class="btn-view" onclick="window.location.href='detail.php?id=${r.id}'">Bekijk recept →</button>
      </div>
    </div>`;

// Favourite toggle
  el.querySelector('.card-fav').addEventListener('click', async e => {
    e.stopPropagation();
    const id  = parseInt(e.currentTarget.dataset.id);
    const btn = e.currentTarget;

    if (LOGGED_IN) {
      const res  = await fetch('favoriet.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ gerecht_id: id })
      });
      const data = await res.json();
      if (!data.ok) return;
      if (data.action === 'removed') {
        favs = favs.filter(f => f !== id);
        btn.textContent = '🤍'; btn.classList.remove('active');
      } else {
        favs.push(id);
        btn.textContent = '❤️'; btn.classList.add('active');
      }
    } else {
      if (favs.includes(id)) {
        favs = favs.filter(f => f !== id);
        btn.textContent = '🤍'; btn.classList.remove('active');
      } else {
        favs.push(id);
        btn.textContent = '❤️'; btn.classList.add('active');
      }
      localStorage.setItem('kookgemak-favs', JSON.stringify(favs));
    }
  });

  return el;
}

// ══════════════════════════════════════
// ACTIVE TAGS

// ══════════════════════════════════════
// ACTIVE TAGS
// ══════════════════════════════════════
function updateActiveTags() {
  const wrap = document.getElementById('activeTags');
  wrap.innerHTML = '';
  const add = (label, key) => {
    const tag = document.createElement('span');
    tag.className = 'active-tag';
    tag.innerHTML = `${label} <button onclick="clearFilter('${key}')">✕</button>`;
    wrap.appendChild(tag);
  };
  if (state.search)   add(`"${state.search}"`, 'search');
  if (state.category) add(state.category, 'category');
  if (state.country)  add(state.country, 'country');
  if (state.maxTime  < 120)  add(`≤ ${state.maxTime} min`, 'time');
  if (state.maxKcal  < 1200) add(`≤ ${state.maxKcal} kcal`, 'kcal');
}

function clearFilter(key) {
  if (key === 'search')   { state.search = ''; document.getElementById('searchInput').value = ''; }
  if (key === 'category') { state.category = ''; document.querySelector('input[name="category"][value=""]').checked = true; }
  if (key === 'country')  { state.country  = ''; document.querySelector('input[name="country"][value=""]').checked  = true; }
  if (key === 'time')     { state.maxTime = 120;  document.getElementById('timeRange').value = 120; updateTimeLabel(); }
  if (key === 'kcal')     { state.maxKcal = 1200; document.getElementById('kcalRange').value = 1200; updateKcalLabel(); }
  applyFilters();
}

// ══════════════════════════════════════
// PROGRESS
// ══════════════════════════════════════
function updateProgress() {
  const shown = Math.min(page * PER_PAGE, filtered.length);
  const pct   = filtered.length ? Math.round(shown / filtered.length * 100) : 0;
  document.getElementById('progressLabel').textContent = `${shown} van ${filtered.length} getoond`;
  document.getElementById('progressFill').style.width  = pct + '%';
}

// ══════════════════════════════════════
// RANGE LABELS
// ══════════════════════════════════════
function updateTimeLabel() {
  const v = parseInt(document.getElementById('timeRange').value);
  document.getElementById('timeLabel').textContent = v >= 120 ? 'Alle' : `≤ ${v} min`;
  state.maxTime = v >= 120 ? 9999 : v;
}
function updateKcalLabel() {
  const v = parseInt(document.getElementById('kcalRange').value);
  document.getElementById('kcalLabel').textContent = v >= 1200 ? 'Alle' : `≤ ${v} kcal`;
  state.maxKcal = v >= 1200 ? 99999 : v;
}

// ══════════════════════════════════════
// QUICK FILTER PILLS
// ══════════════════════════════════════
document.getElementById('quickFilters').addEventListener('click', e => {
  const btn = e.target.closest('.qpill'); if (!btn) return;
  document.querySelectorAll('.qpill').forEach(p => p.classList.remove('active'));
  btn.classList.add('active');

  const q = btn.dataset.quick;
  // reset filters first
  state.category = ''; state.country = ''; state.maxTime = 9999; state.maxKcal = 99999;
  document.querySelectorAll('input[name="category"]')[0].checked = true;
  document.querySelectorAll('input[name="country"]')[0].checked  = true;
  document.getElementById('timeRange').value = 120; updateTimeLabel();
  document.getElementById('kcalRange').value = 1200; updateKcalLabel();

  if (q.startsWith('cat:'))   { state.category = q.slice(4); document.querySelector(`input[name="category"][value="${state.category}"]`).checked = true; }
  if (q === 'time:15')        { state.maxTime  = 15;  document.getElementById('timeRange').value = 15;  updateTimeLabel(); }
  if (q === 'time:30')        { state.maxTime  = 30;  document.getElementById('timeRange').value = 30;  updateTimeLabel(); }
  if (q === 'kcal:500')       { state.maxKcal  = 500; document.getElementById('kcalRange').value = 500; updateKcalLabel(); }

  applyFilters();
});

// ══════════════════════════════════════
// EVENTS
// ══════════════════════════════════════
// Search
document.getElementById('searchInput').addEventListener('input', e => {
  state.search = e.target.value.trim();
  applyFilters();
});

// Sidebar radios
document.querySelectorAll('input[name="category"]').forEach(r =>
  r.addEventListener('change', () => { state.category = r.value; applyFilters(); }));
document.querySelectorAll('input[name="country"]').forEach(r =>
  r.addEventListener('change', () => { state.country  = r.value; applyFilters(); }));

// Ranges (live)
document.getElementById('timeRange').addEventListener('input', () => { updateTimeLabel(); applyFilters(); });
document.getElementById('kcalRange').addEventListener('input', () => { updateKcalLabel(); applyFilters(); });

// Apply button
document.getElementById('applyBtn').addEventListener('click', () => applyFilters());

// Clear all
document.getElementById('clearAllBtn').addEventListener('click', () => {
  state = { search:'', category:'', country:'', maxTime:9999, maxKcal:99999, sort:'default' };
  document.getElementById('searchInput').value = '';
  document.querySelectorAll('input[name="category"]')[0].checked = true;
  document.querySelectorAll('input[name="country"]')[0].checked  = true;
  document.getElementById('timeRange').value = 120; updateTimeLabel();
  document.getElementById('kcalRange').value = 1200; updateKcalLabel();
  document.getElementById('sortSelect').value = 'default';
  document.querySelectorAll('.qpill').forEach((p,i) => p.classList.toggle('active', i===0));
  applyFilters();
});

// Sort
document.getElementById('sortSelect').addEventListener('change', e => {
  state.sort = e.target.value;
  applyFilters();
});

// Load more
document.getElementById('loadMoreBtn').addEventListener('click', () => {
  page++;
  renderGrid(false);
  updateProgress();
});

// View toggle
document.getElementById('gridViewBtn').addEventListener('click', () => {
  isListView = false;
  document.getElementById('recipesGrid').classList.remove('list-view');
  document.getElementById('gridViewBtn').classList.add('active');
  document.getElementById('listViewBtn').classList.remove('active');
});
document.getElementById('listViewBtn').addEventListener('click', () => {
  isListView = true;
  document.getElementById('recipesGrid').classList.add('list-view');
  document.getElementById('listViewBtn').classList.add('active');
  document.getElementById('gridViewBtn').classList.remove('active');
});

// ══════════════════════════════════════
// DARK MODE
// ══════════════════════════════════════
const html   = document.documentElement;
const toggle = document.getElementById('themeToggle');
const apply  = t => { html.setAttribute('data-theme',t); toggle.textContent = t==='dark'?'☀️':'🌙'; localStorage.setItem('kookgemak-theme',t); };
const saved  = localStorage.getItem('kookgemak-theme');
if (saved) apply(saved);
else if (window.matchMedia('(prefers-color-scheme: dark)').matches) apply('dark');
toggle.addEventListener('click', () => apply(html.getAttribute('data-theme')==='dark'?'light':'dark'));

// ══════════════════════════════════════
// HELPERS
// ══════════════════════════════════════
function esc(t) {
  return String(t).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ══════════════════════════════════════
// INIT
// ══════════════════════════════════════
updateTimeLabel();
updateKcalLabel();
applyFilters();
</script>
</body>
</html>