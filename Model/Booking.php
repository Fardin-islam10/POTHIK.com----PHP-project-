<?php
class Booking {
    private $passengerId;
    private $tripId;
    private $seatCount;
    private $seatNumbers;
    private $amount;

    public function __construct($passengerId, $tripId, $seatCount, $seatNumbers, $amount) {
        $this->passengerId = $passengerId;
        $this->tripId = $tripId;
        $this->seatCount = $seatCount;
        $this->seatNumbers = $seatNumbers;
        $this->amount = $amount;
    }

    public function getPassengerId() { return $this->passengerId; }
    public function getTripId() { return $this->tripId; }
    public function getSeatCount() { return $this->seatCount; }
    public function getSeatNumbers() { return $this->seatNumbers; }
    public function getAmount() { return $this->amount; }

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
            $result = query("$sql WHERE bookings.status = ? ORDER BY bookings.id DESC", [$status]);
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        $result = query("$sql ORDER BY bookings.id DESC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function forPassenger($passengerId, $order = "DESC") {
        $dir = "DESC";
        if ($order === "ASC") {
            $dir = "ASC";
        }
        $result = query(self::baseSql() . " WHERE bookings.passenger_id = ? ORDER BY trips.departure $dir", [$passengerId]);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function findForPassenger($id, $passengerId) {
        $result = query(self::baseSql() . " WHERE bookings.id = ? AND bookings.passenger_id = ?", [$id, $passengerId]);
        return $result->fetch_assoc();
    }

    public static function passengersForTrip($tripId) {
        $result = query(
            "SELECT bookings.id, bookings.seats, bookings.seat_numbers, bookings.amount, bookings.status,
                    users.name, users.phone,
                    (SELECT status FROM payments WHERE payments.booking_id = bookings.id
                     ORDER BY payments.id DESC LIMIT 1) AS payment_status
             FROM bookings
             JOIN users ON users.id = bookings.passenger_id
             WHERE bookings.trip_id = ? AND bookings.status <> 'Cancelled'
             ORDER BY bookings.seat_numbers",
            [$tripId]
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function takenSeats($tripId) {
        $taken = [];
        $result = query(
            "SELECT seat_numbers FROM bookings WHERE trip_id = ? AND status <> 'Cancelled'",
            [$tripId]
        );

        while ($row = $result->fetch_assoc()) {
            foreach (explode(",", $row["seat_numbers"]) as $seat) {
                $taken[] = trim($seat);
            }
        }
        return $taken;
    }

    public static function createIfSeatsFree($passengerId, $tripId, $seats, $fare) {
        global $conn;
        $conn->begin_transaction();

        $result = query(
            "SELECT status = 'Scheduled' AND departure > NOW() FROM trips WHERE id = ? FOR UPDATE",
            [$tripId]
        );
        $open = $result->fetch_column();

        $clash = array_values(array_intersect($seats, self::takenSeats($tripId)));

        $error = "";
        if (!$open) {
            $error = "That trip can't be booked any more.";
        } elseif (count($clash) == 1) {
            $error = "Seat {$clash[0]} was just taken. Please pick another one.";
        } elseif (count($clash) > 1) {
            $error = "Seats " . implode(", ", $clash) . " were just taken. Please pick other ones.";
        }

        if ($error !== "") {
            $conn->rollback();
            return ["error" => $error];
        }

        $booking = new Booking($passengerId, $tripId, count($seats), implode(", ", $seats), $fare * count($seats));
        $id = self::create($booking);

        $conn->commit();
        return ["id" => $id];
    }

    public static function create($booking) {
        query(
            "INSERT INTO bookings (passenger_id, trip_id, seats, seat_numbers, amount) VALUES (?, ?, ?, ?, ?)",
            [$booking->getPassengerId(), $booking->getTripId(), $booking->getSeatCount(), $booking->getSeatNumbers(), $booking->getAmount()]
        );

        $result = query("SELECT LAST_INSERT_ID()");
        return $result->fetch_column();
    }

    public static function setStatus($id, $status) {
        query("UPDATE bookings SET status = ? WHERE id = ?", [$status, $id]);
    }

    public static function confirmIfPending($id) {
        query("UPDATE bookings SET status = 'Confirmed' WHERE id = ? AND status = 'Pending'", [$id]);
    }

    public static function cancelForTrip($tripId) {
        $changed = query(
            "UPDATE bookings SET status = 'Cancelled' WHERE trip_id = ? AND status <> 'Cancelled'",
            [$tripId]
        );
        return $changed;
    }

    public static function count($where = "") {
        $sql = "SELECT COUNT(*) FROM bookings";
        if ($where !== "") {
            $sql .= " WHERE $where";
        }
        $result = query($sql);
        return (int) $result->fetch_column();
    }

    public static function countPaid() {
        $result = query(
            "SELECT COUNT(*) FROM bookings JOIN payments ON payments.booking_id = bookings.id
             WHERE bookings.status <> 'Cancelled' AND payments.status = 'Paid'"
        );
        return (int) $result->fetch_column();
    }

    public static function isTripCancelled($bookingId) {
        $result = query(
            "SELECT trips.status = 'Cancelled' FROM bookings JOIN trips ON trips.id = bookings.trip_id WHERE bookings.id = ?",
            [$bookingId]
        );
        return (bool) $result->fetch_column();
    }
}
