<?php
class Payment {
    private $bookingId;
    private $amount;
    private $method;
    private $transactionId;

    public function __construct($bookingId, $amount, $method, $transactionId) {
        $this->bookingId = $bookingId;
        $this->amount = $amount;
        $this->method = $method;
        $this->transactionId = $transactionId;
    }

    public function getBookingId() { return $this->bookingId; }
    public function getAmount() { return $this->amount; }
    public function getMethod() { return $this->method; }
    public function getTransactionId() { return $this->transactionId; }

    public static function baseSql() {
        return "SELECT payments.*,
                       bookings.status AS booking_status,
                       bookings.seat_numbers,
                       passenger.name AS passenger,
                       passenger.phone,
                       CONCAT(routes.from_place, ' → ', routes.to_place) AS route,
                       trips.departure,
                       trips.status AS trip_status,
                       checker.name AS checker,
                       (SELECT COUNT(*) FROM payments AS other
                        WHERE other.transaction_id = payments.transaction_id
                        AND other.id <> payments.id) AS same_trx
                FROM payments
                JOIN bookings ON bookings.id = payments.booking_id
                JOIN users AS passenger ON passenger.id = bookings.passenger_id
                JOIN trips    ON trips.id = bookings.trip_id
                JOIN routes   ON routes.id = trips.route_id
                LEFT JOIN users AS checker ON checker.id = payments.checked_by";
    }

    public static function find($id) {
        $result = query("SELECT * FROM payments WHERE id = ?", [$id]);
        return $result->fetch_assoc();
    }

    public static function findRefundable($id) {
        $result = query(
            "SELECT payments.* FROM payments JOIN bookings ON bookings.id = payments.booking_id
             WHERE payments.id = ? AND payments.status = 'Paid' AND bookings.status = 'Cancelled'",
            [$id]
        );
        return $result->fetch_assoc();
    }

    public static function transactionUsed($trx) {
        $result = query(
            "SELECT id FROM payments WHERE transaction_id = ? AND status <> 'Rejected'",
            [$trx]
        );
        return (bool) $result->fetch_assoc();
    }

    public static function create($payment) {
        query(
            "INSERT INTO payments (booking_id, amount, method, transaction_id) VALUES (?, ?, ?, ?)",
            [$payment->getBookingId(), $payment->getAmount(), $payment->getMethod(), $payment->getTransactionId()]
        );
    }

    public static function markChecked($id, $status, $checkerId) {
        query(
            "UPDATE payments SET status = ?, checked_by = ?, checked_at = NOW() WHERE id = ?",
            [$status, $checkerId, $id]
        );
    }

    public static function markRefunded($id, $fee, $checkerId) {
        query(
            "UPDATE payments SET status = 'Refunded', refund_fee = ?, refunded_at = NOW(), checked_by = ? WHERE id = ?",
            [$fee, $checkerId, $id]
        );
    }

    public static function listByStatus($status = "") {
        $order = "ORDER BY payments.status = 'Pending' DESC,
                  CASE WHEN payments.status = 'Pending' THEN payments.created_at END ASC,
                  payments.created_at DESC";

        if ($status !== "") {
            $result = query(self::baseSql() . " WHERE payments.status = ? $order", [$status]);
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        $result = query(self::baseSql() . " $order");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function recent($limit = 6) {
        $result = query(self::baseSql() . " ORDER BY payments.created_at DESC LIMIT " . (int) $limit);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function refundsDue() {
        $result = query(
            self::baseSql() . " WHERE payments.status = 'Paid' AND bookings.status = 'Cancelled' ORDER BY payments.created_at"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function refundsDone($limit = 20) {
        $result = query(
            self::baseSql() . " WHERE payments.status = 'Refunded' ORDER BY payments.refunded_at DESC LIMIT " . (int) $limit
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function countCheckedBy($userId) {
        $result = query("SELECT COUNT(*) FROM payments WHERE checked_by = ?", [$userId]);
        return (int) $result->fetch_column();
    }

    public static function revenueTotal() {
        $result = query(
            "SELECT COALESCE(SUM(CASE WHEN status = 'Paid' THEN amount WHEN status = 'Refunded' THEN refund_fee END), 0) FROM payments"
        );
        return (float) $result->fetch_column();
    }

    public static function countByStatus($status) {
        $result = query("SELECT COUNT(*) FROM payments WHERE status = ?", [$status]);
        return (int) $result->fetch_column();
    }
}
