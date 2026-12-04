<?php
/*
 * store.php - temporary data layer (NO database yet).
 * Data lives in $_SESSION so everything works on Laragon right away.
 * Later: replace the bodies of these functions with MySQL queries (your DAO classes).
 */
if (session_status() === PHP_SESSION_NONE) session_start();

$root = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$proj = str_replace('\\', '/', dirname(__DIR__));
define('BASE', rtrim(substr($proj, strlen($root)), '/'));
define('DATA_VERSION', 3);

function today() { return date('Y-m-d'); }
function valid_date($s, $default) { return (is_string($s) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) ? $s : $default; }

/* ---------- constructors ---------- */
function new_activity($id, $cid, $name, $time, $duration, $icon, $picture = '', $instr = '', $date = null) {
    return [
        'id' => $id, 'child_id' => $cid, 'name' => $name, 'time' => $time, 'duration' => $duration,
        'icon' => $icon, 'picture' => $picture, 'instructions' => $instr, 'date' => $date ?: today(),
        'status' => 'Not Started', 'started_at' => null, 'rewarded' => false,
    ];
}
function mk_child($id, $name, $dob, $gender, $diag, $notes, $photo = '') {
    return ['id' => $id, 'name' => $name, 'dob' => $dob, 'gender' => $gender, 'diagnosis' => $diag,
            'notes' => $notes, 'photo' => $photo, 'stars' => 0, 'redeemed' => []];
}
function change_options() {
    return ['Play Puzzle' => '🧩', 'Drawing' => '🎨', 'Listen Music' => '🎵',
            'Rest / Quiet Time' => '🌙', 'Read a Book' => '📖', 'Walk Around' => '🚶'];
}
function reward_items() {
    return ['game' => ['Extra Game Time', '🎮', 5], 'story' => ['Extra Story Time', '📖', 3],
            'cartoon' => ['Watch Cartoons', '📺', 4], 'sticker' => ['New Toy or Sticker', '🧸', 10]];
}
function preset_icons() {
    return ['⏰','🪥','🥣','🎒','🍱','🛏️','🚿','👕','📚','✏️','🎮','🧸','🎨','🧩','🎵','🍎','⚽','🚌'];
}

function seed() {
    return [
        'v' => DATA_VERSION,
        'parent' => ['name' => 'Mrs Lee', 'email' => 'mrslee@example.com', 'phone' => '012-345 6789',
                     'hash' => password_hash('parent123', PASSWORD_DEFAULT)],
        'children' => [1 => mk_child(1, 'Lily', date('Y-m-d', strtotime('-5 years -2 months')), 'Female', 'Autism Spectrum Disorder', '')],
        'active' => 1, 'next_child' => 2, 'next_id' => 6, 'next_req' => 1, 'next_note' => 2, 'next_scr' => 1,
        'requests' => [], 'screenings' => [],
        'notifications' => [['id' => 1, 'text' => 'Welcome! Set up your child\'s routine under Daily Routine.', 'icon' => '👋',
                             'time' => date('d M Y, h:i A'), 'read' => false, 'link' => 'routine.php']],
        'activities' => [
            new_activity(1, 1, 'Wake up',             '06:30', 5,  '⏰'),
            new_activity(2, 1, 'Brush teeth',         '07:00', 3,  '🪥'),
            new_activity(3, 1, 'Breakfast',           '07:15', 15, '🥣'),
            new_activity(4, 1, 'Get ready for school','07:45', 10, '🎒'),
            new_activity(5, 1, 'Lunch',               '12:00', 30, '🍱'),
        ],
    ];
}
if (!isset($_SESSION['aess']) || ($_SESSION['aess']['v'] ?? 0) !== DATA_VERSION) $_SESSION['aess'] = seed();
function &db() { return $_SESSION['aess']; }

/* ---------- small helpers ---------- */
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
function save_upload($field) {   // '' = nothing uploaded, false = rejected, string = saved file name
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return '';
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']) || $_FILES[$field]['size'] > 2 * 1024 * 1024) return false;
    $name = uniqid('img_') . '.' . $ext;
    move_uploaded_file($_FILES[$field]['tmp_name'], dirname(__DIR__) . '/assets/uploads/' . $name);
    return $name;
}

/* ---------- Parent profile ---------- */
function parent_info() { $db = db(); return $db['parent']; }
function update_parent($name, $email, $phone) {
    $db =& db(); $db['parent']['name'] = $name; $db['parent']['email'] = $email; $db['parent']['phone'] = $phone;
}
function change_password($old, $new) {
    $db =& db();
    if (!password_verify($old, $db['parent']['hash'])) return false;
    $db['parent']['hash'] = password_hash($new, PASSWORD_DEFAULT);
    return true;
}

