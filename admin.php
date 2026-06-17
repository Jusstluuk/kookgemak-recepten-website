<?php
session_start();
if (!isset($_SESSION['username']) || strtolower($_SESSION['username']) !== 'admin') {
    header("Location: login.php");
    exit();
}

include 'db_connect.php';

$sql = "
    SELECT g.id, g.titel AS title, g.beschrijving AS description,
           g.duur AS time, g.kcal AS kcal, g.image AS img,
           c.naam AS category, l.naam AS country,
           g.categorie_id, g.country_id
    FROM gerechten g
    JOIN categorieen c ON g.categorie_id = c.id
    JOIN landen l     ON g.country_id = l.id
    ORDER BY g.id DESC
";
$result  = $conn->query($sql);
$recipes = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $recipes[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="nl" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin — Kookgemak</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

  <style>
    /* ══════════════════════════════════════
       TOKENS  (identical to site theme)
    ══════════════════════════════════════ */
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

    /* ══════════════════════════════════════
       RESET & BASE
    ══════════════════════════════════════ */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--cream);
      color: var(--text);
      transition: background .35s, color .35s;
      min-height: 100vh;
    }
    a { color: inherit; text-decoration: none; }
    img { display: block; max-width: 100%; }

    /* ══════════════════════════════════════
       NAV  (same as site)
    ══════════════════════════════════════ */
    nav {
      position: sticky; top: 0; z-index: 100;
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
      color: var(--accent); letter-spacing: -0.5px;
    }
    .nav-logo svg { width: 32px; height: 32px; }
    .nav-links { display: flex; align-items: center; gap: 28px; list-style: none; }
    .nav-links a { font-size: .9rem; font-weight: 500; color: var(--muted); transition: color .2s; }
    .nav-links a:hover, .nav-links a.active { color: var(--accent); }
    .nav-right { display: flex; align-items: center; gap: 12px; }
    .btn-nav {
      padding: 8px 20px; border-radius: 999px;
      background: var(--accent); color: #fff;
      font-size: .85rem; font-weight: 500;
      border: none; cursor: pointer;
      transition: background .2s, transform .15s;
    }
    .btn-nav:hover { background: var(--accent2); transform: translateY(-1px); }
    .theme-toggle {
      width: 40px; height: 40px; border-radius: 50%;
      border: 1.5px solid var(--border);
      background: var(--card); cursor: pointer;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem;
      transition: background .25s, border-color .25s, transform .2s;
    }
    .theme-toggle:hover { transform: rotate(20deg); }

    /* ══════════════════════════════════════
       PAGE WRAPPER
    ══════════════════════════════════════ */
    .page {
      max-width: 1200px; margin: 0 auto;
      padding: 48px 24px 80px;
    }

    /* ══════════════════════════════════════
       PAGE HEADER
    ══════════════════════════════════════ */
    .page-header {
      display: flex; align-items: flex-end; justify-content: space-between;
      flex-wrap: wrap; gap: 16px;
      margin-bottom: 40px;
    }
    .page-eyebrow {
      font-size: .78rem; font-weight: 500; letter-spacing: 1.2px;
      text-transform: uppercase; color: var(--accent);
      margin-bottom: 6px;
    }
    .page-title {
      font-family: 'Playfair Display', serif;
      font-size: clamp(2rem, 5vw, 3rem);
      font-weight: 900; letter-spacing: -1.5px;
      color: var(--text); line-height: 1.05;
    }
    .page-title em { font-style: italic; color: var(--accent); }

    /* ══════════════════════════════════════
       TOOLBAR  (search + add button)
    ══════════════════════════════════════ */
    .toolbar {
      display: flex; align-items: center; gap: 12px;
      flex-wrap: wrap; margin-bottom: 32px;
    }
    .search-wrap {
      flex: 1; min-width: 200px; position: relative;
    }
    .search-wrap input {
      width: 100%; padding: 10px 14px 10px 40px;
      border-radius: 999px;
      border: 1.5px solid var(--border);
      background: var(--card); color: var(--text);
      font-family: 'DM Sans', sans-serif; font-size: .9rem;
      outline: none; transition: border-color .2s;
    }
    .search-wrap input:focus { border-color: var(--accent); }
    .search-wrap::before {
      content: '🔍';
      position: absolute; left: 13px; top: 50%;
      transform: translateY(-50%); font-size: .85rem; pointer-events: none;
    }
    .count-badge {
      font-size: .85rem; color: var(--muted); font-weight: 400;
      white-space: nowrap;
    }
    .btn-add {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 10px 22px; border-radius: 999px;
      background: var(--accent); color: #fff;
      font-family: 'DM Sans', sans-serif; font-size: .9rem; font-weight: 500;
      border: none; cursor: pointer;
      transition: background .2s, transform .15s, box-shadow .2s;
      box-shadow: 0 4px 16px rgba(201,79,30,.30);
      text-decoration: none;
    }
    .btn-add:hover { background: var(--accent2); transform: translateY(-1px); box-shadow: 0 6px 20px rgba(201,79,30,.40); }

    /* ══════════════════════════════════════
       RECIPE TABLE
    ══════════════════════════════════════ */
    .table-wrap {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: var(--r);
      overflow: hidden;
      box-shadow: var(--shadow);
    }
    table {
      width: 100%; border-collapse: collapse;
    }
    thead th {
      background: var(--warm);
      padding: 14px 18px;
      text-align: left;
      font-size: .75rem; font-weight: 500; letter-spacing: .9px;
      text-transform: uppercase; color: var(--muted);
      border-bottom: 1px solid var(--border);
    }
    tbody tr {
      border-bottom: 1px solid var(--border);
      transition: background .15s;
    }
    tbody tr:last-child { border-bottom: none; }
    tbody tr:hover { background: var(--warm); }
    tbody td {
      padding: 14px 18px; font-size: .9rem; vertical-align: middle;
    }

    /* thumbnail */
    .td-img img {
      width: 56px; height: 44px; object-fit: cover;
      border-radius: 8px; display: block;
    }

    /* title + category inline */
    .td-title strong { display: block; font-weight: 500; color: var(--text); margin-bottom: 2px; }
    .td-title span   { font-size: .78rem; color: var(--muted); }

    /* tags */
    .tag {
      display: inline-flex; align-items: center; gap: 3px;
      background: var(--warm); border: 1px solid var(--border);
      border-radius: 6px; padding: 3px 8px;
      font-size: .75rem; color: var(--muted); font-weight: 500;
    }

    /* action buttons */
    .td-actions { white-space: nowrap; }
    .btn-edit, .btn-del {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 6px 14px; border-radius: 8px;
      font-family: 'DM Sans', sans-serif; font-size: .8rem; font-weight: 500;
      border: 1.5px solid; cursor: pointer;
      transition: background .2s, color .2s, transform .15s;
    }
    .btn-edit {
      background: transparent; color: var(--muted);
      border-color: var(--border); margin-right: 6px;
    }
    .btn-edit:hover { background: var(--warm); color: var(--text); border-color: var(--muted); transform: translateY(-1px); }
    .btn-del {
      background: transparent; color: #c0392b;
      border-color: rgba(192,57,43,.25);
    }
    .btn-del:hover { background: rgba(192,57,43,.08); border-color: #c0392b; transform: translateY(-1px); }

    /* empty state */
    .empty-row td {
      text-align: center; padding: 60px 24px;
      color: var(--muted); font-size: .95rem;
    }

    /* ══════════════════════════════════════
       RESPONSIVE
    ══════════════════════════════════════ */
    @media (max-width: 768px) {
      .col-country, .col-kcal { display: none; }
      .nav-links { display: none; }
    }
    @media (max-width: 520px) {
      .col-time { display: none; }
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
      <li><a href="admin.php" class="active">Admin</a></li>
    </ul>
    <div class="nav-right">
      <button class="theme-toggle" id="themeToggle" aria-label="Toggle dark mode">🌙</button>
      <a href="logout.php"><button class="btn-nav">Uitloggen</button></a>
    </div>
  </div>
</nav>

<!-- ══════════ MAIN ══════════ -->
<main class="page">

  <div class="page-header">
    <div>
      <div class="page-eyebrow">Beheerpanel</div>
      <h1 class="page-title">Recepten <em>beheren</em></h1>
    </div>
    <a href="toevoegen.php" class="btn-add">＋ Nieuw recept</a>
  </div>

  <div class="toolbar">
    <div class="search-wrap">
      <input type="search" id="searchInput" placeholder="Zoek op naam, categorie of land…">
    </div>
    <span class="count-badge" id="countBadge"><?= count($recipes) ?> recepten</span>
  </div>

  <div class="table-wrap">
    <table id="recipesTable">
      <thead>
        <tr>
          <th></th><!-- thumbnail -->
          <th>Recept</th>
          <th class="col-time">Tijd</th>
          <th class="col-kcal">Kcal</th>
          <th class="col-country">Land</th>
          <th>Acties</th>
        </tr>
      </thead>
      <tbody id="recipesBody">
        <?php if (empty($recipes)): ?>
          <tr class="empty-row"><td colspan="6">Geen recepten gevonden.</td></tr>
        <?php else: ?>
          <?php foreach ($recipes as $r): ?>
          <tr data-search="<?= strtolower(htmlspecialchars($r['title'] . ' ' . $r['category'] . ' ' . $r['country'])) ?>">
            <td class="td-img">
              <img src="<?= htmlspecialchars($r['img']) ?>" alt="<?= htmlspecialchars($r['title']) ?>">
            </td>
            <td class="td-title">
              <strong><?= htmlspecialchars($r['title']) ?></strong>
              <span><?= htmlspecialchars($r['category']) ?></span>
            </td>
            <td class="col-time"><span class="tag">⏱ <?= (int)$r['time'] ?> min</span></td>
            <td class="col-kcal"><span class="tag">🔥 <?= (int)$r['kcal'] ?></span></td>
            <td class="col-country"><?= htmlspecialchars($r['country']) ?></td>
            <td class="td-actions">
              <button class="btn-edit" onclick="location.href='bewerk.php?id=<?= (int)$r['id'] ?>'">✏️ Bewerk</button>
              <button class="btn-del" onclick="confirmDelete(<?= (int)$r['id'] ?>, '<?= htmlspecialchars(addslashes($r['title'])) ?>')">🗑 Verwijder</button>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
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
// LIVE SEARCH
// ══════════════════════
const searchInput = document.getElementById('searchInput');
const rows        = document.querySelectorAll('#recipesBody tr[data-search]');
const badge       = document.getElementById('countBadge');

searchInput.addEventListener('input', () => {
  const q = searchInput.value.toLowerCase().trim();
  let visible = 0;
  rows.forEach(row => {
    const match = row.dataset.search.includes(q);
    row.style.display = match ? '' : 'none';
    if (match) visible++;
  });
  badge.textContent = visible + ' recept' + (visible !== 1 ? 'en' : '');
});

// ══════════════════════
// DELETE CONFIRM
// ══════════════════════
function confirmDelete(id, name) {
  if (confirm('Weet je zeker dat je "' + name + '" wilt verwijderen?')) {
    window.location.href = 'verwijder.php?id=' + id;
  }
}
</script>

</body>
</html>