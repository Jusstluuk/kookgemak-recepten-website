<?php
session_start();
require 'db_connect.php';
 
$sql = "
    SELECT 
        g.id, g.titel, g.beschrijving, g.duur, g.kcal, g.image,
        c.naam AS category, l.naam AS country
    FROM gerechten g
    JOIN categorieen c ON g.categorie_id = c.id
    JOIN landen l ON g.country_id = l.id
";
 
$result = $conn->query($sql);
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
 
$conn->close();
 
// Pick two featured recipes for the mid-page sections
$featured1 = $recipes[0] ?? null;
$featured2 = $recipes[1] ?? null;
?>
<!DOCTYPE html>
<html lang="nl" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kookgemak — Lekker koken, elke dag</title>
 
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
 
  <style>
    /* ═══════════════════════════════════════
       TOKENS & THEME
    ═══════════════════════════════════════ */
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
      --shadow:  0 8px 40px rgba(26,18,8,0.10);
      --r: 16px;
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
 
    /* ═══════════════════════════════════════
       RESET & BASE
    ═══════════════════════════════════════ */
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
    a { color: inherit; text-decoration: none; }
 
    /* ═══════════════════════════════════════
       NAV
    ═══════════════════════════════════════ */
    nav {
      position: fixed; top: 0; left: 0; right: 0; z-index: 100;
      background: var(--nav-bg);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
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
      font-size: 1.5rem; font-weight: 900;
      color: var(--accent);
      letter-spacing: -0.5px;
    }
    .nav-logo svg { width: 32px; height: 32px; }
    .nav-links {
      display: flex; align-items: center; gap: 28px;
      list-style: none;
    }
    .nav-links a {
      font-size: .9rem; font-weight: 500; letter-spacing: .3px;
      color: var(--muted); transition: color .2s;
    }
    .nav-links a:hover { color: var(--accent); }
    .nav-right { display: flex; align-items: center; gap: 12px; }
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
    .theme-toggle {
      width: 40px; height: 40px; border-radius: 50%;
      border: 1.5px solid var(--border);
      background: var(--card); cursor: pointer;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem;
      transition: background .25s, border-color .25s, transform .2s;
    }
    .theme-toggle:hover { transform: rotate(20deg); }
 
    /* ═══════════════════════════════════════
       HERO
    ═══════════════════════════════════════ */
    .hero {
      min-height: 100vh;
      display: flex; flex-direction: column;
      align-items: center; justify-content: center;
      text-align: center;
      padding: 100px 24px 60px;
      background: radial-gradient(ellipse 80% 60% at 50% 0%, rgba(201,79,30,.12) 0%, transparent 70%),
                  var(--cream);
      position: relative; overflow: hidden;
    }
    .hero::before {
      content: '';
      position: absolute; inset: 0; z-index: 0;
      background-image:
        radial-gradient(circle at 15% 80%, rgba(201,79,30,.08) 0%, transparent 40%),
        radial-gradient(circle at 85% 20%, rgba(224,123,57,.07) 0%, transparent 35%);
    }
    .hero-eyebrow {
      position: relative; z-index: 1;
      display: inline-flex; align-items: center; gap: 8px;
      background: var(--warm); border: 1px solid var(--border);
      padding: 6px 16px; border-radius: 999px;
      font-size: .8rem; font-weight: 500; color: var(--muted);
      letter-spacing: .8px; text-transform: uppercase;
      margin-bottom: 22px;
      animation: fadeUp .7s ease both;
    }
    .hero-eyebrow span { width: 6px; height: 6px; border-radius: 50%; background: var(--accent); }
    .hero-title {
      position: relative; z-index: 1;
      font-family: 'Playfair Display', serif;
      font-size: clamp(3rem, 8vw, 6.5rem);
      font-weight: 900;
      line-height: 1.02;
      letter-spacing: -2px;
      color: var(--text);
      margin-bottom: 24px;
      animation: fadeUp .7s .1s ease both;
    }
    .hero-title em {
      font-style: italic; color: var(--accent);
      display: block;
    }
    .hero-sub {
      position: relative; z-index: 1;
      font-size: 1.1rem; color: var(--muted); font-weight: 300;
      max-width: 480px; line-height: 1.7;
      margin-bottom: 36px;
      animation: fadeUp .7s .2s ease both;
    }
    .hero-cta {
      position: relative; z-index: 1;
      display: flex; gap: 12px; flex-wrap: wrap; justify-content: center;
      animation: fadeUp .7s .3s ease both;
    }
    .btn-primary {
      padding: 14px 32px; border-radius: 999px;
      background: var(--accent); color: #fff;
      font-size: 1rem; font-weight: 500;
      border: none; cursor: pointer;
      transition: background .2s, transform .15s, box-shadow .2s;
      box-shadow: 0 4px 20px rgba(201,79,30,.35);
    }
    .btn-primary:hover { background: var(--accent2); transform: translateY(-2px); box-shadow: 0 8px 28px rgba(201,79,30,.45); }
    .btn-outline {
      padding: 14px 32px; border-radius: 999px;
      background: transparent; color: var(--text);
      font-size: 1rem; font-weight: 500;
      border: 1.5px solid var(--border); cursor: pointer;
      transition: border-color .2s, color .2s, transform .15s;
    }
    .btn-outline:hover { border-color: var(--accent); color: var(--accent); transform: translateY(-2px); }
    .hero-scroll-hint {
      position: relative; z-index: 1;
      margin-top: 60px; display: flex; flex-direction: column; align-items: center; gap: 6px;
      color: var(--muted); font-size: .78rem; letter-spacing: .6px; text-transform: uppercase;
      animation: fadeUp .7s .5s ease both;
    }
    .scroll-line {
      width: 1px; height: 48px;
      background: linear-gradient(to bottom, var(--accent), transparent);
      animation: scrollPulse 1.8s ease-in-out infinite;
    }
    @keyframes scrollPulse {
      0%, 100% { opacity: .4; transform: scaleY(1); }
      50% { opacity: 1; transform: scaleY(1.15); }
    }
 
    /* ═══════════════════════════════════════
       CAROUSEL SECTION
    ═══════════════════════════════════════ */
    .carousel-section {
      padding: 80px 0 100px;
      overflow: hidden;
    }
    .section-header {
      max-width: 1200px; margin: 0 auto 48px;
      padding: 0 24px;
      display: flex; align-items: flex-end; justify-content: space-between;
      gap: 16px;
    }
    .section-label {
      font-size: .78rem; font-weight: 500; letter-spacing: 1.2px;
      text-transform: uppercase; color: var(--accent);
      margin-bottom: 8px;
    }
    .section-title {
      font-family: 'Playfair Display', serif;
      font-size: clamp(1.8rem, 4vw, 2.8rem);
      font-weight: 700; color: var(--text);
      letter-spacing: -1px; line-height: 1.1;
    }
    .section-link {
      color: var(--accent); font-size: .9rem; font-weight: 500;
      border-bottom: 1px solid var(--accent); padding-bottom: 2px;
      white-space: nowrap; flex-shrink: 0;
      transition: color .2s, border-color .2s;
    }
    .section-link:hover { color: var(--accent2); border-color: var(--accent2); }
 
    /* Infinite scroll track */
    .carousel-track-wrap {
      width: 100%; overflow: hidden;
      cursor: grab; user-select: none;
    }
    .carousel-track-wrap:active { cursor: grabbing; }
    .carousel-track {
      display: flex; gap: 20px;
      width: max-content;
      animation: scrollTrack 40s linear infinite;
      will-change: transform;
    }
    .carousel-track:hover { animation-play-state: paused; }
    @keyframes scrollTrack {
      from { transform: translateX(0); }
      to   { transform: translateX(-50%); }
    }
    .recipe-card {
      width: 300px; flex-shrink: 0;
      background: var(--card);
      border-radius: var(--r);
      overflow: hidden;
      border: 1px solid var(--border);
      transition: transform .3s, box-shadow .3s;
      cursor: pointer;
    }
    .recipe-card:hover {
      transform: translateY(-6px);
      box-shadow: var(--shadow);
    }
    .recipe-card-img {
      width: 100%; height: 190px; object-fit: cover;
      transition: transform .5s;
    }
    .recipe-card:hover .recipe-card-img { transform: scale(1.04); }
    .recipe-card-img-wrap { overflow: hidden; }
    .recipe-card-body { padding: 18px 20px 22px; }
    .recipe-card-cat {
      font-size: .73rem; font-weight: 500; letter-spacing: .8px;
      text-transform: uppercase; color: var(--accent);
      margin-bottom: 6px;
    }
    .recipe-card-title {
      font-family: 'Playfair Display', serif;
      font-size: 1.1rem; font-weight: 700;
      color: var(--text); margin-bottom: 12px;
      line-height: 1.3;
    }
    .recipe-card-meta {
      display: flex; gap: 10px; flex-wrap: wrap;
    }
    .tag {
      display: inline-flex; align-items: center; gap: 4px;
      background: var(--warm); border: 1px solid var(--border);
      border-radius: 6px; padding: 4px 9px;
      font-size: .76rem; color: var(--muted); font-weight: 500;
    }
 
    /* ═══════════════════════════════════════
       FEATURE SECTIONS (fade-in)
    ═══════════════════════════════════════ */
    .feature-section {
      max-width: 1200px; margin: 0 auto;
      padding: 80px 24px;
    }
    .feature-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 60px;
      align-items: center;
    }
    .feature-row.reverse { direction: rtl; }
    .feature-row.reverse > * { direction: ltr; }
 
    .feature-img-wrap {
      position: relative; border-radius: 20px; overflow: hidden;
      box-shadow: var(--shadow);
      opacity: 0; transform: translateX(-48px);
      transition: opacity .9s ease, transform .9s ease;
    }
    .feature-row.reverse .feature-img-wrap {
      transform: translateX(48px);
    }
    .feature-img-wrap.visible {
      opacity: 1; transform: translateX(0);
    }
    .feature-img-wrap img {
      width: 100%; height: 460px; object-fit: cover;
      display: block;
    }
    .feature-img-badge {
      position: absolute; bottom: 20px; left: 20px;
      background: rgba(26,18,8,.75); backdrop-filter: blur(8px);
      color: #fff; padding: 10px 16px; border-radius: 10px;
      font-size: .8rem; font-weight: 500;
    }
 
    .feature-text {
      opacity: 0; transform: translateY(32px);
      transition: opacity .9s .15s ease, transform .9s .15s ease;
    }
    .feature-text.visible { opacity: 1; transform: translateY(0); }
 
    .feature-eyebrow {
      display: inline-block;
      font-size: .78rem; font-weight: 500; letter-spacing: 1.2px;
      text-transform: uppercase; color: var(--accent);
      margin-bottom: 14px;
    }
    .feature-heading {
      font-family: 'Playfair Display', serif;
      font-size: clamp(1.8rem, 3.5vw, 2.6rem);
      font-weight: 700; line-height: 1.12;
      letter-spacing: -1px; color: var(--text);
      margin-bottom: 18px;
    }
    .feature-heading em { font-style: italic; color: var(--accent); }
    .feature-body {
      font-size: 1rem; color: var(--muted); line-height: 1.8;
      font-weight: 300; margin-bottom: 28px;
    }
 
    /* ═══════════════════════════════════════
       DIVIDER
    ═══════════════════════════════════════ */
    .divider {
      max-width: 1200px; margin: 0 auto;
      border: none; border-top: 1px solid var(--border);
    }
 
    /* ═══════════════════════════════════════
       STATS BAR
    ═══════════════════════════════════════ */
    .stats-bar {
      background: var(--accent);
      padding: 40px 24px;
    }
    .stats-inner {
      max-width: 1200px; margin: 0 auto;
      display: flex; justify-content: space-around;
      flex-wrap: wrap; gap: 32px;
    }
    .stat-item { text-align: center; color: #fff; }
    .stat-num {
      font-family: 'Playfair Display', serif;
      font-size: 2.8rem; font-weight: 900; line-height: 1;
      display: block; margin-bottom: 4px;
    }
    .stat-label { font-size: .85rem; opacity: .8; letter-spacing: .5px; }
 
    /* ═══════════════════════════════════════
       FOOTER
    ═══════════════════════════════════════ */
    footer {
      background: var(--warm);
      border-top: 1px solid var(--border);
      padding: 60px 24px 36px;
      transition: background .35s, border-color .35s;
    }
    .footer-inner {
      max-width: 1200px; margin: 0 auto;
      display: grid;
      grid-template-columns: 2fr 1fr 1fr 1fr;
      gap: 48px;
    }
    .footer-brand .nav-logo { margin-bottom: 14px; font-size: 1.3rem; }
    .footer-brand p { font-size: .9rem; color: var(--muted); line-height: 1.7; max-width: 260px; }
    .footer-socials {
      display: flex; gap: 10px; margin-top: 20px;
    }
    .social-btn {
      width: 38px; height: 38px; border-radius: 10px;
      background: var(--card); border: 1px solid var(--border);
      display: flex; align-items: center; justify-content: center;
      font-size: 1rem; transition: background .2s, transform .2s, border-color .2s;
      cursor: pointer; text-decoration: none; color: var(--text);
    }
    .social-btn:hover { background: var(--accent); color: #fff; border-color: var(--accent); transform: translateY(-2px); }
 
    .footer-col h4 {
      font-family: 'Playfair Display', serif;
      font-size: 1rem; font-weight: 700; margin-bottom: 16px;
      color: var(--text);
    }
    .footer-col ul { list-style: none; display: flex; flex-direction: column; gap: 10px; }
    .footer-col ul li a {
      font-size: .88rem; color: var(--muted);
      transition: color .2s;
    }
    .footer-col ul li a:hover { color: var(--accent); }
    .footer-bottom {
      max-width: 1200px; margin: 40px auto 0;
      padding-top: 24px; border-top: 1px solid var(--border);
      display: flex; justify-content: space-between; align-items: center;
      flex-wrap: wrap; gap: 12px;
    }
    .footer-bottom p { font-size: .82rem; color: var(--muted); }
 
    /* ═══════════════════════════════════════
       ANIMATIONS
    ═══════════════════════════════════════ */
    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(24px); }
      to   { opacity: 1; transform: translateY(0); }
    }
 
    /* ═══════════════════════════════════════
       RESPONSIVE
    ═══════════════════════════════════════ */
    @media (max-width: 900px) {
      .feature-row { grid-template-columns: 1fr; gap: 32px; }
      .feature-row.reverse { direction: ltr; }
      .footer-inner { grid-template-columns: 1fr 1fr; }
      .nav-links { display: none; }
    }
    @media (max-width: 600px) {
      .footer-inner { grid-template-columns: 1fr; }
      .section-header { flex-direction: column; align-items: flex-start; }
    }
  </style>
