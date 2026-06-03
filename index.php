<?php
// circular-dashboard.php
// Ready-to-run single-file dashboard (PHP + HTML + CSS + JS)
// Place this file in your webroot (e.g. /opt/lampp/htdocs/dashboard/circular-dashboard.php)
// Default DB config (edit below):
// Database: plans_db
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

// ============================================================
//  SHARED UTILITIES
// ============================================================

/**
 * HTML-escape helper — short alias for htmlspecialchars with safe defaults.
 */
function esc(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Resolve the display date from the query-string (?d=YYYY-MM-DD) or default
 * to today. Returns an associative array with the display date and its
 * previous/next neighbours.
 */
function resolveDates(): array {
    $display = isset($_GET['d'])
        ? date('Y-m-d', strtotime($_GET['d']))
        : date('Y-m-d');

    return [
        'display' => $display,
        'prev'    => date('Y-m-d', strtotime($display . ' -1 day')),
        'next'    => date('Y-m-d', strtotime($display . ' +1 day')),
    ];
}

/**
 * Connect to MySQL, fetch tasks for $date whose category is in $categories,
 * and fill any missing categories with a default placeholder.
 *
 * Returns ['tasks' => [...], 'error' => string|null].
 */
function fetchTasks(array $dbConfig, array $categories, string $date): array {
    $mysqli = new mysqli(
        $dbConfig['host'],
        $dbConfig['user'],
        $dbConfig['pass'],
        $dbConfig['name']
    );

    if ($mysqli->connect_errno) {
        return [
            'tasks' => defaultTasks($categories),
            'error' => 'DB connection failed: ' . $mysqli->connect_error,
        ];
    }

    $placeholders = implode(',', array_fill(0, count($categories), '?'));
    $types        = str_repeat('s', count($categories) + 1);
    $sql          = "SELECT category, task, status, notes
                     FROM daily_tasks
                     WHERE date = ? AND category IN ($placeholders)";

    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return [
            'tasks' => defaultTasks($categories),
            'error' => 'DB query prepare failed: ' . $mysqli->error,
        ];
    }

    $params     = array_merge([$date], array_keys($categories));
    $bindNames  = [$types];
    foreach ($params as $i => $param) {
        $bindNames[] = &$params[$i];
    }
    call_user_func_array([$stmt, 'bind_param'], $bindNames);
    $stmt->execute();

    $res   = $stmt->get_result();
    $tasks = [];
    while ($row = $res->fetch_assoc()) {
        $tasks[$row['category']] = [
            'task'   => $row['task'],
            'status' => (int) $row['status'],
            'notes'  => $row['notes'],
        ];
    }
    $stmt->close();

    return [
        'tasks' => array_replace(defaultTasks($categories), $tasks),
        'error' => null,
    ];
}

/**
 * Build placeholder entries for every category (used when no DB row exists).
 */
function defaultTasks(array $categories): array {
    $defaults = [];
    foreach ($categories as $key => $label) {
        $defaults[$key] = ['task' => '(No task set)', 'status' => 0, 'notes' => ''];
    }
    return $defaults;
}

/**
 * Render an SVG circular progress ring.
 * $pct: 0-100 completion value.
 */
function progressRing(int $pct): string {
    $arc  = 'M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831'
          . ' a 15.9155 15.9155 0 0 1 0 -31.831';
    $dash = max(0, min(100, $pct));

    return <<<SVG
<svg class="progress" viewBox="0 0 36 36" aria-hidden="true">
  <path d="$arc" fill="none" stroke="#eee" stroke-width="2"></path>
  <path d="$arc" fill="none" stroke="rgba(42,157,143,0.95)"
        stroke-width="2" stroke-linecap="round"
        stroke-dasharray="$dash 100"></path>
</svg>
SVG;
}

/**
 * Generate CSS rules that position N items evenly around a circle.
 * Each rule uses the rotate-translate-counter-rotate trick.
 */
function circlePositionCSS(int $count): string {
    $css   = '';
    $step  = 360 / $count;
    for ($i = 1; $i <= $count; $i++) {
        $angle = ($i - 1) * $step;
        $css  .= ".item-$i{"
               . "transform:rotate({$angle}deg) translate(var(--radius)) rotate(-{$angle}deg);"
               . "left:50%;top:50%"
               . "}\n";
    }
    return $css;
}

// ============================================================
//  CONFIGURATION
// ============================================================

$dbConfig = [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',
    'name' => 'plans_db',
];

$categories = [
    'quran'      => 'Quran Hifz Revision',
    'project'    => 'Project of the Week',
    'subject'    => 'Subject of the Day',
    'book'       => 'Book of the Day',
    'religious'  => 'Religious Book of the Day',
    'electrical' => 'Past Knowledge (Electrical)',
];

$icons = [
    'quran'      => '📖',
    'project'    => '💻',
    'subject'    => '📚',
    'book'       => '📘',
    'religious'  => '🕌',
    'electrical' => '🔌',
];

