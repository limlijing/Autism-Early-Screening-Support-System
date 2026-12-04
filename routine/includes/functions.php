<?php
// functions.php
// All the data is kept in $_SESSION for now (no database yet).
// Later on, we can change the code inside these functions to use MySQL.

session_start();

/* ---------------- small helper functions ---------------- */

function today() {
    return date('Y-m-d');
}

// h() stops users from typing HTML into our pages
function h($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function post($name) {
    if (isset($_POST[$name])) {
        return trim($_POST[$name]);
    }
    return '';
}

function get($name) {
    if (isset($_GET[$name])) {
        return trim($_GET[$name]);
    }
    return '';
}

function redirect($url) {
    header("Location: " . $url);
    exit;
}

function set_message($text, $type = 'ok') {
    $_SESSION['msg'] = $text;
    $_SESSION['msg_type'] = $type;
}

function show_message() {
    if (isset($_SESSION['msg'])) {
        echo '<div class="flash ' . $_SESSION['msg_type'] . '">' . h($_SESSION['msg']) . '</div>';
        unset($_SESSION['msg']);
        unset($_SESSION['msg_type']);
    }
}

function valid_date($date, $default) {
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return $date;
    }
    return $default;
}

function active_class($active, $name) {
    if ($active == $name) {
        return 'on';
    }
    return '';
}

function initials($name) {
    $words = explode(' ', trim($name));
    $result = '';
    foreach ($words as $word) {
        if ($word != '') {
            $result = $result . strtoupper(substr($word, 0, 1));
        }
    }
    return substr($result, 0, 2);
}

// every new record needs its own id number
function next_id($name) {
    $id = $_SESSION['next'][$name];
    $_SESSION['next'][$name] = $id + 1;
    return $id;
}

// returns '' if no file, 'error' if the file is not allowed, or the saved file name
function upload_picture($field) {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] != 0) {
        return '';
    }
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    $allowed = array('jpg', 'jpeg', 'png', 'gif', 'webp');
    if (!in_array($ext, $allowed) || $_FILES[$field]['size'] > 2000000) {
        return 'error';
    }
    $filename = uniqid('img_') . '.' . $ext;
    move_uploaded_file($_FILES[$field]['tmp_name'], __DIR__ . '/../assets/uploads/' . $filename);
    return $filename;
}

/* ---------------- fixed lists ---------------- */

function change_options() {
    return array('Play Puzzle' => '🧩', 'Drawing' => '🎨', 'Listen Music' => '🎵',
                 'Rest / Quiet Time' => '🌙', 'Read a Book' => '📖', 'Walk Around' => '🚶');
}

// reward key => name, icon, star cost
function reward_list() {
    return array('game' => array('Extra Game Time', '🎮', 5),
                 'story' => array('Extra Story Time', '📖', 3),
                 'cartoon' => array('Watch Cartoons', '📺', 4),
                 'sticker' => array('New Toy or Sticker', '🧸', 10));
}

function icon_list() {
    return array('⏰', '🪥', '🥣', '🎒', '🍱', '🛏️', '🚿', '👕', '📚', '✏️', '🎮', '🧸', '🎨', '🧩', '🎵', '🍎', '⚽', '🚌');
}

/* ---------------- starting data ---------------- */

function reset_data() {
    $_SESSION['version'] = 4;
    $_SESSION['next'] = array('child' => 2, 'activity' => 1, 'request' => 1, 'note' => 1, 'screening' => 1);

    $_SESSION['parent'] = array(
        'name' => 'Mrs Lee',
        'email' => 'mrslee@example.com',
        'phone' => '012-345 6789',
        'password' => password_hash('parent123', PASSWORD_DEFAULT)
    );

    $_SESSION['children'] = array();
    $_SESSION['children'][1] = array(
        'id' => 1, 'name' => 'Lily',
        'dob' => date('Y-m-d', strtotime('-5 years -2 months')),
        'gender' => 'Female', 'diagnosis' => 'Autism Spectrum Disorder',
        'notes' => '', 'photo' => '', 'stars' => 0, 'rewards' => array()
    );
    $_SESSION['active_child'] = 1;

    $_SESSION['activities'] = array();
    $_SESSION['requests'] = array();
    $_SESSION['notifications'] = array();
    $_SESSION['screenings'] = array();

    add_activity(1, 'Wake up', '06:30', 5, '⏰', '', '', today());
    add_activity(1, 'Brush teeth', '07:00', 3, '🪥', '', '', today());
    add_activity(1, 'Breakfast', '07:15', 15, '🥣', '', '', today());
    add_activity(1, 'Get ready for school', '07:45', 10, '🎒', '', '', today());
    add_activity(1, 'Lunch', '12:00', 30, '🍱', '', '', today());

    add_notification('Welcome! Set up your child\'s routine under Daily Routine.', '👋', 'routine.php');
}

