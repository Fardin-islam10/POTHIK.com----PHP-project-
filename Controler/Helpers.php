<?php

date_default_timezone_set("Asia/Dhaka");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function base_path() {
    $dir = str_replace("\\", "/", dirname(dirname($_SERVER["SCRIPT_NAME"] ?? "")));
    return rtrim($dir, "/");
}

function url($path = "") {
    $base = base_path();
    $path = ltrim($path, "/");

    if (strpos($path, "views/") === 0) {
        return ($base === "" ? "" : $base) . "/View/" . substr($path, 6);
    }

    $entry = ($base === "" ? "" : $base) . "/Controler/index.php";
    if ($path === "") {
        return $entry;
    }
    if (strpos($path, "?") !== false) {
        [$route, $qs] = explode("?", $path, 2);
        return $entry . "?url=" . $route . "&" . $qs;
    }
    return $entry . "?url=" . $path;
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
    $message = $_SESSION["message"] ?? "";
    unset($_SESSION["message"]);
    return $message;
}

function post($name) {
    return trim($_POST[$name] ?? "");
}

function current_user() {
    return $_SESSION["user"] ?? null;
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
    return '<td class="status" data-status="' . e($status) . '"><span>' . e($status) . '</span></td>';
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

    $buttons = $STATUS_RULES[$table][$status] ?? [];
    foreach ($buttons as $text => $new_status) {
        $confirm = "";
        if ($text == "Cancel") {
            $confirm = ' data-confirm="Cancel ' . e($name) . '?"';
        }
        $html .= '<button class="small" name="do" value="' . e($text) . '"' . $confirm . '>' . e($text) . '</button>';
    }

    $html .= '<button class="small danger" name="do" value="Delete" data-confirm="Delete ' . e($name) . '?">Delete</button>';
    $html .= '</form>';
    return $html;
}

function handle_row_button($table) {
    global $STATUS_RULES;

    $id = (int) ($_POST["id"] ?? 0);
    $do = $_POST["do"] ?? "";
    $name = post("name");

    if ($do == "Delete") {
        try {
            query("DELETE FROM $table WHERE id = ?", [$id]);
            return "$name deleted.";
        } catch (PDOException $error) {
            return "$name can't be deleted because other records use it.";
        }
    }

    $row = query("SELECT status FROM $table WHERE id = ?", [$id])->fetch();
    if (!$row) {
        return "That record no longer exists.";
    }

    $new_status = $STATUS_RULES[$table][$row["status"]][$do] ?? "";
    if ($new_status == "") {
        return "That action is not allowed now.";
    }

    query("UPDATE $table SET status = ? WHERE id = ?", [$new_status, $id]);
    return "$name is now $new_status.";
}