</head>
<body>
 
<!-- ═══════════ NAV ═══════════ -->
<nav>
  <div class="nav-inner">
    <a href="index.php" class="nav-logo">
      <!-- Pan/chef logo SVG -->
      <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="14" cy="18" r="10" stroke="currentColor" stroke-width="2" fill="none"/>
        <path d="M24 18h6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        <path d="M14 4 C10 4, 7 7, 14 10 C21 7, 18 4, 14 4Z" fill="currentColor" opacity=".7"/>
      </svg>
      Kookgemak
    </a>
 
    <ul class="nav-links">
      <li><a href="index.php">Recepten</a></li>
      <li><a href="#features">Ontdekken</a></li>
      <?php if (isset($_SESSION['username']) && strtolower($_SESSION['username']) === 'admin'): ?>
      <li><a href="admin.php">Admin</a></li>
      <?php endif; ?>
    </ul>
 
    <div class="nav-right">
      <button class="theme-toggle" id="themeToggle" aria-label="Toggle dark mode">🌙</button>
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
 
<!-- ═══════════ HERO ═══════════ -->
<section class="hero">
  <div class="hero-eyebrow">
    <span></span>
    Jouw nieuwe favoriete receptensite
  </div>
  <h1 class="hero-title">
    Lekker koken,<br>
    <em>elke dag weer</em>
  </h1>
  <p class="hero-sub">
    Van snelle doordeweekse maaltijden tot bijzondere weekendrecepten — 
    alles wat je nodig hebt om elke avond iets heerlijks op tafel te zetten.
  </p>
  <div class="hero-cta">
    <a href="#recepten"><button class="btn-primary">Recepten bekijken</button></a>
    <?php if (!isset($_SESSION['username'])): ?>
    <a href="register.php"><button class="btn-outline">Gratis registreren</button></a>
    <?php endif; ?>
  </div>
  <div class="hero-scroll-hint">
    <div class="scroll-line"></div>
    <span>Scroll</span>
  </div>
