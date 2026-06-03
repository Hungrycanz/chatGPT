<?php
// circular-dashboard.php
// Ready-to-run single-file dashboard (PHP + HTML + CSS + JS)
// Place this file in your webroot (e.g. /opt/lampp/htdocs/dashboard/circular-dashboard.php)
//
// DB config is read from environment variables (see .env.example).
// Table: daily_tasks
// SQL to create the table (run once):
/*
CREATE DATABASE IF NOT EXISTS plans_db DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE plans_db;
CREATE TABLE IF NOT EXISTS daily_tasks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category VARCHAR(64) NOT NULL,
  task TEXT NOT NULL,
  date DATE NOT NULL,
  status TINYINT NOT NULL DEFAULT 0,
  notes TEXT NULL
);
-- Example rows:
INSERT INTO daily_tasks (category, task, date, status) VALUES
('quran','Revise Juz 15','2025-10-23',40),
('project','Work on IoT sensor read','2025-10-23',20),
('subject','Study Digital Logic chapter 3','2025-10-23',0),
('book','Read 20 pages of Atomic Habits','2025-10-23',0),
('religious','Read Tafsir al-Jalalayn 1 chapter','2025-10-23',0),
('electrical','Revise transient analysis notes','2025-10-23',10);
*/

// --------------- SECURITY -----------------
// Suppress PHP error output in production; log instead
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

