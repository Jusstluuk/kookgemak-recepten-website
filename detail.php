<?php
session_start();
include 'db_connect.php';

if (!isset($_GET['id'])) {
    header("Location: recepten.php");
    exit();
}

$id = (int)$_GET['id'];

$stmt = $conn->prepare("
    SELECT g.id, g.titel AS title, g.beschrijving AS description,
           g.duur AS time, g.kcal AS kcal, g.image AS img,
           c.naam AS category, l.naam AS country
    FROM gerechten g
    JOIN categorieen c ON g.categorie_id = c.id
    JOIN landen l     ON g.country_id = l.id
    WHERE g.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$recipe = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$recipe) {
    header("Location: recepten.php");
    exit();
}

// Fetch prev / next for navigation
$prevStmt = $conn->prepare("SELECT id FROM gerechten WHERE id < ? ORDER BY id DESC LIMIT 1");
$prevStmt->bind_param("i", $id);
$prevStmt->execute();
$prev = $prevStmt->get_result()->fetch_assoc();
$prevStmt->close();

$nextStmt = $conn->prepare("SELECT id FROM gerechten WHERE id > ? ORDER BY id ASC LIMIT 1");
$nextStmt->bind_param("i", $id);
$nextStmt->execute();
$next = $nextStmt->get_result()->fetch_assoc();
$nextStmt->close();