</section>
 
<!-- ═══════════ CAROUSEL ═══════════ -->
<section class="carousel-section" id="recepten">
  <div class="section-header">
    <div>
      <div class="section-label">Uitgelicht</div>
      <h2 class="section-title">Populaire recepten</h2>
    </div>
    <a href="recepten.php" class="section-link">Alle recepten →</a>
  </div>
 
  <div class="carousel-track-wrap">
    <div class="carousel-track" id="carouselTrack">
      <?php
      // Render cards twice for seamless infinite scroll
      $all = array_merge($recipes, $recipes);
      foreach ($all as $r): ?>
      <div class="recipe-card" onclick="window.location.href='detail.php?id=<?= $r['id'] ?>'">
        <div class="recipe-card-img-wrap">
          <img class="recipe-card-img" src="<?= htmlspecialchars($r['img']) ?>" alt="<?= htmlspecialchars($r['title']) ?>" loading="lazy">
        </div>
        <div class="recipe-card-body">
          <div class="recipe-card-cat"><?= htmlspecialchars($r['category']) ?> · <?= htmlspecialchars($r['country']) ?></div>
          <div class="recipe-card-title"><?= htmlspecialchars($r['title']) ?></div>
          <div class="recipe-card-meta">
            <span class="tag">⏱ <?= $r['time'] ?> min</span>
            <span class="tag">🔥 <?= $r['kcal'] ?> kcal</span>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
 