// ---------- SESSION AUTH GATE -------------
session_start();
$dashPassword = getenv('DASHBOARD_PASSWORD');
// When a password is configured, require authentication
if ($dashPassword !== false && $dashPassword !== '') {
    if (isset($_POST['_logout'])) {
        session_destroy();
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
        exit;
    }
    if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
            if (hash_equals($dashPassword, $_POST['password'])) {
                session_regenerate_id(true);
                $_SESSION['authenticated'] = true;
            } else {
                $loginError = 'Invalid password.';
            }
        }
        if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
            // Render minimal login form and exit
            ?>
            <!doctype html>
            <html lang="en"><head><meta charset="utf-8"><title>Login</title>
            <style>body{font-family:system-ui;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f7f7f8}
            form{background:#fff;padding:32px;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,.08);text-align:center}
            input[type=password]{padding:8px 12px;border:1px solid #ccc;border-radius:6px;width:220px}
            button{padding:8px 16px;border:0;border-radius:6px;background:#264653;color:#fff;cursor:pointer;margin-top:8px}
            .err{color:#b00;font-size:13px;margin-top:8px}</style></head>
            <body><form method="post">
            <h3>Dashboard Login</h3>
            <input type="password" name="password" placeholder="Password" required autofocus><br>
            <button type="submit">Log in</button>
            <?php if (isset($loginError)): ?><div class="err"><?php echo htmlspecialchars($loginError); ?></div><?php endif; ?>
            </form></body></html>
            <?php
            exit;
        }
    }
}

// ----------------- CONFIG -----------------
$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbUser = getenv('DB_USER') ?: 'dashboard_user';
$dbPass = getenv('DB_PASS') ?: '';
$dbName = getenv('DB_NAME') ?: 'plans_db';
// ------------------------------------------

// categories we will display (6)
$categories = [
  'quran' => 'Quran Hifz Revision',
  'project' => 'Project of the Week',
  'subject' => 'Subject of the Day',
  'book' => 'Book of the Day',
  'religious' => 'Religious Book of the Day',
  'electrical' => 'Past Knowledge (Electrical)'
];

// date handling: allow ?d=YYYY-MM-DD to navigate days
if (isset($_GET['d'])) {
    $displayDate = date('Y-m-d', strtotime($_GET['d']));
} else {
    $displayDate = date('Y-m-d');
}

// connect
$mysqli = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($mysqli->connect_errno) {
    error_log('Dashboard DB connection failed: ' . $mysqli->connect_error);
    $errorMsg = "Unable to connect to the database. Please check server configuration.";
    $tasks = [];
} else {
    // prepare statement with IN list
    $placeholders = implode(',', array_fill(0, count($categories), '?'));
    $types = str_repeat('s', count($categories) + 1); // categories + date

    // fetch rows for the date
    $sql = "SELECT category, task, status, notes FROM daily_tasks WHERE date = ? AND category IN ($placeholders)";
    $stmt = $mysqli->prepare($sql);
    if ($stmt) {
        // bind params dynamically
        $params = array_merge([$displayDate], array_keys($categories));
        $refs = [];
        $refs[] = & $types;
        // we need to use call_user_func_array with references
        $bind_names[] = $types;
        foreach ($params as $i => $param) {
            $bind_names[] = & $params[$i];
        }
        // bind
        call_user_func_array(array($stmt, 'bind_param'), $bind_names);
        $stmt->execute();
        $res = $stmt->get_result();
        $tasks = [];
        while ($row = $res->fetch_assoc()) {
            $tasks[$row['category']] = [
                'task' => $row['task'],
                'status' => (int)$row['status'],
                'notes' => $row['notes']
            ];
        }
        $stmt->close();
    } else {
        error_log('Dashboard DB query prepare failed: ' . $mysqli->error);
        $errorMsg = "A database error occurred. Please try again later.";
        $tasks = [];
    }
}

// ensure each category has an entry (placeholder if missing)
foreach ($categories as $key => $label) {
    if (!isset($tasks[$key])) {
        $tasks[$key] = ['task' => "(No task set)", 'status' => 0, 'notes' => ''];
    }
}

// helper for previous / next dates
$prevDate = date('Y-m-d', strtotime($displayDate . ' -1 day'));
$nextDate = date('Y-m-d', strtotime($displayDate . ' +1 day'));

// map icons (unicode emoji) — you can replace with images or font icons
$icons = [
  'quran' => '📖',
  'project' => '💻',
  'subject' => '📚',
  'book' => '📘',
  'religious' => '🕌',
  'electrical' => '🔌'
];

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Circular Dashboard — Personal Plans</title>
  <style>
    :root{
      --size:420px;
      --item-size:110px;
      --radius:150px;
      --bg:#f7f7f8;
      --card:#2a9d8f;
      --center:#264653;
      --muted:#333333cc;
      --glass: rgba(255,255,255,0.7);
    }
    *{box-sizing:border-box;font-family:system-ui,-apple-system,Segoe UI,Roboto,'Helvetica Neue',Arial}
    body{background:var(--bg);margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
    .wrap{display:flex;flex-direction:column;align-items:center;gap:16px}
    .controls{display:flex;gap:8px;align-items:center}
    .btn{padding:8px 12px;border-radius:8px;border:0;background:#111;color:#fff;cursor:pointer}
    .toggle{padding:6px 10px;border-radius:20px;border:1px solid #ddd;background:#fff;cursor:pointer}

    .circle-dashboard{position:relative;width:var(--size);height:var(--size);border-radius:50%;display:block;}
    .circle-dashboard::after{content:'';position:absolute;inset:0;border-radius:50%;box-shadow:0 8px 30px rgba(0,0,0,0.08) inset}

    .circle-item{position:absolute;width:var(--item-size);height:var(--item-size);border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:8px;backdrop-filter: blur(4px);box-shadow:0 6px 18px rgba(0,0,0,0.08);cursor:default}
    .circle-item .icon{font-size:22px;margin-bottom:6px}
    .circle-item .label{font-size:12px;font-weight:700}
    .circle-item .task{font-size:12px;margin-top:6px}

    /* center */
    .center-circle{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:140px;height:140px;border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff;background:var(--center);box-shadow:0 10px 30px rgba(0,0,0,0.12)}
    .center-circle .date{font-weight:700}
    .center-circle .title{font-size:12px;margin-top:6px}

    /* position 6 items evenly */
    /* angles: 0,60,120,180,240,300 */
    .item-1{transform: rotate(0deg) translate(var(--radius)) rotate(0deg); left:50%; top:50%;}
    .item-2{transform: rotate(60deg) translate(var(--radius)) rotate(-60deg); left:50%; top:50%;}
    .item-3{transform: rotate(120deg) translate(var(--radius)) rotate(-120deg); left:50%; top:50%;}
    .item-4{transform: rotate(180deg) translate(var(--radius)) rotate(-180deg); left:50%; top:50%;}
    .item-5{transform: rotate(240deg) translate(var(--radius)) rotate(-240deg); left:50%; top:50%;}
    .item-6{transform: rotate(300deg) translate(var(--radius)) rotate(-300deg); left:50%; top:50%;}

    /* small responsive */
    @media (max-width:520px){
      :root{--size:320px;--item-size:86px;--radius:110px}
      .center-circle{width:110px;height:110px}
    }

    /* progress ring small */
    svg.progress{width:56px;height:56px}
    .task-text{font-size:11px}

    /* tooltip-like notes */
    .notes{font-size:11px;margin-top:6px;color:var(--muted);max-width:120px;overflow:hidden;text-overflow:ellipsis}

    /* error box */
    .error{color:#800;border:1px solid #f0a;padding:8px;border-radius:6px;background:#fff7fb}

  </style>
</head>
<body>
<div class="wrap">
  <div class="controls">
    <form method="get" style="display:inline" id="navForm">
      <input type="hidden" name="d" id="dInput" value="<?php echo htmlspecialchars($displayDate); ?>">
    </form>
    <button class="btn" onclick="navigate('<?php echo $prevDate; ?>')">← Prev</button>
    <button class="btn" onclick="navigate('<?php echo $nextDate; ?>')">Next →</button>
    <button class="toggle" onclick="goToday()">Today</button>
    <div style="width:12px"></div>
    <label class="toggle"><input type="checkbox" id="darkToggle" onchange="toggleDark(this.checked)" style="margin-right:6px">Dark</label>
    <?php if (isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true): ?>
      <form method="post" style="display:inline"><button class="toggle" name="_logout" value="1">Logout</button></form>
    <?php endif; ?>
  </div>

  <?php if (isset($errorMsg)): ?>
    <div class="error"><?php echo htmlspecialchars($errorMsg); ?></div>
  <?php endif; ?>

  <div class="circle-dashboard" role="application" aria-label="Daily circular dashboard">

    <?php $i=1; foreach($categories as $key => $label):
      $t = $tasks[$key]['task'];
      $s = intval($tasks[$key]['status']);
      $notes = $tasks[$key]['notes'];
      $icon = isset($icons[$key]) ? $icons[$key] : '•';
    ?>
      <div class="circle-item item-<?php echo $i; ?>" id="<?php echo $key; ?>">
        <div class="icon"><?php echo $icon; ?></div>
        <div class="label"><?php echo htmlspecialchars($label); ?></div>
        <div style="height:6px"></div>
        <!-- progress ring -->
        <svg class="progress" viewBox="0 0 36 36" aria-hidden="true">
          <path d="M18 2.0845
                    a 15.9155 15.9155 0 0 1 0 31.831
                    a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#eee" stroke-width="2"></path>
          <?php
            $pct = max(0, min(100, $s));
            $dash = ($pct/100) * 100;
            // stroke-dasharray uses percentage of circumference when viewBox 36
          ?>
          <path stroke-linecap="round" fill="none" stroke-width="2" stroke="rgba(42,157,143,0.95)" stroke-dasharray="<?php echo $dash; ?> 100" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"></path>
        </svg>
        <div class="task-text task"><?php echo htmlspecialchars($t); ?></div>
        <?php if (!empty($notes)): ?>
          <div class="notes"><?php echo htmlspecialchars($notes); ?></div>
        <?php endif; ?>
      </div>
    <?php $i++; endforeach; ?>

    <div class="center-circle">
      <div class="date"><?php echo date('l, d M Y', strtotime($displayDate)); ?></div>
      <div class="title">My Day</div>
    </div>

  </div>

  <div style="font-size:13px;color:#555;max-width:720px;text-align:center">
    Tip: Set DB credentials via environment variables (DB_HOST, DB_USER, DB_PASS, DB_NAME). Use the SQL in the comments to create the table. You can update 'status' (0-100) to show progress.
  </div>
</div>

<script>
  function navigate(d){
    document.getElementById('dInput').value = d;
    document.getElementById('navForm').submit();
  }
  function goToday(){
    const today = new Date();
    const s = today.toISOString().slice(0,10);
    navigate(s);
  }
  function toggleDark(on){
    if(on){
      document.documentElement.style.setProperty('--bg','#111219');
      document.documentElement.style.setProperty('--card','#116');
      document.documentElement.style.setProperty('--center','#0f1724');
      document.body.style.color = '#e6eef6';
    } else {
      document.documentElement.style.setProperty('--bg','#f7f7f8');
      document.documentElement.style.setProperty('--card','#2a9d8f');
      document.documentElement.style.setProperty('--center','#264653');
      document.body.style.color = '';
    }
  }
</script>
</body>
</html>
