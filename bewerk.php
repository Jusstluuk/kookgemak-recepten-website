<?php
session_start();
if (!isset($_SESSION['username']) || strtolower($_SESSION['username']) !== 'admin') {
    header("Location: login.php");
    exit();
}

include 'db_connect.php';

if (!isset($_GET['id'])) {
    header("Location: admin.php"); exit();
}
$id = (int)$_GET['id'];

// Haal categorieën + landen op voor dropdowns
$cats   = $conn->query("SELECT id, naam FROM categorieen ORDER BY naam");
$landen = $conn->query("SELECT id, naam FROM landen ORDER BY naam");

// Haal huidig recept op
$stmt = $conn->prepare("SELECT * FROM gerechten WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$recept = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$recept) { die("Recept niet gevonden."); }

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $titel        = trim($_POST['titel']);
    $beschrijving = trim($_POST['beschrijving']);
    $duur         = (int)$_POST['duur'];
    $kcal         = (int)$_POST['kcal'];
    $categorie_id = (int)$_POST['categorie_id'];
    $country_id   = (int)$_POST['country_id'];
    $image        = trim($_POST['image']);

    $upd = $conn->prepare("UPDATE gerechten
                           SET titel=?, beschrijving=?, duur=?, kcal=?, categorie_id=?, country_id=?, image=?
                           WHERE id=?");
    $upd->bind_param("ssiiiisi", $titel, $beschrijving, $duur, $kcal, $categorie_id, $country_id, $image, $id);

    if ($upd->execute()) {
        $upd->close(); $conn->close();
        header("Location: admin.php"); exit();
    } else {
        $error = "Er is iets misgegaan bij het opslaan. Probeer het opnieuw.";
        $upd->close();
    }

    // refresh recept-values from POST so form keeps new values after error
    $recept = array_merge($recept, [
        'titel'        => $titel,
        'beschrijving' => $beschrijving,
        'duur'         => $duur,
        'kcal'         => $kcal,  // note: column might be Kcal — keep both below
        'Kcal'         => $kcal,
        'categorie_id' => $categorie_id,
        'country_id'   => $country_id,
        'image'        => $image,
    ]);
}
$conn->close();

// Normalise kcal column name (database uses 'Kcal' but mapping may differ)
$kcalVal = $recept['kcal'] ?? $recept['Kcal'] ?? 0;
?>
<!DOCTYPE html>
<html lang="nl" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bewerk recept — Kookgemak</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,900;1,700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">

  <style>
    :root {
      --cream:  #fdf6ee; --warm:   #f5ebe0;
      --accent: #c94f1e; --accent2:#e07b39;
      --text:   #1a1208; --muted:  #7a6a58;
      --card:   #ffffff; --border: #e8ddd0;
      --nav-bg: rgba(253,246,238,0.92);
      --shadow: 0 8px 40px rgba(26,18,8,0.10); --r: 14px;
    }
    [data-theme="dark"] {
      --cream: #110e09; --warm:  #1c1610;
      --accent:#e06030; --accent2:#d48040;
      --text:  #f0e8dc; --muted: #9c8e7e;
      --card:  #1e1912; --border:#2e2820;
      --nav-bg:rgba(17,14,9,0.94);
      --shadow:0 8px 40px rgba(0,0,0,0.45);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--cream); color: var(--text);
      transition: background .35s, color .35s; min-height: 100vh;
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
      padding: 0 24px; height: 68px;
    }
    .nav-logo {
      display: flex; align-items: center; gap: 10px;
      font-family: 'Playfair Display', serif;
      font-size: 1.5rem; font-weight: 900; color: var(--accent);
    }
    .nav-logo svg { width: 32px; height: 32px; }
    .nav-right { display: flex; align-items: center; gap: 12px; }
    .btn-nav {
      padding: 8px 20px; border-radius: 999px;
      background: var(--accent); color: #fff;
      font-size: .85rem; font-weight: 500;
      border: none; cursor: pointer; transition: background .2s, transform .15s;
    }
    .btn-nav:hover { background: var(--accent2); transform: translateY(-1px); }
    .theme-toggle {
      width: 40px; height: 40px; border-radius: 50%;
      border: 1.5px solid var(--border); background: var(--card);
      cursor: pointer; display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem; transition: background .25s, transform .2s;
    }
    .theme-toggle:hover { transform: rotate(20deg); }

    /* PAGE */
    .page { max-width: 720px; margin: 0 auto; padding: 48px 24px 80px; }
    .page-eyebrow {
      font-size: .78rem; font-weight: 500; letter-spacing: 1.2px;
      text-transform: uppercase; color: var(--accent); margin-bottom: 6px;
    }
    .page-title {
      font-family: 'Playfair Display', serif;
      font-size: clamp(1.8rem, 4vw, 2.6rem);
      font-weight: 900; letter-spacing: -1px;
      color: var(--text); line-height: 1.1; margin-bottom: 36px;
    }
    .page-title em { font-style: italic; color: var(--accent); }

    /* FORM */
    .form-card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: var(--r); padding: 36px; box-shadow: var(--shadow);
    }
    .form-group { margin-bottom: 22px; }
    .form-group label {
      display: block; font-size: .82rem; font-weight: 500;
      letter-spacing: .4px; color: var(--muted);
      text-transform: uppercase; margin-bottom: 7px;
    }
    .form-group input,
    .form-group textarea,
    .form-group select {
      width: 100%; padding: 11px 14px;
      border-radius: 10px; border: 1.5px solid var(--border);
      background: var(--cream); color: var(--text);
      font-family: 'DM Sans', sans-serif; font-size: .95rem;
      outline: none; transition: border-color .2s, background .2s;
      appearance: none; -webkit-appearance: none;
    }
    .form-group input:focus,
    .form-group textarea:focus,
    .form-group select:focus { border-color: var(--accent); background: var(--card); }
    .form-group textarea { min-height: 130px; resize: vertical; line-height: 1.6; }

    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    @media (max-width: 520px) { .form-row { grid-template-columns: 1fr; } }

    .img-preview {
      margin-top: 10px; width: 100%; height: 180px;
      object-fit: cover; border-radius: 10px;
      border: 1px solid var(--border); display: none;
    }
    .error-msg {
      background: rgba(192,57,43,.08); border: 1px solid rgba(192,57,43,.3);
      color: #c0392b; border-radius: 10px;
      padding: 12px 16px; font-size: .9rem; margin-bottom: 22px;
    }

    .form-actions { display: flex; align-items: center; gap: 12px; margin-top: 28px; flex-wrap: wrap; }
    .btn-primary {
      padding: 12px 28px; border-radius: 999px;
      background: var(--accent); color: #fff;
      font-family: 'DM Sans', sans-serif; font-size: .95rem; font-weight: 500;
      border: none; cursor: pointer;
      transition: background .2s, transform .15s, box-shadow .2s;
      box-shadow: 0 4px 16px rgba(201,79,30,.30);
    }
    .btn-primary:hover { background: var(--accent2); transform: translateY(-1px); }
    .btn-ghost {
      padding: 12px 24px; border-radius: 999px;
      background: transparent; color: var(--muted);
      font-family: 'DM Sans', sans-serif; font-size: .95rem; font-weight: 500;
      border: 1.5px solid var(--border); cursor: pointer;
      transition: border-color .2s, color .2s;
      text-decoration: none; display: inline-block;
    }
    .btn-ghost:hover { border-color: var(--muted); color: var(--text); }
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
      <a href="admin.php"><button class="btn-nav">← Admin</button></a>
    </div>
  </div>