<!-- ═══════════ STATS BAR ═══════════ -->
<div class="stats-bar">
  <div class="stats-inner">
    <div class="stat-item">
      <span class="stat-num"><?= count($recipes) ?>+</span>
      <span class="stat-label">Recepten</span>
    </div>
    <div class="stat-item">
      <span class="stat-num">4</span>
      <span class="stat-label">Keukens</span>
    </div>
    <div class="stat-item">
      <span class="stat-num">15</span>
      <span class="stat-label">Min gemiddeld</span>
    </div>
    <div class="stat-item">
      <span class="stat-num">100%</span>
      <span class="stat-label">Zelfgemaakt</span>
    </div>
  </div>
</div>
 
<!-- ═══════════ FEATURES ═══════════ -->
<section id="features">
 
  <?php if ($featured1): ?>
  <!-- Feature 1: image LEFT, text RIGHT -->
  <div class="feature-section">
    <div class="feature-row">
      <div class="feature-img-wrap fade-in-left">
        <img src="<?= htmlspecialchars($featured1['img']) ?>" alt="<?= htmlspecialchars($featured1['title']) ?>">
        <div class="feature-img-badge">
          ⏱ <?= $featured1['time'] ?> min &nbsp;·&nbsp; 🔥 <?= $featured1['kcal'] ?> kcal
        </div>
      </div>
      <div class="feature-text fade-in-up">
        <span class="feature-eyebrow">Recept van de week</span>
        <h2 class="feature-heading">
          <?= htmlspecialchars($featured1['title']) ?><br>
          <em>— een aanrader</em>
        </h2>
        <p class="feature-body">
          <?= htmlspecialchars(mb_substr($featured1['description'], 0, 280)) ?>…<br><br>
          <!-- ✏️ Verander deze tekst naar wat je wilt -->
          Een recept vol smaak, perfect voor het hele gezin. Gebruik verse ingrediënten voor het beste resultaat.
        </p>
        <a href="detail.php?id=<?= $featured1['id'] ?>"><button class="btn-primary">Bekijk recept</button></a>
      </div>
    </div>
  </div>
  <?php endif; ?>
 
  <hr class="divider">
 
  <?php if ($featured2): ?>
  <!-- Feature 2: image RIGHT, text LEFT -->
  <div class="feature-section">
    <div class="feature-row reverse">
      <div class="feature-img-wrap fade-in-right">
        <img src="<?= htmlspecialchars($featured2['img']) ?>" alt="<?= htmlspecialchars($featured2['title']) ?>">
        <div class="feature-img-badge">
          ⏱ <?= $featured2['time'] ?> min &nbsp;·&nbsp; 🔥 <?= $featured2['kcal'] ?> kcal
        </div>
      </div>
      <div class="feature-text fade-in-up">
        <span class="feature-eyebrow">Chef's keuze</span>
        <h2 class="feature-heading">
          <?= htmlspecialchars($featured2['title']) ?><br>
          <em>— klassiek recept</em>
        </h2>
        <p class="feature-body">
          <?= htmlspecialchars(mb_substr($featured2['description'], 0, 280)) ?>…<br><br>
          <!-- ✏️ Verander deze tekst naar wat je wilt -->
          Dit gerecht is een tijdloze klassieker. Eenvoudig te bereiden maar indrukwekkend op het bord.
        </p>
        <a href="detail.php?id=<?= $featured2['id'] ?>"><button class="btn-primary">Bekijk recept</button></a>
      </div>
    </div>
  </div>
  <?php endif; ?>
 
