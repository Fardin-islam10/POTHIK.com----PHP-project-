<?php
date_default_timezone_set("Asia/Dhaka");

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(["path" => "/", "httponly" => true, "samesite" => "Lax"]);
    session_start();
}

$timeout = 15 * 60;

if (isset($_SESSION["user"])) {
    if (isset($_SESSION["last_activity"]) && time() - $_SESSION["last_activity"] > $timeout) {
        unset($_SESSION["user"], $_SESSION["last_activity"]);
        session_regenerate_id(true);
        redirect(url("auth/login"), "Your session expired. Please log in again.");
    }
    $_SESSION["last_activity"] = time();
} else {
    unset($_SESSION["last_activity"]);
}

function base_path() {
    $folder = dirname($_SERVER["SCRIPT_NAME"]);
    $folder = dirname($folder);
    $folder = str_replace("\\", "/", $folder);
    return rtrim($folder, "/");
}

function url($path = "") {
    $base = base_path();

    if (strpos($path, "View/") === 0) {
        return $base . "/" . $path;
    }

    $link = $base . "/Controler/index.php";

    if ($path == "") {
        return $link;
    }

    $path = str_replace("?", "&", $path);
    return $link . "?url=" . $path;
}

function e($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
}

function redirect($page, $message = "") {
    if ($message != "") {
        $_SESSION["message"] = $message;
    }
    header("Location: $page");
    exit;
}

function take_message() {
    $message = "";
    if (isset($_SESSION["message"])) {
        $message = $_SESSION["message"];
    }
    unset($_SESSION["message"]);
    return $message;
}

function name_error($name) {
    if (strlen($name) < 3 || strlen($name) > 50) {
        return "Name must be 3 to 50 characters.";
    } elseif (!preg_match("/^[a-zA-Z .'-]+$/", $name)) {
        return "Name can only have letters, spaces, dot, apostrophe and hyphen.";
    }
    return "";
}

function phone_error($phone) {
    if (!preg_match("/^01[3-9][0-9]{8}$/", str_replace("-", "", $phone))) {
        return "Phone must be 11 digits and start with 013 to 019.";
    }
    return "";
}

function password_error($password) {
    if (strlen($password) < 6) {
        return "Password must be at least 6 characters.";
    } elseif (!preg_match("/[A-Z]/", $password)) {
        return "Password needs at least one capital letter.";
    } elseif (!preg_match("/[a-z]/", $password)) {
        return "Password needs at least one small letter.";
    } elseif (!preg_match("/[0-9]/", $password)) {
        return "Password needs at least one number.";
    } elseif (!preg_match("/[^A-Za-z0-9]/", $password)) {
        return "Password needs at least one special character.";
    }
    return "";
}

function current_user() {
    if (isset($_SESSION["user"])) {
        return $_SESSION["user"];
    }
    return null;
}

function require_role($role) {
    $user = current_user();
    if ($user == null || $user["role"] != $role) {
        redirect(url("auth/login"), "Please log in first.");
    }
}

function greeting() {
    $hour = (int) date("G");
    if ($hour < 12) {
        return "Good morning";
    }
    if ($hour < 17) {
        return "Good afternoon";
    }
    return "Good evening";
}

function status_cell($status) {
    return '<td class="status ' . e($status) . '"><span>' . e($status) . '</span></td>';
}

function money($amount) {
    return "BDT\u{00A0}" . number_format($amount);
}

function trip_time($datetime) {
    return date("D, j M Y · H:i", strtotime($datetime));
}

$STATUS_RULES = [
    "users" => [
        "Pending" => ["Approve" => "Active", "Block" => "Blocked"],
        "Active"  => ["Block" => "Blocked"],
        "Blocked" => ["Unblock" => "Active"],
    ],
    "vehicles" => [
        "Active"      => ["Set maintenance" => "Maintenance"],
        "Maintenance" => ["Activate" => "Active"],
    ],
    "trips" => [
        "Scheduled"  => ["Start" => "InProgress", "Cancel" => "Cancelled"],
        "InProgress" => ["Complete" => "Completed", "Cancel" => "Cancelled"],
    ],
    "bookings" => [
        "Pending"   => ["Confirm" => "Confirmed", "Cancel" => "Cancelled"],
        "Confirmed" => ["Cancel" => "Cancelled"],
    ],
    "complaints" => [
        "Open" => ["Resolve" => "Resolved"],
    ],
];

function row_buttons($table, $id, $status, $name) {
    global $STATUS_RULES;

    $html = '<form method="post" class="row-actions">';
    $html .= '<input type="hidden" name="id" value="' . e($id) . '">';
    $html .= '<input type="hidden" name="name" value="' . e($name) . '">';

    $buttons = [];
    if (isset($STATUS_RULES[$table][$status])) {
        $buttons = $STATUS_RULES[$table][$status];
    }
    foreach ($buttons as $text => $new_status) {
        $confirm = "";
        if ($text == "Cancel") {
            $confirm = ' onclick="return askFirst(this)" data-confirm="Cancel ' . e($name) . '?"';
        }
        $html .= '<button class="small" name="do" value="' . e($text) . '"' . $confirm . '>' . e($text) . '</button>';
    }

    $html .= '<button class="small danger" name="do" value="Delete" onclick="return askFirst(this)" data-confirm="Delete ' . e($name) . '?">Delete</button>';
    $html .= '</form>';
    return $html;
}

function handle_row_button($table) {
    global $STATUS_RULES;

    $id = (int) ($_POST["id"] ?? 0);
    $do = trim($_POST["do"] ?? "");
    $name = trim($_POST["name"] ?? "");

    if ($do == "Delete") {
        try {
            query("DELETE FROM $table WHERE id = ?", [$id]);
            return "$name deleted.";
        } catch (mysqli_sql_exception $error) {
            return "$name can't be deleted because other records use it.";
        }
    }

    $row = query("SELECT status FROM $table WHERE id = ?", [$id])->fetch_assoc();
    if (!$row) {
        return "That record no longer exists.";
    }

    $new_status = "";
    if (isset($STATUS_RULES[$table][$row["status"]][$do])) {
        $new_status = $STATUS_RULES[$table][$row["status"]][$do];
    }
    if ($new_status == "") {
        return "That action is not allowed now.";
    }

    query("UPDATE $table SET status = ? WHERE id = ?", [$new_status, $id]);
    return "$name is now $new_status.";
}
