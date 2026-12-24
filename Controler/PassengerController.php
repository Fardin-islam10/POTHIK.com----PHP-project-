<?php
class PassengerController extends Controller {
    public function __construct() {
        $this->requireRole("Passenger");
    }

    private function canCancel($booking, $cancelHours) {
        $open = in_array($booking["status"], ["Pending", "Confirmed"]) && $booking["trip_status"] == "Scheduled";
        $in_time = strtotime($booking["departure"]) - time() > $cancelHours * 3600;
        return $open && $in_time;
    }

    public function dashboard() {
        $me = $this->user();
        $bookings = Booking::forPassenger($me["id"], "DESC");

        $upcoming = [];
        $completed = 0;
        $amount_due = 0;

        foreach ($bookings as $booking) {
            if ($booking["status"] == "Cancelled") {
                continue;
            }
            $is_future = strtotime($booking["departure"]) > time();
            $trip_open = in_array($booking["trip_status"], ["Scheduled", "InProgress"]);

            if ($is_future && $trip_open) {
                $upcoming[] = $booking;
            }
            if ($booking["trip_status"] == "Completed") {
                $completed++;
            }
            if ($booking["payment_status"] != "Paid") {
                $amount_due += $booking["amount"];
            }
        }

        $next = count($upcoming) > 0 ? end($upcoming) : null;

        $this->render("passengers_dashboard", [
            "title"      => "Dashboard",
            "css"        => "passengers.css",
            "greeting"   => greeting(),
            "me"         => $me,
            "upcoming"   => $upcoming,
            "completed"  => $completed,
            "amount_due" => $amount_due,
            "next"       => $next,
            "recent"     => array_slice($bookings, 0, 5),
            "notices"    => Notice::forAudience("Passengers", 5),
            "settings"   => Setting::get(),
        ]);
    }

    public function searchTrips() {
        $places = Route::places();
        $from = $_GET["from"] ?? "";
        $to = $_GET["to"] ?? "";
        $date = $_GET["date"] ?? "";
        $error = "";

        if ($from != "" && $from == $to) {
            $error = "From and To can't be the same place.";
        } elseif ($date != "" && $date < date("Y-m-d")) {
            $error = "Journey date can't be in the past.";
        }

        $trips = $error == "" ? Trip::search($from, $to, $date) : [];

        $this->render("passengers_search_trips", [
            "title"     => "Search trips",
            "css"       => "passengers.css",
            "places"    => $places,
            "from"      => $from,
            "to"        => $to,
            "date"      => $date,
            "error"     => $error,
            "trips"     => $trips,
            "searching" => $from != "" || $to != "" || $date != "",
        ]);
    }

    public function book() {
        $me = $this->user();
        $trip_id = (int) ($_GET["trip"] ?? 0);

        $trip = Trip::findBookable($trip_id);
        if (!$trip) {
            $this->redirectTo("passengers/search-trips", "That trip can't be booked any more.");
        }

        $settings = Setting::get();
        $max_seats = (int) $settings["max_seats"];

        $all_seats = [];
        for ($i = 0; $i < $trip["seats"]; $i++) {
            $row = intdiv($i, 4) + 1;
            $letter = "ABCD"[$i % 4];
            $all_seats[] = $row . $letter;
        }

        $taken = Booking::takenSeats($trip_id);

        if ($this->isPost()) {
            $picked = $_POST["seats"] ?? [];
            $here = "passengers/book?trip=$trip_id";

            if (!is_array($picked) || count($picked) == 0) {
                $this->redirectTo($here, "Please pick at least one seat.");
            }
            foreach ($picked as $seat) {
                if (!is_string($seat) || !in_array($seat, $all_seats, true)) {
                    $this->redirectTo($here, "Please pick seats from the seat map.");
                }
            }
            // The same seat sent twice must not be booked (and charged) twice.
            $picked = array_values(array_unique($picked));
            if (count($picked) > $max_seats) {
                $this->redirectTo($here, "You can book at most $max_seats seats at a time.");
            }

            // Checks the seats again with the trip locked, then books them.
            $result = Booking::createIfSeatsFree($me["id"], $trip_id, $picked, $trip["fare"]);
            if (isset($result["error"])) {
                $this->redirectTo($here, $result["error"]);
            }

            $this->redirectTo("passengers/payment?id={$result["id"]}", "Seats booked. Please pay to confirm your booking.");
        }

        $this->render("passengers_book", [
            "title"     => "Choose seats",
            "css"       => "passengers.css",
            "menu_page" => "passengers/search-trips",
            "me"        => $me,
            "trip"      => $trip,
            "max_seats" => $max_seats,
            "all_seats" => $all_seats,
            "taken"     => $taken,
        ]);
    }

