<?php
// functions.php
// Daily Routine Management module (Parent Mode and Child Mode).
// For now the data is saved in $_SESSION (no database yet).
// Later we only need to change the code inside these functions to use MySQL.

session_start();


// ---------- Small helper functions ----------

function today()
{
    return date("Y-m-d");
}

// Stops users from typing HTML code into our pages
function h(string $text)
{
    return htmlspecialchars($text, ENT_QUOTES, "UTF-8");
}

function redirect(string $page)
{
    header("Location: " . $page);
    exit;
}

// Saves a message to show on the next page
function setMessage(string $text, string $type = "success")
{
    $_SESSION["message"] = $text;
    $_SESSION["messageType"] = $type;
}

function showMessage()
{
    if (isset($_SESSION["message"])) {
        echo '<div class="message message-' . $_SESSION["messageType"] . '">' . h($_SESSION["message"]) . '</div>';
        unset($_SESSION["message"]);
        unset($_SESSION["messageType"]);
    }
}

function isValidDate(string $date)
{
    return preg_match("/^\d{4}-\d{2}-\d{2}$/", $date) === 1;
}

// The date chosen in the tabs (?d=2026-12-08). If there is none, use today.
function getSelectedDate()
{
    $date = $_GET["d"] ?? $_POST["d"] ?? "";

    if (isValidDate($date)) {
        return $date;
    }
    return today();
}

// Every new record needs its own id number
function getNextId(string $name)
{
    $id = $_SESSION["nextId"][$name];
    $_SESSION["nextId"][$name] = $id + 1;
    return $id;
}

// Saves the photo in the images folder.
// Returns "" if no file was chosen, "error" if the file is not allowed, or the new file name.
function uploadPhoto(string $field)
{
    if (!isset($_FILES[$field]) || $_FILES[$field]["error"] !== UPLOAD_ERR_OK) {
        return "";
    }

    $extension = strtolower(pathinfo($_FILES[$field]["name"], PATHINFO_EXTENSION));
    $allowed = ["jpg", "jpeg", "png", "gif", "webp"];

    if (!in_array($extension, $allowed) || $_FILES[$field]["size"] > 2000000) {
        return "error";
    }

    $fileName = uniqid("photo_") . "." . $extension;
    move_uploaded_file($_FILES[$field]["tmp_name"], __DIR__ . "/../images/" . $fileName);
    return $fileName;
}


// ---------- Fixed lists ----------

function getChangeOptions()
{
    return [
        "Play Puzzle" => "🧩",
        "Drawing" => "🎨",
        "Listen Music" => "🎵",
        "Rest / Quiet Time" => "🌙",
        "Read a Book" => "📖",
        "Walk Around" => "🚶"
    ];
}

// key => [name, icon, star cost]
function getRewardList()
{
    return [
        "game" => ["Extra Game Time", "🎮", 5],
        "story" => ["Extra Story Time", "📖", 3],
        "cartoon" => ["Watch Cartoons", "📺", 4],
        "sticker" => ["New Toy or Sticker", "🧸", 10]
    ];
}

function getIconList()
{
    return ["⏰", "🪥", "🥣", "🎒", "🍱", "🛏️", "🚿", "👕", "📚", "✏️", "🎮", "🧸", "🎨", "🧩", "🎵", "🍎", "⚽", "🚌"];
}


// ---------- Starting data ----------

function resetData()
{
    $_SESSION["version"] = 8;
    $_SESSION["nextId"] = ["child" => 2, "activity" => 1, "request" => 1];

    // There is no login yet, so we start with one parent.
    // Later this will be the parent who logged in.
    $_SESSION["parent"] = [
        "id" => 1,
        "name" => "Mrs Lee",
        "email" => "mrslee@example.com",
        "phone" => "012-345 6789",
        "password" => password_hash("parent123", PASSWORD_DEFAULT)
    ];

    // The children of this parent. Stars and rewards of each child are saved here too.
    $_SESSION["children"] = [];
    $_SESSION["children"][1] = [
        "id" => 1,
        "parentId" => 1,
        "name" => "Lily",
        "dob" => date("Y-m-d", strtotime("-5 years -2 months")),
        "gender" => "Female",
        "diagnosis" => "Autism Spectrum Disorder",
        "notes" => "",
        "photo" => "",
        "stars" => 0,
        "rewards" => []
    ];

    // The child shown in Parent Mode and Child Mode
    $_SESSION["activeChild"] = 1;

    $_SESSION["activities"] = [];
    $_SESSION["requests"] = [];

    addActivity("Wake up", "06:30", 5, "⏰", "", today());
    addActivity("Brush teeth", "07:00", 3, "🪥", "", today());
    addActivity("Breakfast", "07:15", 15, "🥣", "", today());
    addActivity("Get ready for school", "07:45", 10, "🎒", "", today());
    addActivity("Lunch", "12:00", 30, "🍱", "", today());
}

