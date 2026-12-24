<?php
class DriverController extends Controller {
    public function __construct() {
        $this->requireRole("Driver");
    }

    public function dashboard() {
        $me = $this->user();
        $today_trips = Trip::forDriverToday($me["id"]);
        $next = Trip::nextForDriver($me["id"]);

        $passengers_today = 0;
        foreach ($today_trips as $trip) {
            if ($trip["status"] != "Cancelled") {
                $passengers_today += $trip["booked"];
            }
        }

        $upcoming = Trip::count("driver_id = ? AND status = 'Scheduled' AND departure > NOW()", [$me["id"]]);
        $completed_month = Trip::count(
            "driver_id = ? AND status = 'Completed' AND YEAR(departure) = YEAR(CURDATE()) AND MONTH(departure) = MONTH(CURDATE())",
            [$me["id"]]
        );
        $notices = Notice::forAudience("Drivers", 5);

        $this->render("driver_dashboard", [
            "title"            => "Dashboard",
            "greeting"         => greeting(),
            "me"               => $me,
            "today_trips"      => $today_trips,
            "next"             => $next,
            "passengers_today" => $passengers_today,
            "upcoming"         => $upcoming,
            "completed_month"  => $completed_month,
            "notices"          => $notices,
        ]);
    }

    public function myTrips() {
        $me = $this->user();
        $statuses = ["Scheduled", "InProgress", "Completed", "Cancelled"];
        $status = $_GET["status"] ?? "";
        if (!in_array($status, $statuses)) {
            $status = "";
        }

        $this->render("driver_my_trips", [
            "title"    => "My trips",
            "statuses" => $statuses,
            "status"   => $status,
            "trips"    => Trip::forDriver($me["id"], $status),
        ]);
    }

    public function tripDetails() {
        $me = $this->user();
        $id = (int) ($_GET["id"] ?? 0);
        $here = "driver/trip-details?id=$id";

        $trip = Trip::findForDriver($id, $me["id"]);
        if (!$trip) {
            $this->redirectTo("driver/my-trips", "Trip not found.");
        }

        $minutes_to_go = (strtotime($trip["departure"]) - time()) / 60;
        $can_start = $trip["status"] == "Scheduled" && $minutes_to_go <= 60;
        $can_complete = $trip["status"] == "InProgress";

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $do = trim($_POST["do"] ?? "");

            if ($do == "start" && $can_start) {
                Trip::setStatus($id, "InProgress");
                $this->redirectTo($here, "Trip started. Drive safely.");
            }
            if ($do == "complete" && $can_complete) {
                Trip::setStatus($id, "Completed");
                $this->redirectTo($here, "Trip completed. Well done.");
            }
            if ($do == "start" && $trip["status"] == "Scheduled") {
                $this->redirectTo($here, "You can start this trip from 1 hour before departure.");
            }
            $this->redirectTo($here, "That action is not allowed now.");
        }

        $this->render("driver_trip_details", [
            "title"        => "Trip details",
            "menu_page"    => "driver/my-trips",
            "trip"         => $trip,
            "can_start"    => $can_start,
            "can_complete" => $can_complete,
            "passengers"   => Booking::passengersForTrip($id),
        ]);
    }

    public function vehicle() {
        $me = $this->user();
        $trip = Trip::nextForDriver($me["id"]);

        $vehicle = null;
        $vehicle_trips = [];
        $open_reports = 0;

        if ($trip) {
            $vehicle = Vehicle::find($trip["vehicle_id"]);
            $vehicle_trips = Trip::upcomingForDriverVehicle($me["id"], $vehicle["id"]);
            $open_reports = Complaint::countOpenForVehicle($me["id"], $vehicle["number"]);
        }

        $this->render("driver_vehicle", [
            "title"         => "Vehicle",
            "vehicle"       => $vehicle,
            "vehicle_trips" => $vehicle_trips,
            "open_reports"  => $open_reports,
        ]);
    }

    public function reportIssue() {
        $me = $this->user();
        $types = ["Breakdown", "Accident", "Delay", "Road problem", "Passenger problem", "Other"];
        $vehicles = Vehicle::forDriverActiveTrips($me["id"]);
        $chosen_vehicle = (int) ($_GET["vehicle"] ?? 0);

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $type = trim($_POST["type"] ?? "");
            $vehicle_id = (int) ($_POST["vehicle"] ?? 0);
            $details = trim($_POST["details"] ?? "");

            $subject = $type;
            foreach ($vehicles as $vehicle) {
                if ($vehicle["id"] == $vehicle_id) {
                    $subject .= " · " . $vehicle["number"];
                }
            }
            $subject .= ": " . $details;

            $errors = [];
            if (!in_array($type, $types, true)) {
                $errors[] = "Please choose the type of issue.";
            }
            if (strlen($details) < 10) {
                $errors[] = "Please describe the issue (at least 10 characters).";
            } elseif (strlen($subject) > 200) {
                $errors[] = "Please keep the description shorter.";
            }

            if (empty($errors)) {
                $complaint = new Complaint($me["id"], $subject);
                Complaint::create($complaint);
                $this->redirectTo("driver/report-issue", "Issue reported. The admin will look into it.");
            }

            $this->redirectTo("driver/report-issue", implode(" ", $errors));
        }

        $this->render("driver_report_issue", [
            "title"          => "Report issue",
            "types"          => $types,
            "vehicles"       => $vehicles,
            "chosen_vehicle" => $chosen_vehicle,
            "reports"        => Complaint::forUser($me["id"]),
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
                    $this->redirectTo("driver/profile", "Profile updated.");
                }

                $this->redirectTo("driver/profile", implode(" ", $errors));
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
                    $this->redirectTo("driver/profile", "Password changed.");
                }

                $this->redirectTo("driver/profile", implode(" ", $errors));
            }
        }

        $this->render("driver_profile", [
            "title"       => "Profile",
            "user"        => User::find($me["id"]),
            "total_trips" => Trip::count("driver_id = ? AND status = 'Completed'", [$me["id"]]),
        ]);
    }
}