</section>
 
<!-- ═══════════ FOOTER ═══════════ -->
<footer>
  <div class="footer-inner">
    <div class="footer-brand">
      <div class="nav-logo">
        <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
          <circle cx="14" cy="18" r="10" stroke="currentColor" stroke-width="2" fill="none"/>
          <path d="M24 18h6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
          <path d="M14 4 C10 4, 7 7, 14 10 C21 7, 18 4, 14 4Z" fill="currentColor" opacity=".7"/>
        </svg>
        Kookgemak
      </div>
      <p>Elke dag lekker koken met verse, eenvoudige recepten voor iedereen.</p>
      <div class="footer-socials">
        <!-- Vervang de href-links met jouw echte social media profielen -->
        <a href="https://instagram.com/" target="_blank" class="social-btn" title="Instagram">📸</a>
        <a href="https://tiktok.com/" target="_blank" class="social-btn" title="TikTok">🎵</a>
        <a href="https://facebook.com/" target="_blank" class="social-btn" title="Facebook">👤</a>
        <a href="https://youtube.com/" target="_blank" class="social-btn" title="YouTube">▶️</a>
        <a href="https://pinterest.com/" target="_blank" class="social-btn" title="Pinterest">📌</a>
      </div>
    </div>
 
    <div class="footer-col">
      <h4>Recepten</h4>
      <ul>
        <li><a href="index.php">Alle recepten</a></li>
        <li><a href="index.php?category=Ontbijt">Ontbijt</a></li>
        <li><a href="index.php?category=Lunch">Lunch</a></li>
        <li><a href="index.php?category=Hoofdgerecht">Hoofdgerecht</a></li>
        <li><a href="index.php?category=Bijgerecht">Bijgerecht</a></li>
      </ul>
    </div>
 
    <div class="footer-col">
      <h4>Account</h4>
      <ul>
        <li><a href="login.php">Inloggen</a></li>
        <li><a href="register.php">Registreren</a></li>
        <?php if (isset($_SESSION['username']) && strtolower($_SESSION['username']) === 'admin'): ?>
        <li><a href="admin.php">Admin panel</a></li>
        <?php endif; ?>
      </ul>
    </div>
 
    <div class="footer-col">
      <h4>Info</h4>
      <ul>
        <li><a href="#">Over ons</a></li>
        <li><a href="#">Contact</a></li>
        <li><a href="#">Privacy</a></li>
        <li><a href="#">Voorwaarden</a></li>
      </ul>
    </div>
  </div>
 
  <div class="footer-bottom">
    <p>© <?= date('Y') ?> Kookgemak. Alle rechten voorbehouden.</p>
    <p>Gemaakt met ❤️ voor kookliefhebbers</p>
  </div>
