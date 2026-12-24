<?php
class Route {
    private $from;
    private $to;
    private $fare;

    public function __construct($from, $to, $fare) {
        $this->from = $from;
        $this->to = $to;
        $this->fare = $fare;
    }

    public function getFrom() { return $this->from; }
    public function getTo() { return $this->to; }
    public function getFare() { return $this->fare; }

    public static function all() {
        $result = query("SELECT * FROM routes ORDER BY from_place, to_place");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function options() {
        $result = query("SELECT id, CONCAT(from_place, ' → ', to_place) AS name FROM routes ORDER BY name");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function places() {
        $result = query(
            "SELECT from_place AS place FROM routes UNION SELECT to_place FROM routes ORDER BY place"
        );

        $places = [];
        while ($row = $result->fetch_assoc()) {
            $places[] = $row["place"];
        }
        return $places;
    }

    public static function find($id) {
        $result = query("SELECT * FROM routes WHERE id = ?", [$id]);
        return $result->fetch_assoc();
    }

    public static function create($route) {
        query("INSERT INTO routes (from_place, to_place, fare) VALUES (?, ?, ?)", [$route->getFrom(), $route->getTo(), $route->getFare()]);
    }

    public static function updateFare($id, $fare) {
        query("UPDATE routes SET fare = ? WHERE id = ?", [$fare, $id]);
    }

    public static function allWithSeatsSold() {
        $result = query(
            "SELECT routes.*,
                    COALESCE((SELECT SUM(bookings.seats) FROM bookings
                              JOIN trips ON trips.id = bookings.trip_id
                              WHERE trips.route_id = routes.id AND bookings.status <> 'Cancelled'), 0) AS seats_sold
             FROM routes ORDER BY from_place, to_place"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