// ============================================================
//  DATA
// ============================================================

$dates   = resolveDates();
$result  = fetchTasks($dbConfig, $categories, $dates['display']);
$tasks   = $result['tasks'];
$errorMsg = $result['error'];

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
    /* Dark-mode overrides via class toggle */
    body.dark{--bg:#111219;--card:#116;--center:#0f1724;color:#e6eef6}

    *{box-sizing:border-box;font-family:system-ui,-apple-system,Segoe UI,Roboto,'Helvetica Neue',Arial}
    body{background:var(--bg);margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
    .wrap{display:flex;flex-direction:column;align-items:center;gap:16px}
    .controls{display:flex;gap:8px;align-items:center}
    .btn{padding:8px 12px;border-radius:8px;border:0;background:#111;color:#fff;cursor:pointer}
    .toggle{padding:6px 10px;border-radius:20px;border:1px solid #ddd;background:#fff;cursor:pointer}

    .circle-dashboard{position:relative;width:var(--size);height:var(--size);border-radius:50%;display:block}
    .circle-dashboard::after{content:'';position:absolute;inset:0;border-radius:50%;box-shadow:0 8px 30px rgba(0,0,0,0.08) inset}

    .circle-item{position:absolute;width:var(--item-size);height:var(--item-size);border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:8px;backdrop-filter:blur(4px);box-shadow:0 6px 18px rgba(0,0,0,0.08);cursor:default}
    .circle-item .icon{font-size:22px;margin-bottom:6px}
    .circle-item .label{font-size:12px;font-weight:700}
    .circle-item .task{font-size:12px;margin-top:6px}

    .center-circle{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:140px;height:140px;border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#fff;background:var(--center);box-shadow:0 10px 30px rgba(0,0,0,0.12)}
    .center-circle .date{font-weight:700}
    .center-circle .title{font-size:12px;margin-top:6px}

    /* Generated item positions */
    <?php echo circlePositionCSS(count($categories)); ?>

    @media (max-width:520px){
      :root{--size:320px;--item-size:86px;--radius:110px}
      .center-circle{width:110px;height:110px}
    }

    svg.progress{width:56px;height:56px}
    .task-text{font-size:11px}
    .notes{font-size:11px;margin-top:6px;color:var(--muted);max-width:120px;overflow:hidden;text-overflow:ellipsis}
    .error{color:#800;border:1px solid #f0a;padding:8px;border-radius:6px;background:#fff7fb}
  </style>
</head>
<body>
<div class="wrap">
  <div class="controls">
    <form method="get" style="display:inline" id="navForm">
      <input type="hidden" name="d" id="dInput" value="<?= esc($dates['display']) ?>">
    </form>
    <button class="btn" onclick="navigate('<?= esc($dates['prev']) ?>')">← Prev</button>
    <button class="btn" onclick="navigate('<?= esc($dates['next']) ?>')">Next →</button>
    <button class="toggle" onclick="goToday()">Today</button>
    <div style="width:12px"></div>
    <label class="toggle"><input type="checkbox" id="darkToggle" onchange="toggleDark(this.checked)" style="margin-right:6px">Dark</label>
  </div>

  <?php if ($errorMsg): ?>
    <div class="error"><?= esc($errorMsg) ?></div>
  <?php endif; ?>

  <div class="circle-dashboard" role="application" aria-label="Daily circular dashboard">

    <?php $i = 1; foreach ($categories as $key => $label):
      $t     = $tasks[$key]['task'];
      $s     = (int) $tasks[$key]['status'];
      $notes = $tasks[$key]['notes'];
      $icon  = $icons[$key] ?? '•';
    ?>
      <div class="circle-item item-<?= $i ?>" id="<?= esc($key) ?>">
        <div class="icon"><?= $icon ?></div>
        <div class="label"><?= esc($label) ?></div>
        <div style="height:6px"></div>
        <?= progressRing($s) ?>
        <div class="task-text task"><?= esc($t) ?></div>
        <?php if (!empty($notes)): ?>
          <div class="notes"><?= esc($notes) ?></div>
        <?php endif; ?>
      </div>
    <?php $i++; endforeach; ?>

    <div class="center-circle">
      <div class="date"><?= date('l, d M Y', strtotime($dates['display'])) ?></div>
      <div class="title">My Day</div>
    </div>

  </div>

  <div style="font-size:13px;color:#555;max-width:720px;text-align:center">
    Tip: Edit the DB connection at top of the file. Use the SQL in the comments to create the table if you haven't. You can update 'status' (0-100) to show progress.
  </div>
</div>

<script>
  function navigate(d){
    document.getElementById('dInput').value = d;
    document.getElementById('navForm').submit();
  }
  function goToday(){
    navigate(new Date().toISOString().slice(0,10));
  }
  function toggleDark(on){
    document.body.classList.toggle('dark', on);
  }
</script>
</body>
</html>
