<?php
class Route {
    public static function all() {
        return query("SELECT * FROM routes ORDER BY from_place, to_place")->fetchAll();
    }

    public static function options() {
        return query("SELECT id, CONCAT(from_place, ' → ', to_place) AS name FROM routes ORDER BY name")->fetchAll();
    }

    public static function places() {
        return query(
            "SELECT from_place AS place FROM routes UNION SELECT to_place FROM routes ORDER BY place"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function find($id) {
        return query("SELECT * FROM routes WHERE id = ?", [$id])->fetch();
    }

    public static function create($from, $to, $fare) {
        query("INSERT INTO routes (from_place, to_place, fare) VALUES (?, ?, ?)", [$from, $to, $fare]);
    }

    public static function updateFare($id, $fare) {
        query("UPDATE routes SET fare = ? WHERE id = ?", [$fare, $id]);
    }

    public static function allWithSeatsSold() {
        return query(
            "SELECT routes.*,
                    COALESCE((SELECT SUM(bookings.seats) FROM bookings
                              JOIN trips ON trips.id = bookings.trip_id
                              WHERE trips.route_id = routes.id AND bookings.status <> 'Cancelled'), 0) AS seats_sold
             FROM routes ORDER BY from_place, to_place"
        )->fetchAll();
    }
}
