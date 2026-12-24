<?php
class Trip {
    private $routeId;
    private $vehicleId;
    private $driverId;
    private $departure;

    public function __construct($routeId, $vehicleId, $driverId, $departure) {
        $this->routeId = $routeId;
        $this->vehicleId = $vehicleId;
        $this->driverId = $driverId;
        $this->departure = $departure;
    }

    public function getRouteId() { return $this->routeId; }
    public function getVehicleId() { return $this->vehicleId; }
    public function getDriverId() { return $this->driverId; }
    public function getDeparture() { return $this->departure; }

    public static function baseSql() {
        return "SELECT trips.*,
                       CONCAT(routes.from_place, ' → ', routes.to_place) AS route,
                       vehicles.number AS vehicle,
                       vehicles.type AS vehicle_type,
                       vehicles.seats AS vehicle_seats,
                       COALESCE((SELECT SUM(bookings.seats) FROM bookings
                                 WHERE bookings.trip_id = trips.id
                                 AND bookings.status <> 'Cancelled'), 0) AS booked
                FROM trips
                JOIN routes   ON routes.id = trips.route_id
                JOIN vehicles ON vehicles.id = trips.vehicle_id";
    }

    public static function create($trip) {
        query(
            "INSERT INTO trips (route_id, vehicle_id, driver_id, departure) VALUES (?, ?, ?, ?)",
            [$trip->getRouteId(), $trip->getVehicleId(), $trip->getDriverId(), $trip->getDeparture()]
        );
    }

    public static function adminList($status = "") {
        $sql = "SELECT trips.id, trips.departure, trips.status,
                       CONCAT(routes.from_place, ' → ', routes.to_place) AS route,
                       vehicles.number AS vehicle,
                       users.name AS driver
                FROM trips
                JOIN routes   ON routes.id = trips.route_id
                JOIN vehicles ON vehicles.id = trips.vehicle_id
                JOIN users    ON users.id = trips.driver_id";

        if ($status !== "") {
            $result = query("$sql WHERE trips.status = ? ORDER BY trips.departure DESC", [$status]);
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        $result = query("$sql ORDER BY trips.departure DESC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function todayAdmin() {
        $result = query(
            "SELECT CONCAT(routes.from_place, ' → ', routes.to_place) AS route,
                    users.name AS driver, trips.departure, trips.status
             FROM trips
             JOIN routes ON routes.id = trips.route_id
             JOIN users  ON users.id = trips.driver_id
             WHERE DATE(trips.departure) = CURDATE()
             ORDER BY trips.departure"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function count($where = "", $params = []) {
        $sql = "SELECT COUNT(*) FROM trips";
        if ($where !== "") {
            $sql .= " WHERE $where";
        }
        $result = query($sql, $params);
        return (int) $result->fetch_column();
    }

    public static function forDriverToday($driverId) {
        $result = query(
            self::baseSql() . " WHERE trips.driver_id = ? AND DATE(trips.departure) = CURDATE() ORDER BY trips.departure",
            [$driverId]
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function nextForDriver($driverId) {
        $result = query(
            self::baseSql() . " WHERE trips.driver_id = ? AND trips.status IN ('InProgress', 'Scheduled')
                                ORDER BY trips.status = 'InProgress' DESC, trips.departure LIMIT 1",
            [$driverId]
        );
        return $result->fetch_assoc();
    }

    public static function forDriver($driverId, $status = "") {
        $order = "ORDER BY FIELD(trips.status, 'InProgress', 'Scheduled', 'Completed', 'Cancelled'),
                  CASE WHEN trips.status IN ('InProgress', 'Scheduled') THEN trips.departure END ASC,
                  trips.departure DESC";

        if ($status !== "") {
            $result = query(self::baseSql() . " WHERE trips.driver_id = ? AND trips.status = ? $order", [$driverId, $status]);
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        $result = query(self::baseSql() . " WHERE trips.driver_id = ? $order", [$driverId]);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function findForDriver($tripId, $driverId) {
        $result = query(self::baseSql() . " WHERE trips.id = ? AND trips.driver_id = ?", [$tripId, $driverId]);
        return $result->fetch_assoc();
    }

    public static function upcomingForDriverVehicle($driverId, $vehicleId) {
        $result = query(
            self::baseSql() . " WHERE trips.driver_id = ? AND trips.vehicle_id = ?
                                AND trips.status IN ('InProgress', 'Scheduled') ORDER BY trips.departure",
            [$driverId, $vehicleId]
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function setStatus($id, $status) {
        query("UPDATE trips SET status = ? WHERE id = ?", [$status, $id]);
    }

    public static function cancel($id) {
        global $conn;
        $conn->begin_transaction();

        $changed = query(
            "UPDATE trips SET status = 'Cancelled' WHERE id = ? AND status IN ('Scheduled', 'InProgress')",
            [$id]
        );

        if ($changed == 0) {
            $conn->rollback();
            return false;
        }

        $cancelled = Booking::cancelForTrip($id);

        $conn->commit();
        return $cancelled;
    }

    public static function search($from = "", $to = "", $date = "") {
        $sql = "SELECT trips.id, trips.departure, routes.from_place, routes.to_place, routes.fare,
                       vehicles.type AS vehicle_type, vehicles.seats,
                       vehicles.seats - COALESCE((SELECT SUM(bookings.seats) FROM bookings
                                                  WHERE bookings.trip_id = trips.id
                                                  AND bookings.status <> 'Cancelled'), 0) AS seats_left
                FROM trips
                JOIN routes   ON routes.id = trips.route_id
                JOIN vehicles ON vehicles.id = trips.vehicle_id
                WHERE trips.status = 'Scheduled' AND trips.departure > NOW()";
        $params = [];

        if ($from !== "") {
            $sql .= " AND routes.from_place = ?";
            $params[] = $from;
        }
        if ($to !== "") {
            $sql .= " AND routes.to_place = ?";
            $params[] = $to;
        }
        if ($date !== "") {
            $sql .= " AND DATE(trips.departure) = ?";
            $params[] = $date;
        }

        $result = query("$sql ORDER BY trips.departure", $params);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function findBookable($tripId) {
        $result = query(
            "SELECT trips.id, trips.departure, routes.from_place, routes.to_place, routes.fare,
                    vehicles.number AS vehicle, vehicles.type AS vehicle_type, vehicles.seats
             FROM trips
             JOIN routes   ON routes.id = trips.route_id
             JOIN vehicles ON vehicles.id = trips.vehicle_id
             WHERE trips.id = ? AND trips.status = 'Scheduled' AND trips.departure > NOW()",
            [$tripId]
        );
        return $result->fetch_assoc();
    }
}
