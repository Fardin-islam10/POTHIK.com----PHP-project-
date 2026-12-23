<?php
class Trip {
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

    public static function create($routeId, $vehicleId, $driverId, $departure) {
        query(
            "INSERT INTO trips (route_id, vehicle_id, driver_id, departure) VALUES (?, ?, ?, ?)",
            [$routeId, $vehicleId, $driverId, $departure]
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
            return query("$sql WHERE trips.status = ? ORDER BY trips.departure DESC", [$status])->fetchAll();
        }
        return query("$sql ORDER BY trips.departure DESC")->fetchAll();
    }

    public static function todayAdmin() {
        return query(
            "SELECT CONCAT(routes.from_place, ' → ', routes.to_place) AS route,
                    users.name AS driver, trips.departure, trips.status
             FROM trips
             JOIN routes ON routes.id = trips.route_id
             JOIN users  ON users.id = trips.driver_id
             WHERE DATE(trips.departure) = CURDATE()
             ORDER BY trips.departure"
        )->fetchAll();
    }

    public static function count($where = "", $params = []) {
        $sql = "SELECT COUNT(*) FROM trips" . ($where ? " WHERE $where" : "");
        return (int) query($sql, $params)->fetchColumn();
    }

    public static function forDriverToday($driverId) {
        return query(
            self::baseSql() . " WHERE trips.driver_id = ? AND DATE(trips.departure) = CURDATE() ORDER BY trips.departure",
            [$driverId]
        )->fetchAll();
    }

    public static function nextForDriver($driverId) {
        return query(
            self::baseSql() . " WHERE trips.driver_id = ? AND trips.status IN ('InProgress', 'Scheduled')
                                ORDER BY trips.status = 'InProgress' DESC, trips.departure LIMIT 1",
            [$driverId]
        )->fetch();
    }

    public static function forDriver($driverId, $status = "") {
        $order = "ORDER BY FIELD(trips.status, 'InProgress', 'Scheduled', 'Completed', 'Cancelled'),
                  CASE WHEN trips.status IN ('InProgress', 'Scheduled') THEN trips.departure END ASC,
                  trips.departure DESC";

        if ($status !== "") {
            return query(self::baseSql() . " WHERE trips.driver_id = ? AND trips.status = ? $order", [$driverId, $status])->fetchAll();
        }
        return query(self::baseSql() . " WHERE trips.driver_id = ? $order", [$driverId])->fetchAll();
    }

    public static function findForDriver($tripId, $driverId) {
        return query(self::baseSql() . " WHERE trips.id = ? AND trips.driver_id = ?", [$tripId, $driverId])->fetch();
    }

    public static function upcomingForDriverVehicle($driverId, $vehicleId) {
        return query(
            self::baseSql() . " WHERE trips.driver_id = ? AND trips.vehicle_id = ?
                                AND trips.status IN ('InProgress', 'Scheduled') ORDER BY trips.departure",
            [$driverId, $vehicleId]
        )->fetchAll();
    }

    public static function setStatus($id, $status) {
        query("UPDATE trips SET status = ? WHERE id = ?", [$status, $id]);
    }

    // Cancel a trip and all its bookings together. Paid bookings then show up on
    // the accounts Refunds page, with no fee because the company cancelled.
    // Returns the number of bookings cancelled, or false if the trip can't be
    // cancelled now (missing, or already Completed / Cancelled).
    public static function cancel($id) {
        return Database::transaction(function () use ($id) {
            $changed = query(
                "UPDATE trips SET status = 'Cancelled' WHERE id = ? AND status IN ('Scheduled', 'InProgress')",
                [$id]
            )->rowCount();

            if ($changed == 0) {
                return false;
            }
            return Booking::cancelForTrip($id);
        });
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

        return query("$sql ORDER BY trips.departure", $params)->fetchAll();
    }

    public static function findBookable($tripId) {
        return query(
            "SELECT trips.id, trips.departure, routes.from_place, routes.to_place, routes.fare,
                    vehicles.number AS vehicle, vehicles.type AS vehicle_type, vehicles.seats
             FROM trips
             JOIN routes   ON routes.id = trips.route_id
             JOIN vehicles ON vehicles.id = trips.vehicle_id
             WHERE trips.id = ? AND trips.status = 'Scheduled' AND trips.departure > NOW()",
            [$tripId]
        )->fetch();
    }
}
