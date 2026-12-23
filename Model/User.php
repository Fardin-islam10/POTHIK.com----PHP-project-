<?php
class User {
    public static function findByEmail($email) {
        return query("SELECT * FROM users WHERE email = ?", [$email])->fetch();
    }

    public static function find($id) {
        return query("SELECT * FROM users WHERE id = ?", [$id])->fetch();
    }

    public static function emailExists($email) {
        return (bool) query("SELECT id FROM users WHERE email = ?", [$email])->fetch();
    }

    public static function create($name, $email, $passwordHash, $role, $phone = null, $license = null, $status = "Active") {
        query(
            "INSERT INTO users (name, email, password, role, phone, license_no, status) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$name, $email, $passwordHash, $role, $phone, $license, $status]
        );
    }

    public static function createStaff($name, $email, $passwordHash, $role) {
        query(
            "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)",
            [$name, $email, $passwordHash, $role]
        );
    }

    public static function updateProfile($id, $name, $phone) {
        query("UPDATE users SET name = ?, phone = ? WHERE id = ?", [$name, $phone, $id]);
    }

    public static function passwordHash($id) {
        return query("SELECT password FROM users WHERE id = ?", [$id])->fetchColumn();
    }

    public static function updatePassword($id, $passwordHash) {
        query("UPDATE users SET password = ? WHERE id = ?", [$passwordHash, $id]);
    }

    public static function nonDrivers($role = "") {
        if ($role !== "") {
            return query("SELECT * FROM users WHERE role = ? ORDER BY name", [$role])->fetchAll();
        }
        return query("SELECT * FROM users WHERE role <> 'Driver' ORDER BY role, name")->fetchAll();
    }

    public static function drivers($status = "") {
        $order = "ORDER BY FIELD(status, 'Pending', 'Active', 'Blocked'), name";
        if ($status !== "") {
            return query("SELECT * FROM users WHERE role = 'Driver' AND status = ? $order", [$status])->fetchAll();
        }
        return query("SELECT * FROM users WHERE role = 'Driver' $order")->fetchAll();
    }

    public static function activeDrivers() {
        return query("SELECT id, name FROM users WHERE role = 'Driver' AND status = 'Active' ORDER BY name")->fetchAll();
    }

    public static function count($where = "", $params = []) {
        $sql = "SELECT COUNT(*) FROM users" . ($where ? " WHERE $where" : "");
        return (int) query($sql, $params)->fetchColumn();
    }
}