if (!isset($_SESSION["version"]) || $_SESSION["version"] !== 8) {
    resetData();
}


// ---------- Parent ----------

function getParent()
{
    return $_SESSION["parent"];
}

// "Mrs Lee" becomes "ML"
function getInitials(string $name)
{
    $words = explode(" ", trim($name));
    $initials = "";

    foreach ($words as $word) {
        if ($word !== "") {
            $initials = $initials . strtoupper(substr($word, 0, 1));
        }
    }
    return substr($initials, 0, 2);
}


// ---------- Children ----------

// The active child (the routine pages show this child)
function getChild()
{
    return $_SESSION["children"][$_SESSION["activeChild"]];
}

function getAge(string $dob)
{
    $difference = date_diff(date_create($dob), date_create("today"));

    if ($difference->y >= 2) {
        return "Age " . $difference->y;
    }
    return ($difference->y * 12 + $difference->m) . " months";
}

function getChildInfo(array $child)
{
    return getAge($child["dob"]) . " • " . $child["diagnosis"];
}

// Shows the photo if there is one, if not shows an emoji.
// $folder is the path from the page to the main folder.
function getAvatar(array $child, string $folder = "../")
{
    if ($child["photo"] !== "") {
        return '<img src="' . $folder . 'images/' . h($child["photo"]) . '" alt="">';
    }
    if ($child["gender"] === "Male") {
        return "👦";
    }
    return "👧";
}

function addChild(string $name, string $dob, string $gender, string $diagnosis, string $notes, string $photo)
{
    $id = getNextId("child");

    $_SESSION["children"][$id] = [
        "id" => $id,
        "parentId" => $_SESSION["parent"]["id"],
        "name" => $name,
        "dob" => $dob,
        "gender" => $gender,
        "diagnosis" => $diagnosis,
        "notes" => $notes,
        "photo" => $photo,
        "stars" => 0,
        "rewards" => []
    ];
    return $id;
}

function updateChild(int $id, string $name, string $dob, string $gender, string $diagnosis, string $notes, string $photo)
{
    $_SESSION["children"][$id]["name"] = $name;
    $_SESSION["children"][$id]["dob"] = $dob;
    $_SESSION["children"][$id]["gender"] = $gender;
    $_SESSION["children"][$id]["diagnosis"] = $diagnosis;
    $_SESSION["children"][$id]["notes"] = $notes;

    // keep the old photo if no new photo was uploaded
    if ($photo !== "") {
        $_SESSION["children"][$id]["photo"] = $photo;
    }
}

// Returns false if this is the only child left
function deleteChild(int $id)
{
    if (count($_SESSION["children"]) <= 1) {
        return false;
    }

    unset($_SESSION["children"][$id]);

    // remove the activities of this child
    $keep = [];
    foreach ($_SESSION["activities"] as $activity) {
        if ($activity["childId"] !== $id) {
            $keep[] = $activity;
        }
    }
    $_SESSION["activities"] = $keep;

    // remove the requests of this child
    $keep = [];
    foreach ($_SESSION["requests"] as $request) {
        if ($request["childId"] !== $id) {
            $keep[] = $request;
        }
    }
    $_SESSION["requests"] = $keep;

    // if we removed the active child, use the first child that is left
    if ($_SESSION["activeChild"] === $id) {
        foreach ($_SESSION["children"] as $child) {
            $_SESSION["activeChild"] = $child["id"];
            break;
        }
    }
    return true;
}


// ---------- Activities ----------

function addActivity(string $name, string $time, int $duration, string $icon, string $instructions, string $date)
{
    $id = getNextId("activity");

    $_SESSION["activities"][] = [
        "id" => $id,
        "parentId" => $_SESSION["parent"]["id"],
        "childId" => $_SESSION["activeChild"],
        "name" => $name,
        "time" => $time,
        "duration" => $duration,
        "icon" => $icon,
        "instructions" => $instructions,
        "date" => $date,
        "status" => "Not Started",
        "startedAt" => 0,
        "gotStar" => false
    ];
    return $id;
}