</footer>
 
<script>
// ═══════════════════════════════
// DARK MODE
// ═══════════════════════════════
const html    = document.documentElement;
const toggle  = document.getElementById('themeToggle');
 
function applyTheme(theme) {
  html.setAttribute('data-theme', theme);
  toggle.textContent = theme === 'dark' ? '☀️' : '🌙';
  localStorage.setItem('kookgemak-theme', theme);
}
 
// Init from storage or system preference
const saved = localStorage.getItem('kookgemak-theme');
if (saved) {
  applyTheme(saved);
} else if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
  applyTheme('dark');
}
 
toggle.addEventListener('click', () => {
  applyTheme(html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
});
 
// ═══════════════════════════════
// SCROLL ANIMATIONS
// ═══════════════════════════════
const observer = new IntersectionObserver((entries) => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.classList.add('visible');
      observer.unobserve(e.target);
    }
  });
}, { threshold: 0.15 });
 
document.querySelectorAll('.fade-in-left, .fade-in-right, .fade-in-up').forEach(el => {
  // Map class to correct starting transform
  if (el.classList.contains('fade-in-left'))  el.style.transform = 'translateX(-48px)';
  if (el.classList.contains('fade-in-right')) el.style.transform = 'translateX(48px)';
  if (el.classList.contains('fade-in-up'))    el.style.transform = 'translateY(32px)';
  el.style.opacity = '0';
  el.style.transition = 'opacity .9s ease, transform .9s ease';
  observer.observe(el);
});
 
// visible = animate to zero
const styleSheet = document.createElement('style');
styleSheet.textContent = `.visible { opacity: 1 !important; transform: translate(0,0) !important; }`;
document.head.appendChild(styleSheet);
 
// ═══════════════════════════════
// CAROUSEL DRAG
// ═══════════════════════════════
const track = document.getElementById('carouselTrack');
let isDragging = false, startX = 0, scrollLeft = 0;
 
track.addEventListener('mousedown', e => {
  isDragging = true;
  startX = e.pageX - track.offsetLeft;
  scrollLeft = track.scrollLeft;
  track.style.animationPlayState = 'paused';
});
document.addEventListener('mouseup', () => {
  isDragging = false;
  track.style.animationPlayState = 'running';
});
track.addEventListener('mousemove', e => {
  if (!isDragging) return;
  e.preventDefault();
  const x = e.pageX - track.offsetLeft;
  track.style.transform = `translateX(${(x - startX) * .5}px)`;
});
</script>
 
</body>
</html>