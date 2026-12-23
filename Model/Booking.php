<?php
class Booking {
    public static function baseSql() {
        return "SELECT bookings.*,
                       CONCAT(routes.from_place, ' → ', routes.to_place) AS route,
                       routes.fare,
                       trips.departure,
                       trips.status AS trip_status,
                       vehicles.number AS vehicle,
                       vehicles.type AS vehicle_type,
                       (SELECT status FROM payments
                        WHERE payments.booking_id = bookings.id
                        ORDER BY payments.id DESC LIMIT 1) AS payment_status
                FROM bookings
                JOIN trips    ON trips.id = bookings.trip_id
                JOIN routes   ON routes.id = trips.route_id
                JOIN vehicles ON vehicles.id = trips.vehicle_id";
    }

    public static function adminList($status = "") {
        $sql = "SELECT bookings.id, bookings.seats, bookings.amount, bookings.status,
                       users.name AS passenger,
                       CONCAT(routes.from_place, ' → ', routes.to_place) AS route,
                       trips.departure
                FROM bookings
                JOIN users  ON users.id = bookings.passenger_id
                JOIN trips  ON trips.id = bookings.trip_id
                JOIN routes ON routes.id = trips.route_id";

        if ($status !== "") {
            return query("$sql WHERE bookings.status = ? ORDER BY bookings.id DESC", [$status])->fetchAll();
        }
        return query("$sql ORDER BY bookings.id DESC")->fetchAll();
    }

    public static function forPassenger($passengerId, $order = "DESC") {
        $dir = strtoupper($order) === "ASC" ? "ASC" : "DESC";
        return query(self::baseSql() . " WHERE bookings.passenger_id = ? ORDER BY trips.departure $dir", [$passengerId])->fetchAll();
    }

    public static function findForPassenger($id, $passengerId) {
        return query(self::baseSql() . " WHERE bookings.id = ? AND bookings.passenger_id = ?", [$id, $passengerId])->fetch();
    }

    public static function passengersForTrip($tripId) {
        return query(
            "SELECT bookings.id, bookings.seats, bookings.seat_numbers, bookings.amount, bookings.status,
                    users.name, users.phone,
                    (SELECT status FROM payments WHERE payments.booking_id = bookings.id
                     ORDER BY payments.id DESC LIMIT 1) AS payment_status
             FROM bookings
             JOIN users ON users.id = bookings.passenger_id
             WHERE bookings.trip_id = ? AND bookings.status <> 'Cancelled'
             ORDER BY bookings.seat_numbers",
            [$tripId]
        )->fetchAll();
    }

    public static function takenSeats($tripId) {
        $taken = [];
        $rows = query(
            "SELECT seat_numbers FROM bookings WHERE trip_id = ? AND status <> 'Cancelled'",
            [$tripId]
        )->fetchAll(PDO::FETCH_COLUMN);

        foreach ($rows as $list) {
            foreach (explode(",", $list) as $seat) {
                $taken[] = trim($seat);
            }
        }
        return $taken;
    }

    // Book seats only if they are still free, safe against two passengers
    // booking at the same moment. Returns ["id" => booking id] or ["error" => message].
    public static function createIfSeatsFree($passengerId, $tripId, array $seats, $fare) {
        return Database::transaction(function () use ($passengerId, $tripId, $seats, $fare) {
            // Lock this trip's row (needs InnoDB, MySQL's default). Another booking
            // (or a cancel) for the same trip waits here until we commit. The seat
            // read below runs after we hold the lock, so it sees anything the other
            // booking saved, and nobody else can book this trip until we finish.
            $open = query(
                "SELECT status = 'Scheduled' AND departure > NOW() FROM trips WHERE id = ? FOR UPDATE",
                [$tripId]
            )->fetchColumn();

            if (!$open) {
                return ["error" => "That trip can't be booked any more."];
            }

            $clash = array_values(array_intersect($seats, self::takenSeats($tripId)));
            if (count($clash) == 1) {
                return ["error" => "Seat {$clash[0]} was just taken. Please pick another one."];
            }
            if (count($clash) > 1) {
                return ["error" => "Seats " . implode(", ", $clash) . " were just taken. Please pick other ones."];
            }

            $id = self::create($passengerId, $tripId, count($seats), implode(", ", $seats), $fare * count($seats));
            return ["id" => $id];
        });
    }

    public static function create($passengerId, $tripId, $seatCount, $seatNumbers, $amount) {
        query(
            "INSERT INTO bookings (passenger_id, trip_id, seats, seat_numbers, amount) VALUES (?, ?, ?, ?, ?)",
            [$passengerId, $tripId, $seatCount, $seatNumbers, $amount]
        );
        return Database::lastInsertId();
    }

    public static function setStatus($id, $status) {
        query("UPDATE bookings SET status = ? WHERE id = ?", [$status, $id]);
    }

    public static function confirmIfPending($id) {
        query("UPDATE bookings SET status = 'Confirmed' WHERE id = ? AND status = 'Pending'", [$id]);
    }

    // Cancel every open booking on a trip. Returns how many were cancelled.
    public static function cancelForTrip($tripId) {
        return query(
            "UPDATE bookings SET status = 'Cancelled' WHERE trip_id = ? AND status <> 'Cancelled'",
            [$tripId]
        )->rowCount();
    }

    public static function count($where = "") {
        $sql = "SELECT COUNT(*) FROM bookings" . ($where ? " WHERE $where" : "");
        return (int) query($sql)->fetchColumn();
    }

    public static function countPaid() {
        return (int) query(
            "SELECT COUNT(*) FROM bookings JOIN payments ON payments.booking_id = bookings.id
             WHERE bookings.status <> 'Cancelled' AND payments.status = 'Paid'"
        )->fetchColumn();
    }

    public static function isTripCancelled($bookingId) {
        return (bool) query(
            "SELECT trips.status = 'Cancelled' FROM bookings JOIN trips ON trips.id = bookings.trip_id WHERE bookings.id = ?",
            [$bookingId]
        )->fetchColumn();
    }
}
