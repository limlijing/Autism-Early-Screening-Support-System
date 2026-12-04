<?php
// functions.php - Module 3: Daily Routine Management (Parent Mode and Child Mode)
// The data is kept in $_SESSION for now (no database yet).
// Later we can change the code inside these functions to use MySQL.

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
    $_SESSION['version'] = 5;
    $_SESSION['next'] = array('activity' => 1, 'request' => 1);

    // TEMPORARY: the parent and the child will come from Module 1
    // (login and child profile) after Li Jing finishes it.
    $_SESSION['parent'] = array('id' => 1, 'name' => 'Mrs Lee');
    $_SESSION['child'] = array('id' => 1, 'name' => 'Lily', 'age' => 5, 'diagnosis' => 'Autism');

    // these belong to our module
    $_SESSION['stars'] = 0;
    $_SESSION['rewards'] = array();
    $_SESSION['activities'] = array();
    $_SESSION['requests'] = array();

    add_activity('Wake up', '06:30', 5, '⏰', '', '', today());
    add_activity('Brush teeth', '07:00', 3, '🪥', '', '', today());
    add_activity('Breakfast', '07:15', 15, '🥣', '', '', today());
    add_activity('Get ready for school', '07:45', 10, '🎒', '', '', today());
    add_activity('Lunch', '12:00', 30, '🍱', '', '', today());
}

if (!isset($_SESSION['version']) || $_SESSION['version'] != 5) {
    reset_data();
}

/* ---------------- parent and child (from Module 1 later) ---------------- */

function get_parent() {
    return $_SESSION['parent'];
}

function get_child() {
    return $_SESSION['child'];
}

function child_info($child) {
    return 'Age ' . $child['age'] . ' • ' . $child['diagnosis'];
}

/* ---------------- activities ---------------- */

function add_activity($name, $time, $duration, $icon, $picture, $instructions, $date) {
    $id = next_id('activity');
    $_SESSION['activities'][] = array(
        'id' => $id,
        'parent_id' => $_SESSION['parent']['id'],
        'child_id' => $_SESSION['child']['id'],
        'name' => $name, 'time' => $time, 'duration' => $duration,
        'icon' => $icon, 'picture' => $picture, 'instructions' => $instructions,
        'date' => $date, 'status' => 'Not Started', 'started_at' => 0, 'got_star' => false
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

// all activities of the child between two dates
function get_activities_in_range($from, $to) {
    $result = array();
    $date = $from;
    while ($date <= $to) {
        foreach ($_SESSION['activities'] as $activity) {
            if ($activity['child_id'] == $_SESSION['child']['id'] && $activity['date'] == $date) {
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
        $_SESSION['stars']++;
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

    $status = 'New';
    if ($type == 'Change Activity') {
        $status = 'Pending';
    }

    $_SESSION['requests'][] = array(
        'id' => next_id('request'), 'activity_id' => $activity_id,
        'child_id' => $activity['child_id'], 'activity_name' => $activity['name'],
        'type' => $type, 'detail' => $detail, 'status' => $status,
        'time' => date('h:i A'), 'created' => date('d M Y, h:i A')
    );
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
                $new_id = add_activity($request['detail'], date('H:i'), 15, $icon, '', '', $old['date']);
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
    if (!isset($rewards[$key])) {
        return false;
    }
    $cost = $rewards[$key][2];
    if ($_SESSION['stars'] < $cost) {
        return false;
    }
    $_SESSION['stars'] = $_SESSION['stars'] - $cost;
    $_SESSION['rewards'][] = $rewards[$key][0];
    return true;
}