// Fetch 3 related recipes (same category, different id)
$relStmt = $conn->prepare("
    SELECT g.id, g.titel AS title, g.image AS img, g.duur AS time, g.kcal AS kcal, c.naam AS category
    FROM gerechten g JOIN categorieen c ON g.categorie_id = c.id
    WHERE g.categorie_id = (SELECT categorie_id FROM gerechten WHERE id = ?)
      AND g.id != ?
    ORDER BY RAND() LIMIT 3
");
$relStmt->bind_param("ii", $id, $id);
$relStmt->execute();
$related = $relStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$relStmt->close();

$conn->close();

// ── Derived values ──────────────────────────────
$servings  = 4;
$kcalPer   = $recipe['kcal'];
$timeTotal = $recipe['time'];
$timePrepEst  = max(5, intval($timeTotal * 0.35));
$timeCookEst  = $timeTotal - $timePrepEst;

// Split description into paragraphs by newline
$descParts = array_filter(array_map('trim', explode("\n", $recipe['description'])));
$descParts = array_values($descParts);
?>
<!DOCTYPE html>
<html lang="nl" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($recipe['title']) ?> — Kookgemak</title>
  <meta name="description" content="<?= htmlspecialchars(mb_substr($recipe['description'], 0, 160)) ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

  <style>
    /* ════════ TOKENS ════════ */
    :root {
      --cream:  #fdf6ee;
      --warm:   #f5ebe0;
      --accent: #c94f1e;
      --accent2:#e07b39;
      --text:   #1a1208;
      --muted:  #7a6a58;
      --card:   #ffffff;
      --border: #e8ddd0;
      --nav-bg: rgba(253,246,238,0.92);
      --shadow: 0 8px 40px rgba(26,18,8,0.10);
      --r:      16px;
    }
    [data-theme="dark"] {
      --cream:  #110e09;
      --warm:   #1c1610;
      --accent: #e06030;
      --accent2:#d48040;
      --text:   #f0e8dc;
      --muted:  #9c8e7e;
      --card:   #1e1912;
      --border: #2e2820;
      --nav-bg: rgba(17,14,9,0.94);
      --shadow: 0 8px 40px rgba(0,0,0,0.45);
    }

    /* ════════ RESET ════════ */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--cream); color: var(--text);
      transition: background .35s, color .35s;
      overflow-x: hidden;
    }
    img { display: block; max-width: 100%; }
    a   { color: inherit; text-decoration: none; }
    button { font-family: inherit; cursor: pointer; }

    /* ════════ NAV ════════ */
    nav {
      position: fixed; top: 0; left: 0; right: 0; z-index: 200;
      background: var(--nav-bg); backdrop-filter: blur(14px);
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
      font-size: 1.4rem; font-weight: 900; color: var(--accent);
    }
    .nav-logo svg { width: 28px; height: 28px; }
    .nav-links { display: flex; gap: 28px; list-style: none; }
    .nav-links a { font-size: .9rem; font-weight: 500; color: var(--muted); transition: color .2s; }
    .nav-links a:hover { color: var(--accent); }
    .nav-right { display: flex; align-items: center; gap: 10px; }
    .btn-nav {
      padding: 8px 20px; border-radius: 999px;
      background: var(--accent); color: #fff;
      font-size: .85rem; font-weight: 500; border: none;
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

    /* ════════ BREADCRUMB ════════ */
    .breadcrumb {
      max-width: 1280px; margin: 0 auto;
      padding: 92px 28px 0;
      display: flex; align-items: center; gap: 8px;
      font-size: .82rem; color: var(--muted);
    }
    .breadcrumb a { color: var(--muted); transition: color .2s; }
    .breadcrumb a:hover { color: var(--accent); }
    .breadcrumb-sep { opacity: .4; }
    .breadcrumb-current { color: var(--text); font-weight: 500; }

    /* ════════ HERO SPLIT ════════ */
    .hero-split {
      max-width: 1280px; margin: 24px auto 0;
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 56px;
      padding: 0 28px 64px;
      align-items: start;
    }

    /* Left: image */
    .hero-img-col { position: sticky; top: 90px; }
    .hero-img-wrap {
      border-radius: 24px; overflow: hidden;
      box-shadow: var(--shadow);
      position: relative;
      opacity: 0; transform: translateX(-36px);
      transition: opacity .9s ease, transform .9s ease;
    }
    .hero-img-wrap.visible { opacity: 1; transform: translateX(0); }
    .hero-img {
      width: 100%; height: 520px; object-fit: cover;
      display: block;
      transition: transform 8s ease;
    }
    .hero-img-wrap:hover .hero-img { transform: scale(1.03); }

    /* Floating badge on image */
    .hero-img-badge {
      position: absolute; bottom: 20px; left: 20px; right: 20px;
      background: rgba(26,18,8,.72); backdrop-filter: blur(10px);
      border-radius: 14px; padding: 14px 18px;
      display: flex; gap: 20px; flex-wrap: wrap;
    }
    .badge-item {
      display: flex; flex-direction: column; align-items: center;
      color: #fff; gap: 2px; flex: 1; min-width: 60px;
    }
    .badge-item-val { font-size: 1.1rem; font-weight: 700; }
    .badge-item-lbl { font-size: .68rem; opacity: .7; letter-spacing: .4px; text-transform: uppercase; }

    /* Navigation arrows below image */
    .recipe-nav {
      display: flex; gap: 10px; margin-top: 16px;
    }
    .recipe-nav a {
      flex: 1; padding: 11px 16px; border-radius: 10px;
      border: 1.5px solid var(--border); background: var(--card);
      font-size: .82rem; color: var(--muted); text-align: center;
      transition: border-color .2s, color .2s, background .2s;
      display: flex; align-items: center; justify-content: center; gap: 6px;
    }
    .recipe-nav a:hover { border-color: var(--accent); color: var(--accent); background: var(--warm); }
    .recipe-nav a.disabled { opacity: .35; pointer-events: none; }

    /* Right: content */
    .hero-content-col {
      opacity: 0; transform: translateY(28px);
      transition: opacity .9s .12s ease, transform .9s .12s ease;
    }
    .hero-content-col.visible { opacity: 1; transform: translateY(0); }

    .recipe-eyebrow {
      display: inline-flex; align-items: center; gap: 7px;
      background: var(--warm); border: 1px solid var(--border);
      padding: 5px 14px; border-radius: 999px;
      font-size: .75rem; font-weight: 500; letter-spacing: .8px;
      text-transform: uppercase; color: var(--muted); margin-bottom: 16px;
    }
    .recipe-eyebrow span { width: 5px; height: 5px; border-radius: 50%; background: var(--accent); }

    .recipe-title {
      font-family: 'Playfair Display', serif;
      font-size: clamp(2rem, 4vw, 3rem);
      font-weight: 900; line-height: 1.08;
      letter-spacing: -1.5px; color: var(--text);
      margin-bottom: 20px;
    }
    .recipe-title em { font-style: italic; color: var(--accent); display: block; }

    /* Tag row */
    .tag-row { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 28px; }
    .tag {
      display: inline-flex; align-items: center; gap: 5px;
      background: var(--warm); border: 1px solid var(--border);
      border-radius: 8px; padding: 6px 12px;
      font-size: .8rem; color: var(--muted); font-weight: 500;
    }
    .tag.accent-tag {
      background: rgba(201,79,30,.1); border-color: rgba(201,79,30,.3);
      color: var(--accent);
    }

    /* Description */
    .recipe-desc-label {
      font-size: .72rem; font-weight: 600; letter-spacing: 1.1px;
      text-transform: uppercase; color: var(--muted); margin-bottom: 10px;
    }
    .recipe-desc {
      font-size: 1rem; line-height: 1.82;
      color: var(--text); font-weight: 300;
      margin-bottom: 32px;
    }
    .recipe-desc p { margin-bottom: 12px; }
    .recipe-desc p:last-child { margin-bottom: 0; }

    /* Time breakdown */
    .time-breakdown {
      display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px;
      margin-bottom: 32px;
    }
    .time-box {
      background: var(--warm); border: 1px solid var(--border);
      border-radius: 12px; padding: 14px 16px; text-align: center;
      transition: background .35s, border-color .35s;
    }
    .time-box-val {
      font-family: 'Playfair Display', serif;
      font-size: 1.5rem; font-weight: 700; color: var(--text);
    }
    .time-box-lbl { font-size: .72rem; color: var(--muted); letter-spacing: .5px; margin-top: 2px; }

    /* Action buttons */
    .recipe-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 28px; }
    .btn-primary {
      padding: 13px 28px; border-radius: 10px;
      background: var(--accent); color: #fff;
      font-size: .92rem; font-weight: 500; border: none;
      box-shadow: 0 4px 16px rgba(201,79,30,.3);
      transition: background .2s, transform .15s, box-shadow .2s;
    }
    .btn-primary:hover { background: var(--accent2); transform: translateY(-1px); box-shadow: 0 6px 22px rgba(201,79,30,.4); }
    .btn-ghost {
      padding: 13px 20px; border-radius: 10px;
      background: var(--card); color: var(--text);
      font-size: .92rem; font-weight: 500;
      border: 1.5px solid var(--border);
      transition: border-color .2s, color .2s, background .2s, transform .15s;
    }
    .btn-ghost:hover { border-color: var(--accent); color: var(--accent); transform: translateY(-1px); }
    .btn-ghost.fav-active { border-color: var(--accent); background: rgba(201,79,30,.08); color: var(--accent); }

    /* Share row */
    .share-row {
      display: flex; align-items: center; gap: 10px;
      padding-top: 20px; border-top: 1px solid var(--border);
    }
    .share-label { font-size: .8rem; color: var(--muted); font-weight: 500; }
    .share-btn {
      width: 36px; height: 36px; border-radius: 8px;
      background: var(--warm); border: 1px solid var(--border);
      display: flex; align-items: center; justify-content: center;
      font-size: .95rem; transition: background .2s, transform .2s;
    }
    .share-btn:hover { background: var(--accent); border-color: var(--accent); transform: translateY(-2px); }

    /* ════════ INGREDIENTS + STEPS ════════ */
    .recipe-body {
      max-width: 1280px; margin: 0 auto;
      padding: 0 28px 80px;
      display: grid;
      grid-template-columns: 340px 1fr;
      gap: 48px;
      align-items: start;
    }

    /* ── Ingredients card ── */
    .ingredients-card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: 28px 26px;
      position: sticky; top: 90px;
      transition: background .35s, border-color .35s;
      opacity: 0; transform: translateY(24px);
      /* animated via JS */
    }
    .ingredients-card.visible { opacity: 1; transform: translateY(0); transition: opacity .8s ease, transform .8s ease; }

    .ing-header {
      display: flex; align-items: center; justify-content: space-between;
      margin-bottom: 22px;
    }
    .ing-title {
      font-family: 'Playfair Display', serif;
      font-size: 1.2rem; font-weight: 700; color: var(--text);
    }

    /* Servings adjuster */
    .servings-ctrl {
      display: flex; align-items: center; gap: 8px;
    }
    .srv-btn {
      width: 28px; height: 28px; border-radius: 7px;
      border: 1.5px solid var(--border); background: var(--warm);
      font-size: 1rem; font-weight: 700; color: var(--text);
      display: flex; align-items: center; justify-content: center;
      transition: border-color .2s, background .2s;
    }
    .srv-btn:hover { border-color: var(--accent); background: rgba(201,79,30,.1); color: var(--accent); }
    .srv-count {
      font-size: .88rem; font-weight: 600; color: var(--text);
      min-width: 24px; text-align: center;
    }

    .ing-list { list-style: none; }
    .ing-item {
      display: flex; align-items: center; gap: 12px;
      padding: 10px 0; border-bottom: 1px solid var(--border);
      font-size: .9rem; cursor: pointer;
      transition: opacity .2s;
    }
    .ing-item:last-child { border-bottom: none; }
    .ing-item.checked { opacity: .45; text-decoration: line-through; }
    .ing-check {
      width: 20px; height: 20px; border-radius: 5px; flex-shrink: 0;
      border: 1.5px solid var(--border); background: var(--warm);
      display: flex; align-items: center; justify-content: center;
      font-size: .7rem; transition: background .2s, border-color .2s;
    }
    .ing-item.checked .ing-check { background: var(--accent); border-color: var(--accent); color: #fff; }
    .ing-name { flex: 1; color: var(--text); }
    .ing-amount { font-size: .8rem; color: var(--muted); font-weight: 500; white-space: nowrap; }

    .ing-footer {
      margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--border);
      display: flex; justify-content: center;
    }
    .btn-print {
      font-size: .82rem; color: var(--muted); background: none;
      border: 1px solid var(--border); padding: 7px 16px; border-radius: 8px;
      transition: color .2s, border-color .2s;
    }
    .btn-print:hover { color: var(--accent); border-color: var(--accent); }

    /* ── Steps ── */
    .steps-col {
      opacity: 0; transform: translateY(24px);
    }
    .steps-col.visible { opacity: 1; transform: translateY(0); transition: opacity .8s .1s ease, transform .8s .1s ease; }

    .steps-header { margin-bottom: 28px; }
    .steps-eyebrow {
      font-size: .72rem; font-weight: 600; letter-spacing: 1.1px;
      text-transform: uppercase; color: var(--accent); margin-bottom: 8px;
    }
    .steps-title {
      font-family: 'Playfair Display', serif;
      font-size: 1.8rem; font-weight: 700; color: var(--text);
      letter-spacing: -.8px;
    }

    /* Progress tracker */
    .steps-progress {
      display: flex; align-items: center; gap: 6px; margin-bottom: 32px;
      overflow-x: auto; padding-bottom: 4px;
    }
    .step-dot {
      width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
      border: 2px solid var(--border); background: var(--warm);
      font-size: .72rem; font-weight: 700; color: var(--muted);
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; transition: all .25s;
    }
    .step-dot.active { background: var(--accent); border-color: var(--accent); color: #fff; }
    .step-dot.done   { background: var(--warm); border-color: var(--accent); color: var(--accent); }
    .step-connector { flex: 1; height: 2px; background: var(--border); min-width: 16px; border-radius: 1px; }
    .step-connector.done { background: var(--accent); }

    /* Step cards */
    .step-card {
      display: flex; gap: 20px; margin-bottom: 24px;
      padding: 22px 24px; border-radius: 16px;
      background: var(--card); border: 1px solid var(--border);
      transition: border-color .25s, box-shadow .25s, background .35s;
    }
    .step-card.active-step {
      border-color: var(--accent);
      box-shadow: 0 4px 20px rgba(201,79,30,.12);
    }
    .step-card.done-step { opacity: .6; }

    .step-num {
      width: 36px; height: 36px; border-radius: 10px; flex-shrink: 0;
      background: var(--accent); color: #fff;
      font-family: 'Playfair Display', serif;
      font-size: 1rem; font-weight: 700;
      display: flex; align-items: center; justify-content: center;
    }
    .step-card.done-step .step-num { background: var(--warm); color: var(--muted); }

    .step-content { flex: 1; }
    .step-card-title { font-weight: 600; font-size: .85rem; color: var(--muted); margin-bottom: 6px; text-transform: uppercase; letter-spacing: .5px; }
    .step-text { font-size: .95rem; line-height: 1.75; color: var(--text); font-weight: 300; }

    .step-done-btn {
      align-self: flex-start; flex-shrink: 0;
      width: 32px; height: 32px; border-radius: 8px;
      border: 1.5px solid var(--border); background: var(--warm);
      font-size: .9rem; color: var(--muted);
      display: flex; align-items: center; justify-content: center;
      transition: background .2s, border-color .2s, color .2s;
    }
    .step-done-btn:hover { border-color: var(--accent); }
    .step-card.done-step .step-done-btn { background: var(--accent); border-color: var(--accent); color: #fff; }

    /* ════════ NUTRITION BAR ════════ */
    .nutrition-section {
      max-width: 1280px; margin: 0 auto;
      padding: 0 28px 64px;
    }
    .nutrition-card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: 20px; padding: 28px 32px;
      display: grid; grid-template-columns: repeat(4,1fr); gap: 20px;
      transition: background .35s, border-color .35s;
    }
    .nutrition-item { text-align: center; }
    .nut-val {
      font-family: 'Playfair Display', serif;
      font-size: 2rem; font-weight: 900; color: var(--accent);
      display: block; line-height: 1;
    }
    .nut-label { font-size: .78rem; color: var(--muted); margin-top: 4px; letter-spacing: .4px; }
    .nut-bar-wrap { margin-top: 8px; height: 4px; background: var(--border); border-radius: 2px; overflow: hidden; }
    .nut-bar { height: 100%; background: var(--accent); border-radius: 2px; transition: width 1.2s ease; width: 0; }

    /* ════════ RELATED ════════ */
    .related-section {
      max-width: 1280px; margin: 0 auto;
      padding: 0 28px 80px;
    }
    .related-header { margin-bottom: 28px; }
    .related-eyebrow {
      font-size: .72rem; font-weight: 600; letter-spacing: 1.1px;
      text-transform: uppercase; color: var(--accent); margin-bottom: 8px;
    }
    .related-title {
      font-family: 'Playfair Display', serif;
      font-size: 1.8rem; font-weight: 700; color: var(--text); letter-spacing: -.8px;
    }
    .related-grid {
      display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;
    }
    .related-card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: 14px; overflow: hidden; cursor: pointer;
      transition: transform .3s, box-shadow .3s, border-color .3s;
    }
    .related-card:hover { transform: translateY(-5px); box-shadow: var(--shadow); border-color: var(--accent); }
    .related-img { width: 100%; height: 160px; object-fit: cover; transition: transform .5s; }
    .related-card:hover .related-img { transform: scale(1.05); }
    .related-body { padding: 14px 16px 18px; }
    .related-cat { font-size: .7rem; color: var(--accent); font-weight: 600; letter-spacing: .6px; text-transform: uppercase; margin-bottom: 4px; }
    .related-name { font-family: 'Playfair Display', serif; font-size: 1rem; font-weight: 700; color: var(--text); margin-bottom: 10px; line-height: 1.3; }
    .related-meta { display: flex; gap: 6px; }
    .small-tag {
      background: var(--warm); border: 1px solid var(--border);
      border-radius: 6px; padding: 3px 8px;
      font-size: .72rem; color: var(--muted);
    }

    /* ════════ FOOTER ════════ */
    footer {
      background: var(--warm); border-top: 1px solid var(--border);
      padding: 40px 28px 28px; transition: background .35s, border-color .35s;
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

    /* ════════ RESPONSIVE ════════ */
    @media (max-width: 1024px) {
      .hero-split { grid-template-columns: 1fr; gap: 32px; }
      .hero-img-col { position: static; }
      .hero-img { height: 380px; }
      .recipe-body { grid-template-columns: 1fr; }
      .ingredients-card { position: static; }
      .related-grid { grid-template-columns: 1fr 1fr; }
      .nutrition-card { grid-template-columns: repeat(2,1fr); }
      .nav-links { display: none; }
    }
    @media (max-width: 600px) {
      .hero-split, .recipe-body, .related-section, .nutrition-section { padding-left: 16px; padding-right: 16px; }
      .related-grid { grid-template-columns: 1fr; }
      .time-breakdown { grid-template-columns: repeat(2,1fr); }
      .hero-img { height: 280px; }
    }
  </style>
</head>
<body>

<!-- ══ NAV ══ -->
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

<!-- ══ BREADCRUMB ══ -->
<div class="breadcrumb">
  <a href="index.php">Home</a>
  <span class="breadcrumb-sep">›</span>
  <a href="recepten.php">Recepten</a>
  <span class="breadcrumb-sep">›</span>
  <span class="breadcrumb-current"><?= htmlspecialchars($recipe['title']) ?></span>
</div>

<!-- ══ HERO SPLIT ══ -->
<div class="hero-split">

  <!-- Image left -->
  <div class="hero-img-col">
    <div class="hero-img-wrap" id="heroImg">
      <img class="hero-img" src="<?= htmlspecialchars($recipe['img']) ?>" alt="<?= htmlspecialchars($recipe['title']) ?>">
      <div class="hero-img-badge">
        <div class="badge-item">
          <span class="badge-item-val">⏱ <?= $timePrepEst ?></span>
          <span class="badge-item-lbl">min prep</span>
        </div>
        <div class="badge-item">
          <span class="badge-item-val">🍳 <?= $timeCookEst ?></span>
          <span class="badge-item-lbl">min koken</span>
        </div>
        <div class="badge-item">
          <span class="badge-item-val">👥 4</span>
          <span class="badge-item-lbl">personen</span>
        </div>
        <div class="badge-item">
          <span class="badge-item-val">🔥 <?= $kcalPer ?></span>
          <span class="badge-item-lbl">kcal</span>
        </div>
      </div>
    </div>

    <!-- Prev / Next -->
    <div class="recipe-nav">
      <?php if ($prev): ?>
        <a href="detail.php?id=<?= $prev['id'] ?>">← Vorig recept</a>
      <?php else: ?>
        <a class="disabled">← Vorig recept</a>
      <?php endif; ?>
      <?php if ($next): ?>
        <a href="detail.php?id=<?= $next['id'] ?>">Volgend recept →</a>
      <?php else: ?>
        <a class="disabled">Volgend recept →</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Content right -->
  <div class="hero-content-col" id="heroContent">

    <div class="recipe-eyebrow">
      <span></span>
      <?= htmlspecialchars($recipe['category']) ?> · <?= htmlspecialchars($recipe['country']) ?>
    </div>

    <h1 class="recipe-title">
      <?php
        $words = explode(' ', $recipe['title']);
        $half  = ceil(count($words) / 2);
        echo htmlspecialchars(implode(' ', array_slice($words, 0, $half)));
        if (count($words) > 1):
      ?>
      <em><?= htmlspecialchars(implode(' ', array_slice($words, $half))) ?></em>
      <?php endif; ?>
    </h1>

    <div class="tag-row">
      <span class="tag accent-tag">🍽️ <?= htmlspecialchars($recipe['category']) ?></span>
      <span class="tag">🌍 <?= htmlspecialchars($recipe['country']) ?></span>
      <span class="tag">⏱ <?= $timeTotal ?> min totaal</span>
      <span class="tag">🔥 <?= $kcalPer ?> kcal</span>
    </div>

    <!-- Time breakdown boxes -->
    <div class="time-breakdown">
      <div class="time-box">
        <div class="time-box-val"><?= $timePrepEst ?> min</div>
        <div class="time-box-lbl">Voorbereiding</div>
      </div>
      <div class="time-box">
        <div class="time-box-val"><?= $timeCookEst ?> min</div>
        <div class="time-box-lbl">Kooktijd</div>
      </div>
      <div class="time-box">
        <div class="time-box-val"><?= $timeTotal ?> min</div>
        <div class="time-box-lbl">Totaal</div>
      </div>
    </div>

    <div class="recipe-desc-label">Over dit recept</div>
    <div class="recipe-desc">
      <?php foreach ($descParts as $p): ?>
        <p><?= nl2br(htmlspecialchars($p)) ?></p>
      <?php endforeach; ?>
    </div>

    <div class="recipe-actions">
      <button class="btn-primary" onclick="document.getElementById('stepsSection').scrollIntoView({behavior:'smooth'})">
        Aan de slag →
      </button>
      <button class="btn-ghost" id="favBtn">🤍 Opslaan</button>
      <button class="btn-ghost" onclick="window.print()">🖨 Afdrukken</button>
    </div>

    <div class="share-row">
      <span class="share-label">Delen:</span>
      <a class="share-btn" href="https://wa.me/?text=<?= urlencode($recipe['title'] . ' - ' . 'https://kookgemak.nl/detail.php?id=' . $id) ?>" target="_blank" title="WhatsApp">💬</a>
      <a class="share-btn" href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode('https://kookgemak.nl/detail.php?id=' . $id) ?>" target="_blank" title="Facebook">👤</a>
      <button class="share-btn" onclick="copyLink()" title="Link kopiëren">🔗</button>
    </div>

  </div>
</div><!-- end hero-split -->

<!-- ══ INGREDIENTS + STEPS ══ -->
<div class="recipe-body" id="stepsSection">

  <!-- Ingredients -->
  <div class="ingredients-card" id="ingredientsCard">
    <div class="ing-header">
      <div class="ing-title">Ingrediënten</div>
      <div class="servings-ctrl">
        <button class="srv-btn" id="srvDown">−</button>
        <span class="srv-count" id="srvDisplay">4</span>
        <button class="srv-btn" id="srvUp">+</button>
      </div>
    </div>

    <!-- 
      ════════════════════════════════════════════════
      INGREDIËNTEN — vul hier jouw echte ingrediënten in
      per recept, of koppel een aparte database-tabel.

      Tijdelijk vullen we een aantal generieke regels
      in op basis van categorie als placeholder.
      ════════════════════════════════════════════════
    -->
    <ul class="ing-list" id="ingList">
      <?php
      // Placeholder ingredients based on category
      // Replace this with a real DB query when you add an ingredients table
      $placeholders = [
        'Hoofdgerecht' => [
          ['500 g',  'Hoofdingrediënt (vlees/vis/tofu)'],
          ['2 el',   'Olijfolie'],
          ['2 teen', 'Knoflook'],
          ['1',      'Ui'],
          ['200 ml', 'Bouillon of saus'],
          ['',       'Zout & peper naar smaak'],
          ['1 tl',   'Kruiden naar keuze'],
        ],
        'Lunch' => [
          ['4 sneden','Brood of wrap'],
          ['100 g',   'Vulling naar keuze'],
          ['2 el',    'Dressing of saus'],
          ['1 hand',  'Sla of groenten'],
          ['',        'Zout & peper'],
        ],
        'Ontbijt' => [
          ['2',      'Eieren'],
          ['100 ml', 'Melk'],
          ['2 sneden','Brood'],
          ['1 el',   'Boter'],
          ['',       'Zout & peper'],
        ],
        'Bijgerecht' => [
          ['400 g',  'Groenten naar keuze'],
          ['2 el',   'Olijfolie'],
          ['1 teen', 'Knoflook'],
          ['',       'Zout & peper'],
          ['1 tl',   'Kruiden naar keuze'],
        ],
      ];
      $ings = $placeholders[$recipe['category']] ?? $placeholders['Hoofdgerecht'];
      foreach ($ings as $i => $ing):
      ?>
      <li class="ing-item" data-base="<?= $i ?>" onclick="toggleIng(this)">
        <span class="ing-check">✓</span>
        <span class="ing-name"><?= htmlspecialchars($ing[1]) ?></span>
        <span class="ing-amount" data-amount="<?= htmlspecialchars($ing[0]) ?>"><?= htmlspecialchars($ing[0]) ?></span>
      </li>
      <?php endforeach; ?>
    </ul>

    <div class="ing-footer">
      <button class="btn-print" onclick="window.print()">🖨 Afdrukken</button>
    </div>
  </div>

  <!-- Steps -->
  <div class="steps-col" id="stepsCol">
    <div class="steps-header">
      <div class="steps-eyebrow">Stap voor stap</div>
      <h2 class="steps-title">Zo maak je het</h2>
    </div>

    <?php
    // Build steps from description lines. Each non-empty line = a step.
    // If description has only 1-2 lines, create generic steps.
    $steps = array_values(array_filter(
      array_map('trim', preg_split('/\n+/', $recipe['description']))
    ));

    // Pad to at least 3 generic steps if very short
    if (count($steps) < 2) {
      $steps = [
        'Verzamel alle ingrediënten en zorg dat alles op kamertemperatuur is. Was en snijd de groenten alvast klaar.',
        'Verhit de pan op middelhoog vuur en voeg de olie toe. Bak het hoofdingrediënt goudbruin aan.',
        'Voeg de overige ingrediënten toe en laat alles goed doorwarmen. Breng op smaak met zout, peper en kruiden.',
        'Serveer direct op warme borden en garneer naar wens. Eet smakelijk!',
      ];
    }
    $stepLabels = ['Voorbereiding','Koken & bakken','Afwerking','Serveren','Extra tips'];
    ?>

    <!-- Progress dots -->
    <div class="steps-progress" id="stepsDots">
      <?php foreach ($steps as $si => $_): ?>
        <?php if ($si > 0): ?><div class="step-connector" id="conn<?= $si ?>"></div><?php endif; ?>
        <div class="step-dot <?= $si===0?'active':'' ?>" id="dot<?= $si ?>" onclick="jumpStep(<?= $si ?>)"><?= $si+1 ?></div>
      <?php endforeach; ?>
    </div>

    <!-- Step cards -->
    <?php foreach ($steps as $si => $stepText): ?>
    <div class="step-card <?= $si===0?'active-step':'' ?>" id="step<?= $si ?>">
      <div class="step-num"><?= $si+1 ?></div>
      <div class="step-content">
        <div class="step-card-title"><?= htmlspecialchars($stepLabels[$si] ?? 'Stap ' . ($si+1)) ?></div>
        <div class="step-text"><?= nl2br(htmlspecialchars($stepText)) ?></div>
      </div>
      <button class="step-done-btn" onclick="markStepDone(<?= $si ?>)">✓</button>
    </div>
    <?php endforeach; ?>

  </div><!-- end steps-col -->
</div><!-- end recipe-body -->

<!-- ══ NUTRITION ══ -->
<div class="nutrition-section">
  <div class="nutrition-card" id="nutritionCard">
    <div class="nutrition-item">
      <span class="nut-val"><?= $kcalPer ?></span>
      <div class="nut-label">Calorieën</div>
      <div class="nut-bar-wrap"><div class="nut-bar" data-pct="<?= min(100, round($kcalPer/20)) ?>"></div></div>
    </div>
    <div class="nutrition-item">
      <span class="nut-val"><?= round($kcalPer * 0.12) ?>g</span>
      <div class="nut-label">Eiwitten</div>
      <div class="nut-bar-wrap"><div class="nut-bar" data-pct="<?= round($kcalPer * 0.12 / 1.5) ?>"></div></div>
    </div>
    <div class="nutrition-item">
      <span class="nut-val"><?= round($kcalPer * 0.11) ?>g</span>
      <div class="nut-label">Koolhydraten</div>
      <div class="nut-bar-wrap"><div class="nut-bar" data-pct="<?= round($kcalPer * 0.09) ?>"></div></div>
    </div>
    <div class="nutrition-item">
      <span class="nut-val"><?= round($kcalPer * 0.04) ?>g</span>
      <div class="nut-label">Vetten</div>
      <div class="nut-bar-wrap"><div class="nut-bar" data-pct="<?= round($kcalPer * 0.04) ?>"></div></div>
    </div>
  </div>
</div>

<!-- ══ RELATED ══ -->
<?php if (!empty($related)): ?>
<div class="related-section">
  <div class="related-header">
    <div class="related-eyebrow">Meer recepten</div>
    <h2 class="related-title">Misschien ook lekker</h2>
  </div>
  <div class="related-grid">
    <?php foreach ($related as $rel): ?>
    <div class="related-card" onclick="window.location.href='detail.php?id=<?= $rel['id'] ?>'">
      <img class="related-img" src="<?= htmlspecialchars($rel['img']) ?>" alt="<?= htmlspecialchars($rel['title']) ?>" loading="lazy">
      <div class="related-body">
        <div class="related-cat"><?= htmlspecialchars($rel['category']) ?></div>
        <div class="related-name"><?= htmlspecialchars($rel['title']) ?></div>
        <div class="related-meta">
          <span class="small-tag">⏱ <?= $rel['time'] ?> min</span>
          <span class="small-tag">🔥 <?= $rel['kcal'] ?> kcal</span>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- ══ FOOTER ══ -->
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
// ════════════════════════════
// DARK MODE
// ════════════════════════════
const html   = document.documentElement;
const toggle = document.getElementById('themeToggle');
const apply  = t => { html.setAttribute('data-theme', t); toggle.textContent = t === 'dark' ? '☀️' : '🌙'; localStorage.setItem('kookgemak-theme', t); };
const saved  = localStorage.getItem('kookgemak-theme');
if (saved) apply(saved);
else if (window.matchMedia('(prefers-color-scheme: dark)').matches) apply('dark');
toggle.addEventListener('click', () => apply(html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark'));

// ════════════════════════════
// SCROLL ANIMATIONS
// ════════════════════════════
const observer = new IntersectionObserver(entries => {
  entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); } });
}, { threshold: 0.1 });
['heroImg','heroContent','ingredientsCard','stepsCol'].forEach(id => {
  const el = document.getElementById(id);
  if (el) observer.observe(el);
});