/* ---------- Children ---------- */
function children() { $db = db(); return $db['children']; }
function cur_child() { $db = db(); return $db['children'][$db['active']]; }
function set_active_child($id) { $db =& db(); if (isset($db['children'][$id])) $db['active'] = $id; }
function age_text($dob) {
    if (!$dob) return '';
    $d = (new DateTime($dob))->diff(new DateTime());
    return $d->y >= 2 ? 'Age ' . $d->y : ($d->y * 12 + $d->m) . ' months';
}
function child_info($c) { return age_text($c['dob']) . ' • ' . $c['diagnosis']; }
function child_avatar($c) {
    if (!empty($c['photo'])) return '<img src="' . BASE . '/assets/uploads/' . e($c['photo']) . '" alt="">';
    return $c['gender'] === 'Male' ? '👦' : ($c['gender'] === 'Female' ? '👧' : '🧒');
}
function add_child($name, $dob, $gender, $diag, $notes, $photo) {
    $db =& db(); $id = $db['next_child']++;
    $db['children'][$id] = mk_child($id, $name, $dob, $gender, $diag, $notes, $photo);
    return $id;
}
function update_child($id, $name, $dob, $gender, $diag, $notes, $photo) {
    $db =& db();
    if (!isset($db['children'][$id])) return;
    $c =& $db['children'][$id];
    $c['name'] = $name; $c['dob'] = $dob; $c['gender'] = $gender; $c['diagnosis'] = $diag; $c['notes'] = $notes;
    if ($photo !== null && $photo !== '') $c['photo'] = $photo;
}
function delete_child($id) {
    $db =& db();
    if (count($db['children']) <= 1 || !isset($db['children'][$id])) return false;
    unset($db['children'][$id]);
    foreach (['activities', 'requests', 'screenings'] as $k)
        $db[$k] = array_values(array_filter($db[$k], function ($x) use ($id) { return $x['child_id'] != $id; }));
    if ($db['active'] == $id) $db['active'] = array_key_first($db['children']);
    return true;
}

/* ---------- Notifications (for the parent) ---------- */
function add_notification($text, $icon = '🔔', $link = '') {
    $db =& db();
    $db['notifications'][] = ['id' => $db['next_note']++, 'text' => $text, 'icon' => $icon,
                              'time' => date('d M Y, h:i A'), 'read' => false, 'link' => $link];
}
function unread_count() { $db = db(); $n = 0; foreach ($db['notifications'] as $x) if (!$x['read']) $n++; return $n; }
function mark_read($id) { $db =& db(); foreach ($db['notifications'] as $k => $x) if ($x['id'] == $id) $db['notifications'][$k]['read'] = true; }
function mark_all_read() { $db =& db(); foreach ($db['notifications'] as $k => $x) $db['notifications'][$k]['read'] = true; }
function delete_notification($id) {
    $db =& db();
    $db['notifications'] = array_values(array_filter($db['notifications'], function ($x) use ($id) { return $x['id'] != $id; }));
}
function clear_notifications() { $db =& db(); $db['notifications'] = []; }

