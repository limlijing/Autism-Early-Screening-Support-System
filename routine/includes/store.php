<?php
/*
 * store.php - temporary data layer (NO database yet).
 * Everything is kept in $_SESSION so the whole module works on Laragon right away.
 * Later: replace the bodies of these functions with MySQL queries (your DAO classes)
 * and the pages do not need to change.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

// BASE url so links work on both http://routine.test and http://localhost/routine
$root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$proj = str_replace('\\', '/', dirname(__DIR__));
define('BASE', rtrim(substr($proj, strlen($root)), '/'));

function new_activity($id, $name, $time, $duration, $icon, $picture = '', $instr = '') {
    return [
        'id' => $id, 'name' => $name, 'time' => $time, 'duration' => $duration,
        'icon' => $icon, 'picture' => $picture, 'instructions' => $instr,
        'status' => 'Not Started', 'started_at' => null, 'rewarded' => false,
    ];
}

function seed() {
    return [
        'child'    => ['name' => 'Ethan Lee', 'age' => 6],
        'next_id'  => 6,
        'next_req' => 1,
        'stars'    => 0,
        'activities' => [
            new_activity(1, 'Brush teeth',   '07:30', 3,  '🪥'),
            new_activity(2, 'Eat breakfast', '07:45', 15, '🥣'),
            new_activity(3, 'Get dressed',   '08:15', 10, '👕'),
            new_activity(4, 'Draw a picture','09:00', 20, '🎨'),
            new_activity(5, 'Story time',    '10:00', 15, '📖'),
        ],
        'requests' => [],   // child requests and alerts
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
function get_activities() { $db =& db(); return $db['activities']; }

function find_index($id) {
    $db =& db();
    foreach ($db['activities'] as $i => $a) if ($a['id'] == $id) return $i;
    return -1;
}

function add_activity($name, $time, $duration, $icon, $picture, $instr) {
    $db =& db();
    $db['activities'][] = new_activity($db['next_id']++, $name, $time, $duration, $icon, $picture, $instr);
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
    foreach ($byId as $a) $new[] = $a;   // keep anything missing
    $db['activities'] = $new;
}

function set_status($id, $status) {
    $db =& db();
    $i = find_index($id);
    if ($i < 0) return;
    $db['activities'][$i]['status'] = $status;
    if ($status === 'In Progress') $db['activities'][$i]['started_at'] = time();
    if ($status === 'Completed' && !$db['activities'][$i]['rewarded']) {
        $db['activities'][$i]['rewarded'] = true;   // one star per activity only
        $db['stars']++;
    }
}

function current_index() {
    $db =& db();
    foreach ($db['activities'] as $i => $a)
        if (in_array($a['status'], ['Not Started', 'In Progress'])) return $i;
    return -1;
}
function next_index($cur) {
    $db =& db();
    $n = count($db['activities']);
    for ($i = $cur + 1; $i < $n; $i++)
        if (in_array($db['activities'][$i]['status'], ['Not Started', 'In Progress'])) return $i;
    return -1;
}

function stats() {
    $db =& db();
    $s = ['total' => 0, 'Completed' => 0, 'In Progress' => 0, 'Skipped' => 0, 'Stopped' => 0, 'Not Started' => 0];
    foreach ($db['activities'] as $a) { $s['total']++; $s[$a['status']]++; }
    $s['percent'] = $s['total'] ? round($s['Completed'] / $s['total'] * 100) : 0;
    return $s;
}

/* ---------- Requests / alerts from the child ---------- */
// 'Change Activity' needs a parent decision; 'Help' and 'Give Up' just notify the parent.
function add_request($activityId, $type) {
    $db =& db();
    $i = find_index($activityId);
    $db['requests'][] = [
        'id' => $db['next_req']++, 'activity_id' => $activityId,
        'activity_name' => $i >= 0 ? $db['activities'][$i]['name'] : '(deleted)',
        'type' => $type,
        'status' => $type === 'Change Activity' ? 'Pending' : 'New',
        'created' => date('d M Y, h:i A'), 'decided' => null,
    ];
}

function review_request($rid, $decision) {   // approve | dismiss | seen
    $db =& db();
    foreach ($db['requests'] as $k => $r) {
        if ($r['id'] != $rid) continue;
        $db['requests'][$k]['decided'] = date('d M Y, h:i A');
        if ($decision === 'approve') {
            $db['requests'][$k]['status'] = 'Approved';
            // approved change: move the activity to the end of the routine to try later
            $i = find_index($r['activity_id']);
            if ($i >= 0) {
                $a = $db['activities'][$i];
                array_splice($db['activities'], $i, 1);
                $a['status'] = 'Not Started'; $a['started_at'] = null;
                $db['activities'][] = $a;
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
    $db =& db();
    $n = 0;
    foreach ($db['requests'] as $r) if (in_array($r['status'], ['Pending', 'New'])) $n++;
    return $n;
}
