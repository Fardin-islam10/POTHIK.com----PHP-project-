<?php
class AccountsController extends Controller {
    public function __construct() {
        $this->requireRole("Accounts");
    }

    private function numberOf($sql, $params = []) {
        return (float) query($sql, $params)->fetchColumn();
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

        if ($this->isPost()) {
            $id = (int) ($_POST["id"] ?? 0);
            $do = $_POST["do"] ?? "";
            $back = "accounts/payments" . (isset($_GET["status"]) ? "?status=" . urlencode($_GET["status"]) : "");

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

        if ($this->isPost()) {
            $id = (int) ($_POST["id"] ?? 0);
            $no_fee = isset($_POST["no_fee"]);

            $payment = Payment::findRefundable($id);

            if (!$payment) {
                $this->redirectTo("accounts/refunds", "That payment can't be refunded.");
            }

            $trip_cancelled = Booking::isTripCancelled($payment["booking_id"]);
            $fee = ($no_fee || $trip_cancelled) ? 0 : round($payment["amount"] * $fee_percent / 100);
            $back = $payment["amount"] - $fee;

            Payment::markRefunded($id, $fee, $me["id"]);
            $this->redirectTo(
                "accounts/refunds",
                "PAY-$id refunded: " . money($back) . " back to the passenger" . ($fee > 0 ? ", " . money($fee) . " fee kept." : ".")
            );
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

        $month = $_GET["month"] ?? date("Y-m");
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date("Y-m");
        }
        $type = $_GET["type"] ?? "";
        if (!in_array($type, $types)) {
            $type = "";
        }
        $back = "accounts/expenses?month=$month" . ($type ? "&type=" . urlencode($type) : "");

        if ($this->isPost()) {
            if (isset($_POST["add"])) {
                $new_type = post("type");
                $amount = (float) post("amount");
                $vehicle_id = (int) post("vehicle");
                $description = post("description");
                $date = post("date");

                if (!in_array($new_type, $types)) {
                    $this->redirectTo($back, "Please choose the expense type.");
                } elseif ($amount <= 0) {
                    $this->redirectTo($back, "Amount must be a number above 0.");
                } elseif ($description == "") {
                    $this->redirectTo($back, "Please add a short description.");
                } elseif ($date == "" || $date > date("Y-m-d")) {
                    $this->redirectTo($back, "Please choose a date that is not in the future.");
                }

                Expense::create($new_type, $amount, $vehicle_id ?: null, $description, $date, $me["id"]);
                $this->redirectTo($back, "Expense added: " . money($amount) . " for $new_type.");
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
        if ($this->isPost()) {
            $id = (int) ($_POST["id"] ?? 0);
            $fare = (float) post("fare");

            $route = Route::find($id);
            if (!$route) {
                $this->redirectTo("accounts/fares", "Route not found.");
            }
            if ($fare <= 0) {
                $this->redirectTo("accounts/fares", "Fare must be a number above 0.");
            }

            Route::updateFare($id, $fare);
            $this->redirectTo(
                "accounts/fares",
                "Fare for {$route["from_place"]} → {$route["to_place"]} changed from " . money($route["fare"]) . " to " . money($fare) . "."
            );
        }

        $this->render("accounts_fares", [
            "title"  => "Fares",
            "routes" => Route::allWithSeatsSold(),
        ]);
    }

    public function reports() {
        $from = $_GET["from"] ?? date("Y-m-01");
        $to = $_GET["to"] ?? date("Y-m-d");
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
        )->fetchAll();

        $by_method = query(
            "SELECT method AS name, COUNT(*) AS payments, SUM($income) AS total
             FROM payments WHERE $in_range AND status IN ('Paid', 'Refunded')
             GROUP BY method ORDER BY total DESC",
            $range
        )->fetchAll();

        $by_type = query(
            "SELECT type AS name, COUNT(*) AS items, SUM(amount) AS total
             FROM expenses WHERE spent_on BETWEEN ? AND ? GROUP BY type ORDER BY total DESC",
            $range
        )->fetchAll();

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
        )->fetchAll();

        $methods = ["Cash", "bKash", "Nagad", "Rocket", "Card"];
        $daily = [];
        $rows = query(
            "SELECT DATE(created_at) AS day, method, SUM($income) AS total
             FROM payments WHERE $in_range AND status IN ('Paid', 'Refunded')
             GROUP BY day, method HAVING total > 0 ORDER BY day DESC",
            $range
        )->fetchAll();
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

        if ($this->isPost()) {
            if (isset($_POST["save_details"])) {
                $name = post("name");
                $phone = post("phone");

                if ($name == "") {
                    $this->redirectTo("accounts/profile", "Please fill your name.");
                } elseif ($phone != "" && !preg_match('/^01[0-9]{9}$/', str_replace("-", "", $phone))) {
                    $this->redirectTo("accounts/profile", "Phone must be 11 digits and start with 01.");
                }

                User::updateProfile($me["id"], $name, $phone ?: null);
                $_SESSION["user"]["name"] = $name;
                $this->redirectTo("accounts/profile", "Profile updated.");
            }

            if (isset($_POST["save_password"])) {
                $current = $_POST["current"] ?? "";
                $new = $_POST["new"] ?? "";
                $confirm = $_POST["confirm"] ?? "";

                $hash = User::passwordHash($me["id"]);

                if (!password_verify($current, $hash)) {
                    $this->redirectTo("accounts/profile", "Current password is wrong.");
                } elseif (strlen($new) < 6) {
                    $this->redirectTo("accounts/profile", "New password must be at least 6 characters.");
                } elseif ($new != $confirm) {
                    $this->redirectTo("accounts/profile", "New passwords do not match.");
                }

                User::updatePassword($me["id"], password_hash($new, PASSWORD_DEFAULT));
                $this->redirectTo("accounts/profile", "Password changed.");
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
