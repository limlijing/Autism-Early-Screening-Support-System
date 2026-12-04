<?php
/*
 * store.php - temporary data layer (NO database yet).
 * Data lives in $_SESSION so everything works on Laragon right away.
 * Later: replace the bodies of these functions with MySQL queries (your DAO classes).
 */
if (session_status() === PHP_SESSION_NONE) session_start();

// BASE url so links work on http://routine.test and http://localhost/routine
$root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$proj = str_replace('\\', '/', dirname(__DIR__));
define('BASE', rtrim(substr($proj, strlen($root)), '/'));

function today() { return date('Y-m-d'); }

function new_activity($id, $name, $time, $duration, $icon, $picture = '', $instr = '', $date = null) {
    return [
        'id' => $id, 'name' => $name, 'time' => $time, 'duration' => $duration,
        'icon' => $icon, 'picture' => $picture, 'instructions' => $instr,
        'date' => $date ?: today(),
        'status' => 'Not Started', 'started_at' => null, 'rewarded' => false,
    ];
}

// choices shown on the child's "Change Activity" screen
function change_options() {
    return ['Play Puzzle' => '🧩', 'Drawing' => '🎨', 'Listen Music' => '🎵',
            'Rest / Quiet Time' => '🌙', 'Read a Book' => '📖', 'Walk Around' => '🚶'];
}
// reward shop: key => [name, icon, star cost]
function reward_items() {
    return ['game' => ['Extra Game Time', '🎮', 5], 'story' => ['Extra Story Time', '📖', 3],
            'cartoon' => ['Watch Cartoons', '📺', 4], 'sticker' => ['New Toy or Sticker', '🧸', 10]];
}
function preset_icons() {
    return ['⏰','🪥','🥣','🎒','🍱','🛏️','🚿','👕','📚','✏️','🎮','🧸','🎨','🧩','🎵','🍎','⚽','🚌'];
}

function seed() {
    return [
        'child'    => ['name' => 'Lily', 'age' => 5, 'info' => 'Age 5 • Autism • Mrs Lee'],
        'next_id'  => 6,
        'next_req' => 1,
        'stars'    => 0,
        'redeemed' => [],
        'requests' => [],
        'activities' => [
            new_activity(1, 'Wake up',            '06:30', 5,  '⏰'),
            new_activity(2, 'Brush teeth',        '07:00', 3,  '🪥'),
            new_activity(3, 'Breakfast',          '07:15', 15, '🥣'),
            new_activity(4, 'Get ready for school','07:45', 10, '🎒'),
            new_activity(5, 'Lunch',              '12:00', 30, '🍱'),
        ],
    ];
}
if (!isset($_SESSION['aess'])) $_SESSION['aess'] = seed();
function &db() { return $_SESSION['aess']; }

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function go($url) { header('Location: ' . $url); exit; }
function flash($msg, $type = 'ok') { $_SESSION['flash'] = [$msg, $type]; }
function show_flash() {
    if (!empty($_SESSION['flash'])) {
        list($m, $t) = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="flash ' . e($t) . '">' . e($m) . '</div>';
    }
}