if (!isset($_SESSION['version']) || $_SESSION['version'] != 4) {
    reset_data();
}

/* ---------------- parent ---------------- */

function get_parent() {
    return $_SESSION['parent'];
}

/* ---------------- children ---------------- */

function get_active_child() {
    return $_SESSION['children'][$_SESSION['active_child']];
}

function age_text($dob) {
    $diff = date_diff(date_create($dob), date_create('today'));
    if ($diff->y >= 2) {
        return 'Age ' . $diff->y;
    }
    return ($diff->y * 12 + $diff->m) . ' months';
}

function child_info($child) {
    return age_text($child['dob']) . ' • ' . $child['diagnosis'];
}

// shows the photo if there is one, otherwise an emoji. $folder is the path to the main folder
function show_avatar($child, $folder = '../') {
    if ($child['photo'] != '') {
        return '<img src="' . $folder . 'assets/uploads/' . h($child['photo']) . '" alt="">';
    }
    if ($child['gender'] == 'Male') {
        return '👦';
    }
    return '👧';
}

function add_child($name, $dob, $gender, $diagnosis, $notes, $photo) {
    $id = next_id('child');
    $_SESSION['children'][$id] = array(
        'id' => $id, 'name' => $name, 'dob' => $dob, 'gender' => $gender,
        'diagnosis' => $diagnosis, 'notes' => $notes, 'photo' => $photo,
        'stars' => 0, 'rewards' => array()
    );
    return $id;
}

function update_child($id, $name, $dob, $gender, $diagnosis, $notes, $photo) {
    $_SESSION['children'][$id]['name'] = $name;
    $_SESSION['children'][$id]['dob'] = $dob;
    $_SESSION['children'][$id]['gender'] = $gender;
    $_SESSION['children'][$id]['diagnosis'] = $diagnosis;
    $_SESSION['children'][$id]['notes'] = $notes;
    if ($photo != '') {
        $_SESSION['children'][$id]['photo'] = $photo;
    }
}

// returns false if it is the only child left
function delete_child($id) {
    if (count($_SESSION['children']) <= 1) {
        return false;
    }
    unset($_SESSION['children'][$id]);

    // remove everything that belongs to this child
    $lists = array('activities', 'requests', 'screenings');
    foreach ($lists as $list) {
        $keep = array();
        foreach ($_SESSION[$list] as $row) {
            if ($row['child_id'] != $id) {
                $keep[] = $row;
            }
        }
        $_SESSION[$list] = $keep;
    }

    // if we deleted the active child, choose the first one left
    if ($_SESSION['active_child'] == $id) {
        foreach ($_SESSION['children'] as $child) {
            $_SESSION['active_child'] = $child['id'];
            break;
        }
    }
    return true;
}

/* ---------------- notifications ---------------- */

function add_notification($text, $icon, $link) {
    $_SESSION['notifications'][] = array(
        'id' => next_id('note'), 'text' => $text, 'icon' => $icon,
        'time' => date('d M Y, h:i A'), 'is_read' => false, 'link' => $link
    );
}

function count_unread() {
    $count = 0;
    foreach ($_SESSION['notifications'] as $note) {
        if ($note['is_read'] == false) {
            $count++;
        }
    }
    return $count;
}

/* ---------------- activities ---------------- */