    public function myBookings() {
        $me = $this->user();
        $settings = Setting::get();
        $cancel_hours = (int) $settings["cancel_hours"];

        if ($this->isPost()) {
            $id = (int) ($_POST["id"] ?? 0);
            $booking = Booking::findForPassenger($id, $me["id"]);

            if (!$booking) {
                $this->redirectTo("passengers/my-bookings", "Booking not found.");
            }
            if ($booking["status"] == "Cancelled") {
                $this->redirectTo("passengers/my-bookings", "BK-$id is already cancelled.");
            }
            if (!$this->canCancel($booking, $cancel_hours)) {
                $this->redirectTo("passengers/my-bookings", "BK-$id can't be cancelled any more (less than $cancel_hours hours before departure, or the trip has started).");
            }

            Booking::setStatus($id, "Cancelled");

            if ($booking["payment_status"] == "Paid") {
                $this->redirectTo("passengers/my-bookings", "BK-$id cancelled. Your refund will be handled by our accounts team.");
            }
            $this->redirectTo("passengers/my-bookings", "BK-$id cancelled.");
        }

        $bookings = Booking::forPassenger($me["id"], "ASC");
        $upcoming = [];
        $past = [];

        foreach ($bookings as $booking) {
            $is_future = strtotime($booking["departure"]) > time();
            $trip_open = in_array($booking["trip_status"], ["Scheduled", "InProgress"]);
            $booking["can_cancel"] = $this->canCancel($booking, $cancel_hours);

            if ($is_future && $trip_open && $booking["status"] != "Cancelled") {
                $upcoming[] = $booking;
            } else {
                $past[] = $booking;
            }
        }
        $past = array_reverse($past);

        $this->render("passengers_my_bookings", [
            "title"        => "My bookings",
            "css"          => "passengers.css",
            "cancel_hours" => $cancel_hours,
            "tables"       => [
                "Upcoming trips"     => $upcoming,
                "Past and cancelled" => $past,
            ],
        ]);
    }

    public function payment() {
        $me = $this->user();
        $id = (int) ($_GET["id"] ?? 0);

        $booking = Booking::findForPassenger($id, $me["id"]);
        if (!$booking) {
            $this->redirectTo("passengers/my-bookings", "Booking not found.");
        }
        if ($booking["status"] == "Cancelled") {
            $this->redirectTo("passengers/my-bookings", "This booking is cancelled, so it can't be paid.");
        }
        if ($booking["payment_status"] == "Paid" || $booking["payment_status"] == "Pending") {
            $this->redirectTo("passengers/ticket?id=$id", "This booking already has a payment.");
        }

        $methods = ["bKash", "Nagad", "Rocket", "Card", "Cash"];
        $chosen = "";
        $transaction = "";

        if ($this->isPost()) {
            $chosen = post("method");
            $transaction = strtoupper(post("transaction"));
            $error = "";

            if (!in_array($chosen, $methods)) {
                $error = "Please choose a payment method.";
            } elseif ($chosen != "Cash" && strlen($transaction) < 6) {
                $error = "Please enter the transaction ID (at least 6 characters).";
            } elseif ($chosen != "Cash" && Payment::transactionUsed($transaction)) {
                $error = "This transaction ID has already been used. Please check it.";
            }

            if ($error == "") {
                Payment::create($id, $booking["amount"], $chosen, $chosen == "Cash" ? null : $transaction);
                $this->redirectTo("passengers/ticket?id=$id", "Payment sent. Our accounts team will check it soon.");
            }

            $_SESSION["message"] = $error;
        }

        $this->render("passengers_payment", [
            "title"       => "Payment",
            "css"         => "passengers.css",
            "menu_page"   => "passengers/my-bookings",
            "booking"     => $booking,
            "methods"     => $methods,
            "chosen"      => $chosen,
            "transaction" => $transaction,
        ]);
    }

