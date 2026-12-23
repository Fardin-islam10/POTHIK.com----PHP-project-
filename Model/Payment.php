<?php
class Payment {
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
        return query("SELECT * FROM payments WHERE id = ?", [$id])->fetch();
    }

    public static function findRefundable($id) {
        return query(
            "SELECT payments.* FROM payments JOIN bookings ON bookings.id = payments.booking_id
             WHERE payments.id = ? AND payments.status = 'Paid' AND bookings.status = 'Cancelled'",
            [$id]
        )->fetch();
    }

    public static function transactionUsed($trx) {
        return (bool) query(
            "SELECT id FROM payments WHERE transaction_id = ? AND status <> 'Rejected'",
            [$trx]
        )->fetch();
    }

    public static function create($bookingId, $amount, $method, $transactionId) {
        query(
            "INSERT INTO payments (booking_id, amount, method, transaction_id) VALUES (?, ?, ?, ?)",
            [$bookingId, $amount, $method, $transactionId]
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
            return query(self::baseSql() . " WHERE payments.status = ? $order", [$status])->fetchAll();
        }
        return query(self::baseSql() . " $order")->fetchAll();
    }

    public static function recent($limit = 6) {
        return query(self::baseSql() . " ORDER BY payments.created_at DESC LIMIT " . (int) $limit)->fetchAll();
    }

    public static function refundsDue() {
        return query(
            self::baseSql() . " WHERE payments.status = 'Paid' AND bookings.status = 'Cancelled' ORDER BY payments.created_at"
        )->fetchAll();
    }

    public static function refundsDone($limit = 20) {
        return query(
            self::baseSql() . " WHERE payments.status = 'Refunded' ORDER BY payments.refunded_at DESC LIMIT " . (int) $limit
        )->fetchAll();
    }

    public static function countCheckedBy($userId) {
        return (int) query("SELECT COUNT(*) FROM payments WHERE checked_by = ?", [$userId])->fetchColumn();
    }

    public static function revenueTotal() {
        return (float) query(
            "SELECT COALESCE(SUM(CASE WHEN status = 'Paid' THEN amount WHEN status = 'Refunded' THEN refund_fee END), 0) FROM payments"
        )->fetchColumn();
    }

    public static function countByStatus($status) {
        return (int) query("SELECT COUNT(*) FROM payments WHERE status = ?", [$status])->fetchColumn();
    }
}
