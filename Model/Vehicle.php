<?php
class Vehicle {
    public static function all() {
        return query("SELECT * FROM vehicles ORDER BY number")->fetchAll();
    }

    public static function allIdsAndNumbers() {
        return query("SELECT id, number FROM vehicles ORDER BY number")->fetchAll();
    }

    public static function active() {
        return query("SELECT id, number FROM vehicles WHERE status = 'Active' ORDER BY number")->fetchAll();
    }

    public static function find($id) {
        return query("SELECT * FROM vehicles WHERE id = ?", [$id])->fetch();
    }

    public static function numberExists($number) {
        return (bool) query("SELECT id FROM vehicles WHERE number = ?", [$number])->fetch();
    }

    public static function create($number, $type, $seats) {
        query("INSERT INTO vehicles (number, type, seats) VALUES (?, ?, ?)", [$number, $type, $seats]);
    }

    public static function count($where = "") {
        $sql = "SELECT COUNT(*) FROM vehicles" . ($where ? " WHERE $where" : "");
        return (int) query($sql)->fetchColumn();
    }

    public static function forDriverActiveTrips($driverId) {
        return query(
            "SELECT DISTINCT vehicles.id, vehicles.number FROM trips
             JOIN vehicles ON vehicles.id = trips.vehicle_id
             WHERE trips.driver_id = ? AND trips.status IN ('InProgress', 'Scheduled')
             ORDER BY vehicles.number",
            [$driverId]
        )->fetchAll();
    }
}
