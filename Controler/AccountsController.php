<?php
class AccountsController extends Controller {
    public function __construct() {
        $this->requireRole("Accounts");
    }

    private function numberOf($sql, $params = []) {
        return (float) query($sql, $params)->fetch_column();
    }

    public function dashboard() {
        $me = $this->user();

        $income_sql = "SELECT COALESCE(SUM(CASE WHEN status = 'Paid' THEN amount
                                                WHEN status = 'Refunded' THEN refund_fee END), 0)
                       FROM payments WHERE ";

        $today_income = $this->numberOf($income_sql . "DATE(created_at) = CURDATE()");
        $month_income = $this->numberOf($income_sql . "YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())");
        $month_expenses = $this->numberOf(
            "SELECT COALESCE(SUM(amount), 0) FROM expenses
             WHERE YEAR(spent_on) = YEAR(CURDATE()) AND MONTH(spent_on) = MONTH(CURDATE())"
        );
        $month_profit = $month_income - $month_expenses;

        $pending_count = Payment::countByStatus("Pending");
        $pending_amount = $this->numberOf("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Pending'");
        $refunds_due = $this->numberOf(
            "SELECT COUNT(*) FROM payments JOIN bookings ON bookings.id = payments.booking_id
             WHERE payments.status = 'Paid' AND bookings.status = 'Cancelled'"
        );
        $duplicates = $this->numberOf(
            "SELECT COUNT(*) FROM payments WHERE status = 'Pending' AND transaction_id IS NOT NULL
             AND transaction_id IN (SELECT transaction_id FROM (SELECT transaction_id FROM payments) AS t
                                    GROUP BY transaction_id HAVING COUNT(*) > 1)"
        );

        $attention = [];
        if ($pending_count > 0) {
            $attention[] = [(int) $pending_count . " payment(s) to check (" . money($pending_amount) . ")", url("accounts/payments?status=Pending")];
        }
        if ($duplicates > 0) {
            $attention[] = [(int) $duplicates . " pending payment(s) reuse a transaction ID", url("accounts/payments?status=Pending")];
        }
        if ($refunds_due > 0) {
            $attention[] = [(int) $refunds_due . " refund(s) waiting", url("accounts/refunds")];
        }

        $this->render("accounts_dashboard", [
            "title"          => "Dashboard",
            "greeting"       => greeting(),
            "me"             => $me,
            "today_income"   => $today_income,
            "month_income"   => $month_income,
            "month_expenses" => $month_expenses,
            "month_profit"   => $month_profit,
            "attention"      => $attention,
            "recent"         => Payment::recent(6),
        ]);
    }

    public function payments() {
        $me = $this->user();

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $id = (int) ($_POST["id"] ?? 0);
            $do = trim($_POST["do"] ?? "");
            $back = "accounts/payments";
            if (isset($_GET["status"])) {
                $back = $back . "?status=" . urlencode($_GET["status"]);
            }

            $payment = Payment::find($id);

            if (!$payment || $payment["status"] != "Pending") {
                $this->redirectTo($back, "Only pending payments can be checked.");
            }

            if ($do == "paid") {
                Payment::markChecked($id, "Paid", $me["id"]);
                Booking::confirmIfPending($payment["booking_id"]);
                $this->redirectTo($back, "PAY-$id marked paid. Booking BK-{$payment["booking_id"]} is confirmed.");
            }

            if ($do == "reject") {
                Payment::markChecked($id, "Rejected", $me["id"]);
                $this->redirectTo($back, "PAY-$id rejected. The passenger can pay again.");
            }

            $this->redirectTo($back, "That action is not allowed.");
        }

        $statuses = ["Pending", "Paid", "Rejected", "Refunded"];
        $status = $_GET["status"] ?? "";
        if (!in_array($status, $statuses)) {
            $status = "";
        }

        $this->render("accounts_payments", [
            "title"    => "Payments",
            "statuses" => $statuses,
            "status"   => $status,
            "payments" => Payment::listByStatus($status),
        ]);
    }

    public function refunds() {
        $me = $this->user();
        $settings = Setting::get();
        $fee_percent = (int) $settings["cancel_fee"];

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $id = (int) ($_POST["id"] ?? 0);
            $no_fee = isset($_POST["no_fee"]);

            $payment = Payment::findRefundable($id);

            if (!$payment) {
                $this->redirectTo("accounts/refunds", "That payment can't be refunded.");
            }

            $trip_cancelled = Booking::isTripCancelled($payment["booking_id"]);
            if ($no_fee || $trip_cancelled) {
                $fee = 0;
            } else {
                $fee = round($payment["amount"] * $fee_percent / 100);
            }
            $back = $payment["amount"] - $fee;

            Payment::markRefunded($id, $fee, $me["id"]);
            $done = "PAY-$id refunded: " . money($back) . " back to the passenger";
            if ($fee > 0) {
                $done = $done . ", " . money($fee) . " fee kept.";
            } else {
                $done = $done . ".";
            }
            $this->redirectTo("accounts/refunds", $done);
        }

        $this->render("accounts_refunds", [
            "title"       => "Refunds",
            "fee_percent" => $fee_percent,
            "due"         => Payment::refundsDue(),
            "done"        => Payment::refundsDone(20),
        ]);
    }

    public function expenses() {
        $me = $this->user();
        $types = ["Fuel", "Maintenance", "Salary", "Toll", "Office", "Other"];

        $month = date("Y-m");
        if (isset($_GET["month"])) {
            $month = $_GET["month"];
        }
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date("Y-m");
        }
        $type = $_GET["type"] ?? "";
        if (!in_array($type, $types)) {
            $type = "";
        }
        $back = "accounts/expenses?month=$month";
        if ($type != "") {
            $back = $back . "&type=" . urlencode($type);
        }

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (isset($_POST["add"])) {
                $new_type = trim($_POST["type"] ?? "");
                $amount = (float) trim($_POST["amount"] ?? "");
                $vehicle_id = (int) ($_POST["vehicle"] ?? 0);
                $description = trim($_POST["description"] ?? "");
                $date = trim($_POST["date"] ?? "");

                $errors = [];
                if (!in_array($new_type, $types)) {
                    $errors[] = "Please choose the expense type.";
                } elseif ($amount <= 0) {
                    $errors[] = "Amount must be a number above 0.";
                } elseif ($description == "") {
                    $errors[] = "Please add a short description.";
                } elseif ($date == "" || $date > date("Y-m-d")) {
                    $errors[] = "Please choose a date that is not in the future.";
                }

                if (empty($errors)) {
                    if ($vehicle_id == 0) {
                        $vehicle_id = null;
                    }
                    $expense = new Expense($new_type, $amount, $vehicle_id, $description, $date, $me["id"]);
                    Expense::create($expense);
                    $this->redirectTo($back, "Expense added: " . money($amount) . " for $new_type.");
                }

                $this->redirectTo($back, implode(" ", $errors));
            }

            $this->redirectTo($back, handle_row_button("expenses"));
        }

        $by_type = Expense::totalsByTypeForMonth($month);

        $this->render("accounts_expenses", [
            "title"       => "Expenses",
            "types"       => $types,
            "month"       => $month,
            "type"        => $type,
            "expenses"    => Expense::forMonth($month, $type),
            "by_type"     => $by_type,
            "month_total" => array_sum($by_type),
            "vehicles"    => Vehicle::allIdsAndNumbers(),
        ]);
    }

    public function fares() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $id = (int) ($_POST["id"] ?? 0);
            $fare = (float) trim($_POST["fare"] ?? "");

            $route = Route::find($id);
            if (!$route) {
                $this->redirectTo("accounts/fares", "Route not found.");
            }
            $errors = [];
            if ($fare <= 0) {
                $errors[] = "Fare must be a number above 0.";
            }

            if (empty($errors)) {
                Route::updateFare($id, $fare);
                $this->redirectTo(
                    "accounts/fares",
                    "Fare for {$route["from_place"]} → {$route["to_place"]} changed from " . money($route["fare"]) . " to " . money($fare) . "."
                );
            }

            $this->redirectTo("accounts/fares", implode(" ", $errors));
        }

        $this->render("accounts_fares", [
            "title"  => "Fares",
            "routes" => Route::allWithSeatsSold(),
        ]);
    }

    public function reports() {
        $from = date("Y-m-01");
        if (isset($_GET["from"])) {
            $from = $_GET["from"];
        }
        $to = date("Y-m-d");
        if (isset($_GET["to"])) {
            $to = $_GET["to"];
        }
        if (!strtotime($from) || !strtotime($to) || $from > $to) {
            $from = date("Y-m-01");
            $to = date("Y-m-d");
        }
        $range = [$from, $to];

        $income = "CASE WHEN payments.status = 'Paid' THEN payments.amount
                        WHEN payments.status = 'Refunded' THEN payments.refund_fee ELSE 0 END";
        $in_range = "DATE(payments.created_at) BETWEEN ? AND ?";

        $total_income = $this->numberOf("SELECT COALESCE(SUM($income), 0) FROM payments WHERE $in_range", $range);
        $total_expenses = $this->numberOf("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE spent_on BETWEEN ? AND ?", $range);
        $refunded = $this->numberOf(
            "SELECT COALESCE(SUM(amount - refund_fee), 0) FROM payments WHERE status = 'Refunded' AND DATE(refunded_at) BETWEEN ? AND ?",
            $range
        );
        $profit = $total_income - $total_expenses;

        $by_route = query(
            "SELECT CONCAT(routes.from_place, ' → ', routes.to_place) AS name, COUNT(*) AS payments, SUM($income) AS total
             FROM payments
             JOIN bookings ON bookings.id = payments.booking_id
             JOIN trips    ON trips.id = bookings.trip_id
             JOIN routes   ON routes.id = trips.route_id
             WHERE $in_range AND payments.status IN ('Paid', 'Refunded')
             GROUP BY routes.id ORDER BY total DESC",
            $range
        )->fetch_all(MYSQLI_ASSOC);

        $by_method = query(
            "SELECT method AS name, COUNT(*) AS payments, SUM($income) AS total
             FROM payments WHERE $in_range AND status IN ('Paid', 'Refunded')
             GROUP BY method ORDER BY total DESC",
            $range
        )->fetch_all(MYSQLI_ASSOC);

        $by_type = query(
            "SELECT type AS name, COUNT(*) AS items, SUM(amount) AS total
             FROM expenses WHERE spent_on BETWEEN ? AND ? GROUP BY type ORDER BY total DESC",
            $range
        )->fetch_all(MYSQLI_ASSOC);

        $per_bus = query(
            "SELECT vehicles.number, vehicles.type,
                    COALESCE((SELECT SUM($income) FROM payments
                              JOIN bookings ON bookings.id = payments.booking_id
                              JOIN trips    ON trips.id = bookings.trip_id
                              WHERE trips.vehicle_id = vehicles.id AND $in_range), 0) AS income,
                    COALESCE((SELECT SUM(amount) FROM expenses
                              WHERE expenses.vehicle_id = vehicles.id AND spent_on BETWEEN ? AND ?), 0) AS costs
             FROM vehicles ORDER BY vehicles.number",
            [$from, $to, $from, $to]
        )->fetch_all(MYSQLI_ASSOC);

        $methods = ["Cash", "bKash", "Nagad", "Rocket", "Card"];
        $daily = [];
        $rows = query(
            "SELECT DATE(created_at) AS day, method, SUM($income) AS total
             FROM payments WHERE $in_range AND status IN ('Paid', 'Refunded')
             GROUP BY day, method HAVING total > 0 ORDER BY day DESC",
            $range
        )->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as $row) {
            $daily[$row["day"]][$row["method"]] = $row["total"];
        }

        $this->render("accounts_reports", [
            "title"          => "Reports",
            "from"           => $from,
            "to"             => $to,
            "total_income"   => $total_income,
            "total_expenses" => $total_expenses,
            "profit"         => $profit,
            "refunded"       => $refunded,
            "by_route"       => $by_route,
            "by_method"      => $by_method,
            "by_type"        => $by_type,
            "per_bus"        => $per_bus,
            "methods"        => $methods,
            "daily"          => $daily,
        ]);
    }

    public function profile() {
        $me = $this->user();

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (isset($_POST["save_details"])) {
                $name = trim($_POST["name"] ?? "");
                $phone = trim($_POST["phone"] ?? "");

                $errors = [];
                if ($name == "") {
                    $errors[] = "Please fill your name.";
                } elseif (name_error($name) !== "") {
                    $errors[] = name_error($name);
                } elseif ($phone != "" && phone_error($phone) !== "") {
                    $errors[] = phone_error($phone);
                }

                if (empty($errors)) {
                    if ($phone == "") {
                        $phone = null;
                    }
                    User::updateProfile($me["id"], $name, $phone);
                    $_SESSION["user"]["name"] = $name;
                    $this->redirectTo("accounts/profile", "Profile updated.");
                }

                $this->redirectTo("accounts/profile", implode(" ", $errors));
            }

            if (isset($_POST["save_password"])) {
                $current = $_POST["current"] ?? "";
                $new = $_POST["new"] ?? "";
                $confirm = $_POST["confirm"] ?? "";

                $hash = User::passwordHash($me["id"]);

                $errors = [];
                if (!password_verify($current, $hash)) {
                    $errors[] = "Current password is wrong.";
                } elseif (password_error($new) !== "") {
                    $errors[] = password_error($new);
                } elseif ($new != $confirm) {
                    $errors[] = "New passwords do not match.";
                }

                if (empty($errors)) {
                    User::updatePassword($me["id"], password_hash($new, PASSWORD_DEFAULT));
                    $this->redirectTo("accounts/profile", "Password changed.");
                }

                $this->redirectTo("accounts/profile", implode(" ", $errors));
            }
        }

        $this->render("accounts_profile", [
            "title"   => "Profile",
            "user"    => User::find($me["id"]),
            "checked" => Payment::countCheckedBy($me["id"]),
            "added"   => Expense::countAddedBy($me["id"]),
        ]);
    }
}