function add_activity($child_id, $name, $time, $duration, $icon, $picture, $instructions, $date) {
    $id = next_id('activity');
    $_SESSION['activities'][] = array(
        'id' => $id, 'child_id' => $child_id, 'name' => $name, 'time' => $time,
        'duration' => $duration, 'icon' => $icon, 'picture' => $picture,
        'instructions' => $instructions, 'date' => $date,
        'status' => 'Not Started', 'started_at' => 0, 'got_star' => false
    );
    return $id;
}

// returns the position of the activity in the list, or -1 if not found
function find_activity($id) {
    foreach ($_SESSION['activities'] as $index => $activity) {
        if ($activity['id'] == $id) {
            return $index;
        }
    }
    return -1;
}

function get_activity($id) {
    $index = find_activity($id);
    if ($index == -1) {
        return null;
    }
    return $_SESSION['activities'][$index];
}

// all activities of the active child between two dates
function get_activities_in_range($from, $to) {
    $result = array();
    $date = $from;
    while ($date <= $to) {
        foreach ($_SESSION['activities'] as $activity) {
            if ($activity['child_id'] == $_SESSION['active_child'] && $activity['date'] == $date) {
                $result[] = $activity;
            }
        }
        $date = date('Y-m-d', strtotime($date . ' +1 day'));
    }
    return $result;
}

function get_activities($date) {
    return get_activities_in_range($date, $date);
}

function update_activity($id, $name, $time, $duration, $icon, $picture, $instructions) {
    $i = find_activity($id);
    if ($i == -1) {
        return;
    }
    $_SESSION['activities'][$i]['name'] = $name;
    $_SESSION['activities'][$i]['time'] = $time;
    $_SESSION['activities'][$i]['duration'] = $duration;
    $_SESSION['activities'][$i]['icon'] = $icon;
    $_SESSION['activities'][$i]['instructions'] = $instructions;
    if ($picture != '') {
        $_SESSION['activities'][$i]['picture'] = $picture;
    }
}

function delete_activity($id) {
    $i = find_activity($id);
    if ($i != -1) {
        unset($_SESSION['activities'][$i]);
        $_SESSION['activities'] = array_values($_SESSION['activities']);
    }
}

// $ids is the new order, for example array(3, 1, 2)
function reorder_activities($ids) {
    $new_list = array();
    foreach ($ids as $id) {
        $i = find_activity($id);
        if ($i != -1) {
            $new_list[] = $_SESSION['activities'][$i];
            unset($_SESSION['activities'][$i]);
        }
    }
    // keep the activities that were not in the list (other days)
    foreach ($_SESSION['activities'] as $activity) {
        $new_list[] = $activity;
    }
    $_SESSION['activities'] = $new_list;
}

function change_status($id, $status) {
    $i = find_activity($id);
    if ($i == -1) {
        return;
    }
    $_SESSION['activities'][$i]['status'] = $status;

    if ($status == 'In Progress') {
        $_SESSION['activities'][$i]['started_at'] = time();
    }

    // one star only for each activity
    if ($status == 'Completed' && $_SESSION['activities'][$i]['got_star'] == false) {
        $_SESSION['activities'][$i]['got_star'] = true;
        $child_id = $_SESSION['activities'][$i]['child_id'];
        $_SESSION['children'][$child_id]['stars']++;
        add_notification($_SESSION['children'][$child_id]['name'] . ' completed "' . $_SESSION['activities'][$i]['name'] . '" and earned a star.', '⭐', 'daily.php');
    }
}

function is_open($activity) {
    return ($activity['status'] == 'Not Started' || $activity['status'] == 'In Progress');
}

// the activity the child should do now (first one that is not finished)
function get_current_activity() {
    foreach (get_activities(today()) as $activity) {
        if (is_open($activity)) {
            return $activity;
        }
    }
    return null;
}

function get_next_activity($current_id) {
    $found = false;
    foreach (get_activities(today()) as $activity) {
        if ($found && is_open($activity)) {
            return $activity;
        }
        if ($activity['id'] == $current_id) {
            $found = true;
        }
    }
    return null;
}