/* ---------- Activities ---------- */
function range_activities($from, $to, $cid = null) {
    $db = db(); $cid = $cid ?: $db['active']; $out = [];
    foreach ($db['activities'] as $a)
        if ($a['child_id'] == $cid && $a['date'] >= $from && $a['date'] <= $to) $out[] = $a;
    usort($out, function ($x, $y) { return strcmp($x['date'], $y['date']); });
    return $out;
}
function day_activities($date = null, $cid = null) { $date = $date ?: today(); return range_activities($date, $date, $cid); }
function find_index($id) {
    $db = db();
    foreach ($db['activities'] as $i => $a) if ($a['id'] == $id) return $i;
    return -1;
}
function get_activity($id) { $db = db(); $i = find_index($id); return $i >= 0 ? $db['activities'][$i] : null; }
function add_activity($name, $time, $duration, $icon, $picture, $instr, $date) {
    $db =& db();
    $db['activities'][] = new_activity($db['next_id']++, $db['active'], $name, $time, $duration, $icon, $picture, $instr, $date);
}
function update_activity($id, $name, $time, $duration, $icon, $picture, $instr) {
    $db =& db(); $i = find_index($id);
    if ($i < 0) return;
    $a =& $db['activities'][$i];
    $a['name'] = $name; $a['time'] = $time; $a['duration'] = $duration; $a['icon'] = $icon; $a['instructions'] = $instr;
    if ($picture !== null && $picture !== '') $a['picture'] = $picture;
}
function delete_activity($id) {
    $db =& db(); $i = find_index($id);
    if ($i >= 0) array_splice($db['activities'], $i, 1);
}
function reorder_activities($ids) {
    $db =& db(); $byId = [];
    foreach ($db['activities'] as $a) $byId[$a['id']] = $a;
    $new = [];
    foreach ($ids as $id) if (isset($byId[$id])) { $new[] = $byId[$id]; unset($byId[$id]); }
    foreach ($byId as $a) $new[] = $a;
    $db['activities'] = $new;
}
function set_status($id, $status) {
    $db =& db(); $i = find_index($id);
    if ($i < 0) return;
    $db['activities'][$i]['status'] = $status;
    if ($status === 'In Progress') $db['activities'][$i]['started_at'] = time();
    if ($status === 'Completed' && !$db['activities'][$i]['rewarded']) {
        $db['activities'][$i]['rewarded'] = true;   // one star per activity
        $cid = $db['activities'][$i]['child_id'];
        $db['children'][$cid]['stars']++;
        add_notification($db['children'][$cid]['name'] . ' completed "' . $db['activities'][$i]['name'] . '" and earned a star.', '⭐', 'daily.php');
    }
}
function is_open($a) { return in_array($a['status'], ['Not Started', 'In Progress']); }
function current_activity() { foreach (day_activities() as $a) if (is_open($a)) return $a; return null; }
function next_activity($afterId) {
    $found = false;
    foreach (day_activities() as $a) {
        if ($found && is_open($a)) return $a;
        if ($a['id'] == $afterId) $found = true;
    }
    return null;
}
function range_stats($from, $to, $cid = null) {
    $s = ['total' => 0, 'Completed' => 0, 'In Progress' => 0, 'Not Started' => 0, 'Skipped' => 0, 'Stopped' => 0, 'days' => []];
    foreach (range_activities($from, $to, $cid) as $a) {
        $s['total']++; $s[$a['status']]++;
        if (!isset($s['days'][$a['date']])) $s['days'][$a['date']] = ['total' => 0, 'Completed' => 0, 'Skipped' => 0];
        $s['days'][$a['date']]['total']++;
        if ($a['status'] === 'Completed') $s['days'][$a['date']]['Completed']++;
        if ($a['status'] === 'Skipped') $s['days'][$a['date']]['Skipped']++;
    }
    ksort($s['days']);
    $s['percent'] = $s['total'] ? round($s['Completed'] / $s['total'] * 100) : 0;
    return $s;
}
function stats($date = null) { $d = $date ?: today(); return range_stats($d, $d); }

/* ---------- Requests / alerts from the child ---------- */
function add_request($activityId, $type, $detail = '') {
    $db =& db(); $a = get_activity($activityId);
    $cid = $a ? $a['child_id'] : $db['active'];
    $db['requests'][] = [
        'id' => $db['next_req']++, 'activity_id' => $activityId, 'child_id' => $cid,
        'activity_name' => $a ? $a['name'] : '(deleted)', 'type' => $type, 'detail' => $detail,
        'status' => $type === 'Change Activity' ? 'Pending' : 'New',
        'time' => date('h:i A'), 'created' => date('d M Y, h:i A'),
    ];
    $n = $db['children'][$cid]['name'];
    if ($type === 'Help')       add_notification($n . ' pressed the HELP button during "' . ($a ? $a['name'] : '') . '".', '🆘', 'requests.php');
    elseif ($type === 'Give Up') add_notification($n . ' gave up "' . ($a ? $a['name'] : '') . '" and needs a break.', '😴', 'requests.php');
    else                         add_notification($n . ' wants to do a different activity (' . strtolower($detail) . ').', '🍀', 'requests.php');
}
function review_request($rid, $decision) {   // approve | dismiss | seen
    $db =& db();
    foreach ($db['requests'] as $k => $r) {
        if ($r['id'] != $rid) continue;
        if ($decision === 'approve') {
            $db['requests'][$k]['status'] = 'Approved';
            $i = find_index($r['activity_id']);
            if ($i >= 0) {
                $opts = change_options(); $orig = $db['activities'][$i];
                $new = new_activity($db['next_id']++, $orig['child_id'], $r['detail'] ?: 'Different activity', date('H:i'), 15,
                                    $opts[$r['detail']] ?? '⭐', '', '', $orig['date']);
                $orig['status'] = 'Not Started'; $orig['started_at'] = null;
                $db['activities'][$i] = $new;      // requested activity replaces the current one
                $db['activities'][] = $orig;       // original goes to the end
            }
        } elseif ($decision === 'dismiss') { $db['requests'][$k]['status'] = 'Dismissed'; }
        else { $db['requests'][$k]['status'] = 'Seen'; }
        break;
    }
}
function pending_count() {
    $db = db(); $n = 0;
    foreach ($db['requests'] as $r) if (in_array($r['status'], ['Pending', 'New'])) $n++;
    return $n;
}