// Nutrition bars
const nutObs = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.querySelectorAll('.nut-bar').forEach(b => {
        b.style.width = Math.min(100, b.dataset.pct) + '%';
      });
      nutObs.unobserve(e.target);
    }
  });
}, { threshold: 0.3 });
const nc = document.getElementById('nutritionCard');
if (nc) nutObs.observe(nc);

// ════════════════════════════
// FAVOURITE
// ════════════════════════════
const favBtn  = document.getElementById('favBtn');
let   favs    = JSON.parse(localStorage.getItem('kookgemak-favs') || '[]');
const rid     = <?= $id ?>;
function updateFavBtn() {
  if (favs.includes(rid)) { favBtn.textContent = '❤️ Opgeslagen'; favBtn.classList.add('fav-active'); }
  else                     { favBtn.textContent = '🤍 Opslaan';    favBtn.classList.remove('fav-active'); }
}
updateFavBtn();
favBtn.addEventListener('click', () => {
  if (favs.includes(rid)) favs = favs.filter(f => f !== rid);
  else favs.push(rid);
  localStorage.setItem('kookgemak-favs', JSON.stringify(favs));
  updateFavBtn();
});

// ════════════════════════════
// SERVINGS SCALER
// ════════════════════════════
let servings = 4;
const baseAmounts = {};
document.querySelectorAll('#ingList .ing-amount').forEach((el, i) => {
  baseAmounts[i] = el.dataset.amount;
});