/* ---------- Activities ---------- */
function day_activities($date = null) {
    $date = $date ?: today();
    $db = db(); $out = [];
    foreach ($db['activities'] as $a) if ($a['date'] === $date) $out[] = $a;
    return $out;
}
function find_index($id) {
    $db = db();
    foreach ($db['activities'] as $i => $a) if ($a['id'] == $id) return $i;
    return -1;
}
function add_activity($name, $time, $duration, $icon, $picture, $instr, $date) {
    $db =& db();
    $db['activities'][] = new_activity($db['next_id']++, $name, $time, $duration, $icon, $picture, $instr, $date);
    // keep each day sorted the way the parent arranged it; new one goes last
}
function delete_activity($id) {
    $db =& db();
    $i = find_index($id);
    if ($i >= 0) array_splice($db['activities'], $i, 1);
}
function reorder_activities($ids) {
    $db =& db();
    $byId = [];
    foreach ($db['activities'] as $a) $byId[$a['id']] = $a;
    $new = [];
    foreach ($ids as $id) if (isset($byId[$id])) { $new[] = $byId[$id]; unset($byId[$id]); }
    foreach ($byId as $a) $new[] = $a;
    $db['activities'] = $new;
}
function set_status($id, $status) {
    $db =& db();
    $i = find_index($id);
    if ($i < 0) return;
    $db['activities'][$i]['status'] = $status;
    if ($status === 'In Progress') $db['activities'][$i]['started_at'] = time();
    if ($status === 'Completed' && !$db['activities'][$i]['rewarded']) {
        $db['activities'][$i]['rewarded'] = true;   // one star per activity
        $db['stars']++;
    }
}
function is_open($a) { return in_array($a['status'], ['Not Started', 'In Progress']); }
function current_activity() {
    foreach (day_activities() as $a) if (is_open($a)) return $a;
    return null;
}
function next_activity($afterId) {
    $found = false;
    foreach (day_activities() as $a) {
        if ($found && is_open($a)) return $a;
        if ($a['id'] == $afterId) $found = true;
    }
    return null;
}
function stats($date = null) {
    $s = ['total' => 0, 'Completed' => 0, 'In Progress' => 0, 'Not Started' => 0, 'Skipped' => 0, 'Stopped' => 0];
    foreach (day_activities($date) as $a) { $s['total']++; $s[$a['status']]++; }
    $s['percent'] = $s['total'] ? round($s['Completed'] / $s['total'] * 100) : 0;
    return $s;
}

/* ---------- Requests / alerts from the child ---------- */
// 'Change Activity' needs a decision. 'Give Up' and 'Help' only notify the parent.
function add_request($activityId, $type, $detail = '') {
    $db =& db();
    $i = find_index($activityId);
    $db['requests'][] = [
        'id' => $db['next_req']++, 'activity_id' => $activityId,
        'activity_name' => $i >= 0 ? $db['activities'][$i]['name'] : '(deleted)',
        'type' => $type, 'detail' => $detail,
        'status' => $type === 'Change Activity' ? 'Pending' : 'New',
        'time' => date('h:i A'), 'created' => date('d M Y, h:i A'),
    ];
}
function review_request($rid, $decision) {   // approve | dismiss | seen
    $db =& db();
    foreach ($db['requests'] as $k => $r) {
        if ($r['id'] != $rid) continue;
        if ($decision === 'approve') {
            $db['requests'][$k]['status'] = 'Approved';
            $i = find_index($r['activity_id']);
            if ($i >= 0) {
                // requested activity takes the place of the current one; the original goes to the end
                $opts = change_options();
                $orig = $db['activities'][$i];
                $new = new_activity($db['next_id']++, $r['detail'] ?: 'Different activity', date('H:i'), 15,
                                    $opts[$r['detail']] ?? '⭐', '', '', $orig['date']);
                $orig['status'] = 'Not Started'; $orig['started_at'] = null;
                $db['activities'][$i] = $new;
                $db['activities'][] = $orig;
            }
        } elseif ($decision === 'dismiss') {
            $db['requests'][$k]['status'] = 'Dismissed';
        } else {
            $db['requests'][$k]['status'] = 'Seen';
        }
        break;
    }
}
function pending_count() {
    $db = db(); $n = 0;
    foreach ($db['requests'] as $r) if (in_array($r['status'], ['Pending', 'New'])) $n++;
    return $n;
}

/* ---------- Rewards ---------- */
function redeem($key) {
    $db =& db();
    $items = reward_items();
    if (!isset($items[$key]) || $db['stars'] < $items[$key][2]) return false;
    $db['stars'] -= $items[$key][2];
    $db['redeemed'][] = $items[$key][0];
    return true;
}