/* ---------- Rewards (stars belong to each child) ---------- */
function redeem($key) {
    $db =& db(); $items = reward_items(); $cid = $db['active'];
    if (!isset($items[$key]) || $db['children'][$cid]['stars'] < $items[$key][2]) return false;
    $db['children'][$cid]['stars'] -= $items[$key][2];
    $db['children'][$cid]['redeemed'][] = $items[$key][0];
    add_notification($db['children'][$cid]['name'] . ' redeemed "' . $items[$key][0] . '".', '🎁', 'progress.php');
    return true;
}

/* ---------- M-CHAT-R screening ----------
 * NOTE: question wording below is a short paraphrase used as a PLACEHOLDER.
 * Replace with the official M-CHAT-R text approved by your NGO (the scoring rules stay the same).
 * Items 2, 5 and 12 are "at risk" when the answer is YES; every other item is "at risk" when the answer is NO.
 */
function mchat_questions() {
    return [
        1 => 'If you point at something across the room, does your child look at it?',
        2 => 'Have you ever wondered whether your child might be deaf?',
        3 => 'Does your child play pretend or make-believe?',
        4 => 'Does your child like climbing on things?',
        5 => 'Does your child make unusual finger movements near their eyes?',
        6 => 'Does your child point with one finger to ask for something?',
        7 => 'Does your child point with one finger to show you something interesting?',
        8 => 'Is your child interested in other children?',
        9 => 'Does your child bring or hold things up to show you?',
        10 => 'Does your child respond when you call their name?',
        11 => 'When you smile at your child, do they smile back?',
        12 => 'Does your child get upset by everyday noises?',
        13 => 'Does your child walk?',
        14 => 'Does your child look you in the eye when you talk or play together?',
        15 => 'Does your child copy what you do?',
        16 => 'If you turn to look at something, does your child look to see what you are looking at?',
        17 => 'Does your child try to get you to watch them?',
        18 => 'Does your child understand you when you ask them to do something without gestures?',
        19 => 'When something new happens, does your child look at your face to see how you feel?',
        20 => 'Does your child enjoy movement activities such as swinging or bouncing?',
    ];
}
function mchat_risk_on_yes() { return [2, 5, 12]; }
function mchat_flagged($ans) {
    $out = [];
    foreach (mchat_questions() as $i => $q) {
        $a = $ans[$i] ?? '';
        $riskYes = in_array($i, mchat_risk_on_yes());
        if (($riskYes && $a === 'yes') || (!$riskYes && $a === 'no')) $out[] = $i;
    }
    return $out;
}
function mchat_risk($score) { return $score <= 2 ? 'Low' : ($score <= 7 ? 'Moderate' : 'High'); }
function mchat_advice($risk) {
    if ($risk === 'Low') return 'Your child shows few signs at this time. Keep watching their development and screen again if you have new concerns or at the next recommended check-up.';
    if ($risk === 'Moderate') return 'Some answers suggest your child may benefit from a follow-up. Book a visit with a clinic or paediatrician so a professional can review the results with you.';
    return 'Several answers suggest a higher chance of developmental difficulties. Please arrange a professional developmental assessment as soon as you can. Early support makes a real difference.';
}
function save_screening($cid, $ans) {
    $db =& db(); $score = count(mchat_flagged($ans)); $risk = mchat_risk($score); $id = $db['next_scr']++;
    $db['screenings'][] = ['id' => $id, 'child_id' => $cid, 'date' => date('Y-m-d H:i'), 'answers' => $ans, 'score' => $score, 'risk' => $risk];
    add_notification('M-CHAT-R screening for ' . $db['children'][$cid]['name'] . ' is ready: ' . $risk . ' risk (' . $score . '/20).', '📝', 'screening_result.php?id=' . $id);
    return $id;
}
function get_screening($id) { $db = db(); foreach ($db['screenings'] as $s) if ($s['id'] == $id) return $s; return null; }
function child_screenings($cid) {
    $db = db(); $out = [];
    foreach ($db['screenings'] as $s) if ($s['child_id'] == $cid) $out[] = $s;
    return array_reverse($out);
}