// Returns the position of the activity in the list, or -1 if it is not found
function findActivity(int $id)
{
    foreach ($_SESSION["activities"] as $position => $activity) {
        if ($activity["id"] === $id) {
            return $position;
        }
    }
    return -1;
}

function getActivity(int $id)
{
    $position = findActivity($id);

    if ($position === -1) {
        return null;
    }
    return $_SESSION["activities"][$position];
}

// All activities of the active child between two dates
function getActivitiesInRange(string $from, string $to)
{
    $result = [];
    $date = $from;

    while ($date <= $to) {
        foreach ($_SESSION["activities"] as $activity) {
            if ($activity["childId"] === $_SESSION["activeChild"] && $activity["date"] === $date) {
                $result[] = $activity;
            }
        }
        $date = date("Y-m-d", strtotime($date . " +1 day"));
    }
    return $result;
}

function getActivities(string $date)
{
    return getActivitiesInRange($date, $date);
}

function deleteActivity(int $id)
{
    $position = findActivity($id);

    if ($position !== -1) {
        unset($_SESSION["activities"][$position]);
        $_SESSION["activities"] = array_values($_SESSION["activities"]);
    }
}

// $ids is the new order, for example [3, 1, 2]
function reorderActivities(array $ids)
{
    $newList = [];

    foreach ($ids as $id) {
        $position = findActivity($id);

        if ($position !== -1) {
            $newList[] = $_SESSION["activities"][$position];
            unset($_SESSION["activities"][$position]);
        }
    }

    // keep the other activities (other days) at the end
    foreach ($_SESSION["activities"] as $activity) {
        $newList[] = $activity;
    }
    $_SESSION["activities"] = $newList;
}

function changeStatus(int $id, string $status)
{
    $position = findActivity($id);

    if ($position === -1) {
        return;
    }

    $_SESSION["activities"][$position]["status"] = $status;

    if ($status === "In Progress") {
        $_SESSION["activities"][$position]["startedAt"] = time();
    }

    // each activity gives only one star
    if ($status === "Completed" && $_SESSION["activities"][$position]["gotStar"] === false) {
        $_SESSION["activities"][$position]["gotStar"] = true;
        $childId = $_SESSION["activities"][$position]["childId"];
        $_SESSION["children"][$childId]["stars"]++;
    }
}

// An activity is "open" if the child has not finished it yet
function isOpen(array $activity)
{
    return $activity["status"] === "Not Started" || $activity["status"] === "In Progress";
}

// The activity the child should do now (the first one that is not finished)
function getCurrentActivity()
{
    foreach (getActivities(today()) as $activity) {
        if (isOpen($activity)) {
            return $activity;
        }
    }
    return null;
}

function getNextActivity(int $currentId)
{
    $foundCurrent = false;

    foreach (getActivities(today()) as $activity) {
        if ($foundCurrent && isOpen($activity)) {
            return $activity;
        }
        if ($activity["id"] === $currentId) {
            $foundCurrent = true;
        }
    }
    return null;
}

// Counts the activities by status between two dates
function countActivities(string $from, string $to)
{
    $count = [
        "total" => 0,
        "Completed" => 0,
        "In Progress" => 0,
        "Not Started" => 0,
        "Skipped" => 0,
        "percent" => 0
    ];

    foreach (getActivitiesInRange($from, $to) as $activity) {
        $count["total"]++;
        $count[$activity["status"]]++;
    }

    if ($count["total"] > 0) {
        $count["percent"] = round($count["Completed"] / $count["total"] * 100);
    }
    return $count;
}

// The Today / Tue 12 / Wed 13 tabs
function showDayTabs(string $page, string $selectedDate)
{
    echo '<div class="tabs">';

    for ($i = 0; $i < 4; $i++) {
        $date = date("Y-m-d", strtotime("+" . $i . " day"));

        $label = date("D j", strtotime($date));
        if ($i === 0) {
            $label = "Today";
        }

        $class = "tab";
        if ($date === $selectedDate) {
            $class = "tab active";
        }
        echo '<a class="' . $class . '" href="' . $page . '?d=' . $date . '">' . $label . '</a>';
    }

    echo '</div>';
}