    public function ticket() {
        $me = $this->user();
        $id = (int) ($_GET["id"] ?? 0);

        $booking = Booking::findForPassenger($id, $me["id"]);
        if (!$booking) {
            $this->redirectTo("passengers/my-bookings", "Booking not found.");
        }

        $payment = $booking["payment_status"] ?? "Unpaid";
        $can_pay = $booking["status"] != "Cancelled" && in_array($payment, ["Unpaid", "Rejected", "Refunded"]);

        $this->render("passengers_ticket", [
            "title"     => "Ticket BK-" . $booking["id"],
            "css"       => "passengers.css",
            "menu_page" => "passengers/my-bookings",
            "me"        => $me,
            "booking"   => $booking,
            "payment"   => $payment,
            "can_pay"   => $can_pay,
        ]);
    }

    public function complaints() {
        $me = $this->user();

        if ($this->isPost()) {
            $subject = post("subject");

            if (strlen($subject) < 10) {
                $this->redirectTo("passengers/complaints", "Please describe the problem (at least 10 characters).");
            }
            if (strlen($subject) > 200) {
                $this->redirectTo("passengers/complaints", "Please keep it under 200 characters.");
            }

            Complaint::create($me["id"], $subject);
            $this->redirectTo("passengers/complaints", "Complaint sent. We will look into it.");
        }

        $this->render("passengers_complaints", [
            "title"      => "Complaints",
            "css"        => "passengers.css",
            "complaints" => Complaint::forUser($me["id"]),
        ]);
    }

    public function profile() {
        $me = $this->user();

        if ($this->isPost()) {
            if (isset($_POST["save_details"])) {
                $name = post("name");
                $phone = post("phone");

                if ($name == "" || $phone == "") {
                    $this->redirectTo("passengers/profile", "Please fill name and phone.");
                } elseif (!preg_match('/^01[0-9]{9}$/', str_replace("-", "", $phone))) {
                    $this->redirectTo("passengers/profile", "Phone must be 11 digits and start with 01.");
                }

                User::updateProfile($me["id"], $name, $phone);
                $_SESSION["user"]["name"] = $name;
                $this->redirectTo("passengers/profile", "Profile updated.");
            }

            if (isset($_POST["save_password"])) {
                $current = $_POST["current"] ?? "";
                $new = $_POST["new"] ?? "";
                $confirm = $_POST["confirm"] ?? "";

                $hash = User::passwordHash($me["id"]);

                if (!password_verify($current, $hash)) {
                    $this->redirectTo("passengers/profile", "Current password is wrong.");
                } elseif (strlen($new) < 6) {
                    $this->redirectTo("passengers/profile", "New password must be at least 6 characters.");
                } elseif ($new != $confirm) {
                    $this->redirectTo("passengers/profile", "New passwords do not match.");
                }

                User::updatePassword($me["id"], password_hash($new, PASSWORD_DEFAULT));
                $this->redirectTo("passengers/profile", "Password changed.");
            }
        }

        $this->render("passengers_profile", [
            "title" => "Profile",
            "css"   => "passengers.css",
            "user"  => User::find($me["id"]),
        ]);
    }
}