function updateServings() {
  document.getElementById('srvDisplay').textContent = servings;
  document.querySelectorAll('#ingList .ing-amount').forEach((el, i) => {
    const base = baseAmounts[i];
    const num  = parseFloat(base);
    if (!isNaN(num) && num > 0) {
      const scaled = (num * servings / 4).toFixed(num % 1 !== 0 ? 1 : 0);
      el.textContent = base.replace(num, scaled);
    }
  });
}
document.getElementById('srvDown').addEventListener('click', () => { if (servings > 1) { servings--; updateServings(); } });
document.getElementById('srvUp').addEventListener('click',   () => { if (servings < 20) { servings++; updateServings(); } });

// ════════════════════════════
// INGREDIENT CHECK
// ════════════════════════════
function toggleIng(el) { el.classList.toggle('checked'); }

// ════════════════════════════
// STEP TRACKER
// ════════════════════════════
const totalSteps = document.querySelectorAll('.step-card').length;
let doneSteps    = new Set();

function markStepDone(idx) {
  const card = document.getElementById('step' + idx);
  const dot  = document.getElementById('dot' + idx);
  if (doneSteps.has(idx)) {
    doneSteps.delete(idx);
    card.classList.remove('done-step');
    dot.classList.remove('done');
  } else {
    doneSteps.add(idx);
    card.classList.add('done-step');
    card.classList.remove('active-step');
    dot.classList.add('done');
    dot.classList.remove('active');
    // auto-advance to next
    const next = idx + 1;
    if (next < totalSteps) {
      document.getElementById('step' + next).classList.add('active-step');
      document.getElementById('dot'  + next).classList.add('active');
      const conn = document.getElementById('conn' + next);
      if (conn) conn.classList.add('done');
      document.getElementById('step' + next).scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  }
}

function jumpStep(idx) {
  document.querySelectorAll('.step-card').forEach((c,i) => {
    c.classList.toggle('active-step', i === idx);
  });
  document.querySelectorAll('.step-dot').forEach((d,i) => {
    d.classList.toggle('active', i === idx);
  });
  document.getElementById('step' + idx).scrollIntoView({ behavior: 'smooth', block: 'center' });
}

// ════════════════════════════
// COPY LINK
// ════════════════════════════
function copyLink() {
  navigator.clipboard.writeText(window.location.href).then(() => {
    const btn = event.target.closest('.share-btn');
    btn.textContent = '✅';
    setTimeout(() => btn.textContent = '🔗', 2000);
  });
}
</script>

</body>
</html>