</nav>

<main class="page">
  <div class="page-eyebrow">Admin — Recepten</div>
  <h1 class="page-title">Recept <em>bewerken</em></h1>

  <?php if ($error): ?>
    <div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="form-card">
    <form method="POST" action="">

      <div class="form-group">
        <label for="titel">Titel</label>
        <input type="text" id="titel" name="titel" required
               value="<?= htmlspecialchars($recept['titel']) ?>">
      </div>

      <div class="form-group">
        <label for="beschrijving">Beschrijving</label>
        <textarea id="beschrijving" name="beschrijving" required><?= htmlspecialchars($recept['beschrijving']) ?></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="duur">Bereidingstijd (min)</label>
          <input type="number" id="duur" name="duur" min="1" required
                 value="<?= htmlspecialchars($recept['duur']) ?>">
        </div>
        <div class="form-group">
          <label for="kcal">Calorieën (kcal)</label>
          <input type="number" id="kcal" name="kcal" min="1" required
                 value="<?= htmlspecialchars($kcalVal) ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="categorie_id">Categorie</label>
          <select id="categorie_id" name="categorie_id" required>
            <option value="">— Kies categorie —</option>
            <?php if ($cats): while ($c = $cats->fetch_assoc()): ?>
              <option value="<?= $c['id'] ?>" <?= $recept['categorie_id'] == $c['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['naam']) ?>
              </option>
            <?php endwhile; endif; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="country_id">Land</label>
          <select id="country_id" name="country_id" required>
            <option value="">— Kies land —</option>
            <?php if ($landen): while ($l = $landen->fetch_assoc()): ?>
              <option value="<?= $l['id'] ?>" <?= $recept['country_id'] == $l['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($l['naam']) ?>
              </option>
            <?php endwhile; endif; ?>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label for="image">Afbeelding (URL)</label>
        <input type="url" id="image" name="image" required
               value="<?= htmlspecialchars($recept['image']) ?>">
        <img id="imgPreview" class="img-preview" alt="Voorbeeld afbeelding">
      </div>

      <div class="form-actions">
        <button type="submit" class="btn-primary">💾 Wijzigingen opslaan</button>
        <a href="admin.php" class="btn-ghost">Annuleren</a>
      </div>

    </form>
  </div>
</main>

<script>
// Dark mode
const html = document.documentElement;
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

// Image preview
const imageInput = document.getElementById('image');
const preview    = document.getElementById('imgPreview');
function updatePreview() {
  const val = imageInput.value.trim();
  if (val) { preview.src = val; preview.style.display = 'block'; }
  else      { preview.style.display = 'none'; }
}
imageInput.addEventListener('input', updatePreview);
updatePreview();
</script>

</body>
</html>