// counts the statuses between two dates
function count_activities($from, $to) {
    $c = array('total' => 0, 'Completed' => 0, 'In Progress' => 0, 'Not Started' => 0, 'Skipped' => 0, 'percent' => 0);
    $c['days'] = array();

    foreach (get_activities_in_range($from, $to) as $activity) {
        $d = $activity['date'];
        if (!isset($c['days'][$d])) {
            $c['days'][$d] = array('total' => 0, 'Completed' => 0, 'Skipped' => 0);
        }
        $c['total']++;
        $c['days'][$d]['total']++;
        if (isset($c[$activity['status']])) {
            $c[$activity['status']]++;
        }
        if ($activity['status'] == 'Completed') {
            $c['days'][$d]['Completed']++;
        }
        if ($activity['status'] == 'Skipped') {
            $c['days'][$d]['Skipped']++;
        }
    }
    if ($c['total'] > 0) {
        $c['percent'] = round($c['Completed'] / $c['total'] * 100);
    }
    return $c;
}

function show_day_tabs($page, $selected) {
    echo '<div class="tabs">';
    $shown = array();
    for ($i = 0; $i < 4; $i++) {
        $d = date('Y-m-d', strtotime('+' . $i . ' day'));
        $shown[] = $d;
        $label = ($i == 0) ? 'Today' : date('D j', strtotime($d));
        $class = ($d == $selected) ? 'tab on' : 'tab';
        echo '<a class="' . $class . '" href="' . $page . '?d=' . $d . '">' . $label . '</a>';
    }
    if (!in_array($selected, $shown)) {
        echo '<a class="tab on" href="' . $page . '?d=' . $selected . '">' . date('D j M', strtotime($selected)) . '</a>';
    }
    echo '<form class="tab-date" method="get" action="' . $page . '">';
    echo '<input type="date" name="d" value="' . $selected . '"> <button class="btn ghost sm">Go</button></form>';
    echo '</div>';
}

/* ---------------- requests from the child ---------------- */

// type is 'Change Activity', 'Give Up' or 'Help'
function add_request($activity_id, $type, $detail) {
    $activity = get_activity($activity_id);
    $child_id = $activity['child_id'];
    $child_name = $_SESSION['children'][$child_id]['name'];

    $status = 'New';
    if ($type == 'Change Activity') {
        $status = 'Pending';
    }

    $_SESSION['requests'][] = array(
        'id' => next_id('request'), 'activity_id' => $activity_id, 'child_id' => $child_id,
        'activity_name' => $activity['name'], 'type' => $type, 'detail' => $detail,
        'status' => $status, 'time' => date('h:i A'), 'created' => date('d M Y, h:i A')
    );

    if ($type == 'Help') {
        add_notification($child_name . ' pressed the HELP button during "' . $activity['name'] . '".', '🆘', 'requests.php');
    } elseif ($type == 'Give Up') {
        add_notification($child_name . ' gave up "' . $activity['name'] . '" and needs a break.', '😴', 'requests.php');
    } else {
        add_notification($child_name . ' wants to do a different activity (' . strtolower($detail) . ').', '🍀', 'requests.php');
    }
}

// $decision is 'approve', 'dismiss' or 'seen'
function review_request($request_id, $decision) {
    foreach ($_SESSION['requests'] as $k => $request) {
        if ($request['id'] != $request_id) {
            continue;
        }
        if ($decision == 'approve') {
            $_SESSION['requests'][$k]['status'] = 'Approved';
            $i = find_activity($request['activity_id']);
            if ($i != -1) {
                // the new activity takes the place of the old one, the old one moves to the end
                $old = $_SESSION['activities'][$i];
                $options = change_options();
                $icon = '⭐';
                if (isset($options[$request['detail']])) {
                    $icon = $options[$request['detail']];
                }
                $new_id = add_activity($old['child_id'], $request['detail'], date('H:i'), 15, $icon, '', '', $old['date']);
                $new_index = find_activity($new_id);
                $new_activity = $_SESSION['activities'][$new_index];
                unset($_SESSION['activities'][$new_index]);

                $old['status'] = 'Not Started';
                $old['started_at'] = 0;
                $_SESSION['activities'][$i] = $new_activity;
                $_SESSION['activities'][] = $old;
                $_SESSION['activities'] = array_values($_SESSION['activities']);
            }
        } elseif ($decision == 'dismiss') {
            $_SESSION['requests'][$k]['status'] = 'Dismissed';
        } else {
            $_SESSION['requests'][$k]['status'] = 'Seen';
        }
        break;
    }
}

