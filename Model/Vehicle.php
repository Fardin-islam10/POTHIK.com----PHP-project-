<?php
class Vehicle {
    private $number;
    private $type;
    private $seats;

    public function __construct($number, $type, $seats) {
        $this->number = $number;
        $this->type = $type;
        $this->seats = $seats;
    }

    public function getNumber() { return $this->number; }
    public function getType() { return $this->type; }
    public function getSeats() { return $this->seats; }

    public static function all() {
        $result = query("SELECT * FROM vehicles ORDER BY number");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function allIdsAndNumbers() {
        $result = query("SELECT id, number FROM vehicles ORDER BY number");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function active() {
        $result = query("SELECT id, number FROM vehicles WHERE status = 'Active' ORDER BY number");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function find($id) {
        $result = query("SELECT * FROM vehicles WHERE id = ?", [$id]);
        return $result->fetch_assoc();
    }

    public static function numberExists($number) {
        $result = query("SELECT id FROM vehicles WHERE number = ?", [$number]);
        return (bool) $result->fetch_assoc();
    }

    public static function create($vehicle) {
        query("INSERT INTO vehicles (number, type, seats) VALUES (?, ?, ?)", [$vehicle->getNumber(), $vehicle->getType(), $vehicle->getSeats()]);
    }

    public static function count($where = "") {
        $sql = "SELECT COUNT(*) FROM vehicles";
        if ($where !== "") {
            $sql .= " WHERE $where";
        }
        $result = query($sql);
        return (int) $result->fetch_column();
    }

    public static function forDriverActiveTrips($driverId) {
        $result = query(
            "SELECT DISTINCT vehicles.id, vehicles.number FROM trips
             JOIN vehicles ON vehicles.id = trips.vehicle_id
             WHERE trips.driver_id = ? AND trips.status IN ('InProgress', 'Scheduled')
             ORDER BY vehicles.number",
            [$driverId]
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
