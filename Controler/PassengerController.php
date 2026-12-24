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

        if (count($upcoming) > 0) {
            $next = end($upcoming);
        } else {
            $next = null;
        }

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

        if ($error == "") {
            $trips = Trip::search($from, $to, $date);
        } else {
            $trips = [];
        }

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
            $letters = ["A", "B", "C", "D"];
            $letter = $letters[$i % 4];
            $all_seats[] = $row . $letter;
        }

        $taken = Booking::takenSeats($trip_id);

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $here = "passengers/book?trip=$trip_id";

            $picked = $_POST["seats"] ?? [];

            $errors = [];
            if (!is_array($picked) || count($picked) == 0) {
                $errors["seats"] = "Please pick at least one seat.";
            } else {
                foreach ($picked as $seat) {
                    if (!in_array($seat, $all_seats, true)) {
                        $errors["seats"] = "Please pick seats from the seat map.";
                    }
                }
            }

            if (empty($errors)) {
                $picked = array_values(array_unique($picked));
                if (count($picked) > $max_seats) {
                    $errors["seats"] = "You can book at most $max_seats seats at a time.";
                }
            }

            if (empty($errors)) {
                $result = Booking::createIfSeatsFree($me["id"], $trip_id, $picked, $trip["fare"]);

                if (isset($result["error"])) {
                    $errors["seats"] = $result["error"];
                } else {
                    $this->redirectTo("passengers/payment?id={$result["id"]}", "Seats booked. Please pay to confirm your booking.");
                }
            }

            $this->redirectTo($here, implode(" ", $errors));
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

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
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

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $chosen = trim($_POST["method"] ?? "");
            $transaction = strtoupper(trim($_POST["transaction"] ?? ""));
            $errors = [];

            if (!in_array($chosen, $methods)) {
                $errors[] = "Please choose a payment method.";
            } elseif ($chosen != "Cash" && strlen($transaction) < 6) {
                $errors[] = "Please enter the transaction ID (at least 6 characters).";
            } elseif ($chosen != "Cash" && Payment::transactionUsed($transaction)) {
                $errors[] = "This transaction ID has already been used. Please check it.";
            }

            if (empty($errors)) {
                if ($chosen == "Cash") {
                    $transaction = null;
                }
                $payment = new Payment($id, $booking["amount"], $chosen, $transaction);
                Payment::create($payment);
                $this->redirectTo("passengers/ticket?id=$id", "Payment sent. Our accounts team will check it soon.");
            }

            $_SESSION["message"] = implode(" ", $errors);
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

        $payment = $booking["payment_status"];
        if ($payment == null) {
            $payment = "Unpaid";
        }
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

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $subject = trim($_POST["subject"] ?? "");

            $errors = [];
            if (strlen($subject) < 10) {
                $errors[] = "Please describe the problem (at least 10 characters).";
            }
            if (strlen($subject) > 200) {
                $errors[] = "Please keep it under 200 characters.";
            }

            if (empty($errors)) {
                $complaint = new Complaint($me["id"], $subject);
                Complaint::create($complaint);
                $this->redirectTo("passengers/complaints", "Complaint sent. We will look into it.");
            }

            $this->redirectTo("passengers/complaints", implode(" ", $errors));
        }

        $this->render("passengers_complaints", [
            "title"      => "Complaints",
            "css"        => "passengers.css",
            "complaints" => Complaint::forUser($me["id"]),
        ]);
    }

    public function profile() {
        $me = $this->user();

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (isset($_POST["save_details"])) {
                $name = trim($_POST["name"] ?? "");
                $phone = trim($_POST["phone"] ?? "");

                $errors = [];
                if ($name == "" || $phone == "") {
                    $errors[] = "Please fill name and phone.";
                } elseif (name_error($name) !== "") {
                    $errors[] = name_error($name);
                } elseif (phone_error($phone) !== "") {
                    $errors[] = phone_error($phone);
                }

                if (empty($errors)) {
                    User::updateProfile($me["id"], $name, $phone);
                    $_SESSION["user"]["name"] = $name;
                    $this->redirectTo("passengers/profile", "Profile updated.");
                }

                $this->redirectTo("passengers/profile", implode(" ", $errors));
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
                    $this->redirectTo("passengers/profile", "Password changed.");
                }

                $this->redirectTo("passengers/profile", implode(" ", $errors));
            }
        }

        $this->render("passengers_profile", [
            "title" => "Profile",
            "css"   => "passengers.css",
            "user"  => User::find($me["id"]),
        ]);
    }
}