// ---------- Requests from the child ----------

// $type is "Change Activity", "Give Up" or "Help"
function addRequest(int $activityId, string $type, string $detail)
{
    $activity = getActivity($activityId);

    // only "Change Activity" needs a decision from the parent
    $status = "New";
    if ($type === "Change Activity") {
        $status = "Pending";
    }

    $_SESSION["requests"][] = [
        "id" => getNextId("request"),
        "activityId" => $activityId,
        "childId" => $activity["childId"],
        "activityName" => $activity["name"],
        "type" => $type,
        "detail" => $detail,
        "status" => $status,
        "time" => date("h:i A"),
        "created" => date("d M Y, h:i A")
    ];
}

// $decision is "approve", "dismiss" or "seen"
function reviewRequest(int $requestId, string $decision)
{
    foreach ($_SESSION["requests"] as $key => $request) {
        if ($request["id"] !== $requestId) {
            continue;
        }

        if ($decision === "approve") {
            $_SESSION["requests"][$key]["status"] = "Approved";
            $position = findActivity($request["activityId"]);

            if ($position !== -1) {
                // The new activity takes the place of the old one.
                // The old one moves to the end of the list.
                $old = $_SESSION["activities"][$position];

                $options = getChangeOptions();
                $icon = "⭐";
                if (isset($options[$request["detail"]])) {
                    $icon = $options[$request["detail"]];
                }

                $newId = addActivity($request["detail"], date("H:i"), 15, $icon, "", $old["date"]);
                $newPosition = findActivity($newId);
                $newActivity = $_SESSION["activities"][$newPosition];
                unset($_SESSION["activities"][$newPosition]);

                $old["status"] = "Not Started";
                $old["startedAt"] = 0;

                $_SESSION["activities"][$position] = $newActivity;
                $_SESSION["activities"][] = $old;
                $_SESSION["activities"] = array_values($_SESSION["activities"]);
            }
        } elseif ($decision === "dismiss") {
            $_SESSION["requests"][$key]["status"] = "Dismissed";
        } elseif ($request["type"] === "Reward") {
            $_SESSION["requests"][$key]["status"] = "Given";

            // The reward becomes a task at the end of today's list, so the child can enjoy it.
            // Find the icon of this reward
            $icon = "🎁";
            foreach (getRewardList() as $reward) {
                if ($reward[0] === $request["detail"]) {
                    $icon = $reward[1];
                }
            }

            $newId = addActivity($request["detail"], date("H:i"), 15, $icon, "This is your reward. Enjoy it!", today());
            $newPosition = findActivity($newId);

            // it belongs to the child who asked, and it does not give another star
            $_SESSION["activities"][$newPosition]["childId"] = $request["childId"];
            $_SESSION["activities"][$newPosition]["gotStar"] = true;
        } else {
            $_SESSION["requests"][$key]["status"] = "Seen";
        }
        break;
    }
}

function countPending()
{
    $count = 0;

    foreach ($_SESSION["requests"] as $request) {
        if ($request["status"] === "Pending" || $request["status"] === "New") {
            $count++;
        }
    }
    return $count;
}


// ---------- Rewards ----------

// Returns true if the child had enough stars
function redeemReward(string $key)
{
    $rewards = getRewardList();
    $id = $_SESSION["activeChild"];

    if (!isset($rewards[$key])) {
        return false;
    }

    $cost = $rewards[$key][2];

    if ($_SESSION["children"][$id]["stars"] < $cost) {
        return false;
    }

    $_SESSION["children"][$id]["stars"] = $_SESSION["children"][$id]["stars"] - $cost;

    // The parent must give the reward, so we save it as a request
    $_SESSION["requests"][] = [
        "id" => getNextId("request"),
        "activityId" => 0,
        "childId" => $id,
        "activityName" => "",
        "type" => "Reward",
        "detail" => $rewards[$key][0],
        "status" => "New",
        "time" => date("h:i A"),
        "created" => date("d M Y, h:i A")
    ];
    return true;
}

// The rewards that a child redeemed (newest first)
function getChildRewards(int $childId)
{
    $result = [];

    foreach (array_reverse($_SESSION["requests"]) as $request) {
        if ($request["type"] === "Reward" && $request["childId"] === $childId) {
            $result[] = $request;
        }
    }
    return $result;
}
