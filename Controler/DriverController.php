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

        if ($this->isPost()) {
            $do = $_POST["do"] ?? "";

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

        if ($this->isPost()) {
            $type = post("type");
            $vehicle_id = (int) post("vehicle");
            $details = post("details");

            if (!in_array($type, $types)) {
                $this->redirectTo("driver/report-issue", "Please choose the type of issue.");
            }
            if (strlen($details) < 10) {
                $this->redirectTo("driver/report-issue", "Please describe the issue (at least 10 characters).");
            }

            $subject = $type;
            foreach ($vehicles as $vehicle) {
                if ($vehicle["id"] == $vehicle_id) {
                    $subject .= " · " . $vehicle["number"];
                }
            }
            $subject .= ": " . $details;

            if (strlen($subject) > 200) {
                $this->redirectTo("driver/report-issue", "Please keep the description shorter.");
            }

            Complaint::create($me["id"], $subject);
            $this->redirectTo("driver/report-issue", "Issue reported. The admin will look into it.");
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

        if ($this->isPost()) {
            if (isset($_POST["save_details"])) {
                $name = post("name");
                $phone = post("phone");

                if ($name == "" || $phone == "") {
                    $this->redirectTo("driver/profile", "Please fill name and phone.");
                } elseif (!preg_match('/^01[0-9]{9}$/', str_replace("-", "", $phone))) {
                    $this->redirectTo("driver/profile", "Phone must be 11 digits and start with 01.");
                }

                User::updateProfile($me["id"], $name, $phone);
                $_SESSION["user"]["name"] = $name;
                $this->redirectTo("driver/profile", "Profile updated.");
            }

            if (isset($_POST["save_password"])) {
                $current = $_POST["current"] ?? "";
                $new = $_POST["new"] ?? "";
                $confirm = $_POST["confirm"] ?? "";

                $hash = User::passwordHash($me["id"]);

                if (!password_verify($current, $hash)) {
                    $this->redirectTo("driver/profile", "Current password is wrong.");
                } elseif (strlen($new) < 6) {
                    $this->redirectTo("driver/profile", "New password must be at least 6 characters.");
                } elseif ($new != $confirm) {
                    $this->redirectTo("driver/profile", "New passwords do not match.");
                }

                User::updatePassword($me["id"], password_hash($new, PASSWORD_DEFAULT));
                $this->redirectTo("driver/profile", "Password changed.");
            }
        }

        $this->render("driver_profile", [
            "title"       => "Profile",
            "user"        => User::find($me["id"]),
            "total_trips" => Trip::count("driver_id = ? AND status = 'Completed'", [$me["id"]]),
        ]);
    }
}