function count_pending() {
    $count = 0;
    foreach ($_SESSION['requests'] as $request) {
        if ($request['status'] == 'Pending' || $request['status'] == 'New') {
            $count++;
        }
    }
    return $count;
}

/* ---------------- rewards ---------------- */

function redeem_reward($key) {
    $rewards = reward_list();
    $child_id = $_SESSION['active_child'];
    if (!isset($rewards[$key])) {
        return false;
    }
    $cost = $rewards[$key][2];
    if ($_SESSION['children'][$child_id]['stars'] < $cost) {
        return false;
    }
    $_SESSION['children'][$child_id]['stars'] = $_SESSION['children'][$child_id]['stars'] - $cost;
    $_SESSION['children'][$child_id]['rewards'][] = $rewards[$key][0];
    add_notification($_SESSION['children'][$child_id]['name'] . ' redeemed "' . $rewards[$key][0] . '".', '🎁', 'progress.php');
    return true;
}

/* ---------------- M-CHAT-R screening ----------------
   NOTE: these questions are short paraphrases used as PLACEHOLDERS.
   Replace them with the official M-CHAT-R wording approved by the NGO.
   Scoring: questions 2, 5 and 12 are "at risk" when the answer is Yes.
   All the other questions are "at risk" when the answer is No. */

function get_questions() {
    return array(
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
        20 => 'Does your child enjoy movement activities such as swinging or bouncing?'
    );
}

// returns the question numbers that count towards the score
function get_flagged($answers) {
    $flagged = array();
    for ($i = 1; $i <= 20; $i++) {
        $answer = $answers[$i];
        if ($i == 2 || $i == 5 || $i == 12) {
            if ($answer == 'yes') {
                $flagged[] = $i;
            }
        } else {
            if ($answer == 'no') {
                $flagged[] = $i;
            }
        }
    }
    return $flagged;
}

function get_risk($score) {
    if ($score <= 2) {
        return 'Low';
    } elseif ($score <= 7) {
        return 'Moderate';
    }
    return 'High';
}

function get_advice($risk) {
    if ($risk == 'Low') {
        return 'Your child shows few signs at this time. Keep watching their development and screen again if you have new concerns or at the next recommended check-up.';
    } elseif ($risk == 'Moderate') {
        return 'Some answers suggest your child may benefit from a follow-up. Book a visit with a clinic or paediatrician so a professional can review the results with you.';
    }
    return 'Several answers suggest a higher chance of developmental difficulties. Please arrange a professional developmental assessment as soon as you can. Early support makes a real difference.';
}

function save_screening($child_id, $answers) {
    $score = count(get_flagged($answers));
    $risk = get_risk($score);
    $id = next_id('screening');
    $_SESSION['screenings'][] = array(
        'id' => $id, 'child_id' => $child_id, 'date' => date('Y-m-d H:i'),
        'answers' => $answers, 'score' => $score, 'risk' => $risk
    );
    add_notification('M-CHAT-R screening for ' . $_SESSION['children'][$child_id]['name'] . ' is ready: ' . $risk . ' risk (' . $score . '/20).', '📝', 'screening_result.php?id=' . $id);
    return $id;
}

function get_screening($id) {
    foreach ($_SESSION['screenings'] as $screening) {
        if ($screening['id'] == $id) {
            return $screening;
        }
    }
    return null;
}

// newest first
function get_child_screenings($child_id) {
    $result = array();
    foreach ($_SESSION['screenings'] as $screening) {
        if ($screening['child_id'] == $child_id) {
            array_unshift($result, $screening);
        }
    }
    return $result;
}
