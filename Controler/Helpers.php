<?php
// Shared helpers used across Controllers and Views.

date_default_timezone_set("Asia/Dhaka");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL path of the project (e.g. "/WebTech/final_project" or "").
function base_path() {
    $dir = str_replace("\\", "/", dirname(dirname($_SERVER["SCRIPT_NAME"] ?? "")));
    return rtrim($dir, "/");
}

// Build an app URL from a route or static file path inside views/.
function url($path = "") {
    $base = base_path();
    $path = ltrim($path, "/");

    // Static files in views/ (CSS, JS, SVG) are served directly.
    if (strpos($path, "views/") === 0) {
        return ($base === "" ? "" : $base) . "/" . $path;
    }

    // All app routes go through controller/index.php?url=...
    $entry = ($base === "" ? "" : $base) . "/controller/index.php";
    if ($path === "") {
        return $entry;
    }
    if (strpos($path, "?") !== false) {
        [$route, $qs] = explode("?", $path, 2);
        return $entry . "?url=" . $route . "&" . $qs;
    }
    return $entry . "?url=" . $path;
}

// Make text safe to print inside HTML.
function e($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
}

// Remember a flash message for the next page load, then redirect.
function redirect($page, $message = "") {
    if ($message != "") {
        $_SESSION["message"] = $message;
    }
    header("Location: $page");
    exit;
}

// Read and clear the saved flash message.
function take_message() {
    $message = $_SESSION["message"] ?? "";
    unset($_SESSION["message"]);
    return $message;
}

// Read a trimmed value from $_POST.
function post($name) {
    return trim($_POST[$name] ?? "");
}

// The logged-in user: id, name, email, role
function current_user() {
    return $_SESSION["user"] ?? null;
}

// Require a logged-in user with the given role.
function require_role($role) {
    $user = current_user();
    if ($user == null || $user["role"] != $role) {
        redirect(url("auth/login"), "Please log in first.");
    }
}

// Time-of-day greeting for dashboards.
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

// A status cell with a badge: <td class="status" data-status="Active"><span>Active</span></td>
function status_cell($status) {
    return '<td class="status" data-status="' . e($status) . '"><span>' . e($status) . '</span></td>';
}

function money($amount) {
    return "BDT\u{00A0}" . number_format($amount);
}

// "Sun, 6 Dec 2026 · 09:30"
function trip_time($datetime) {
    return date("D, j M Y · H:i", strtotime($datetime));
}

// ================= Status buttons =================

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
    // "Cancel" on trips is handled by Trip::cancel() in AdminController::trips(),
    // because it must cancel the trip's bookings too. It stays here so the button shows.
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

// The action buttons for one table row (status changes + Delete).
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

// Handle a click on a row button (status change or Delete).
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
