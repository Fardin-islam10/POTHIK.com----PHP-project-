<?php
class User {
    private $name;
    private $email;
    private $phone;
    private $role;
    private $license;

    public function __construct($name, $email, $phone, $role, $license) {
        $this->name = $name;
        $this->email = $email;
        $this->phone = $phone;
        $this->role = $role;
        $this->license = $license;
    }

    public function getName() { return $this->name; }
    public function getEmail() { return $this->email; }
    public function getPhone() { return $this->phone; }
    public function getRole() { return $this->role; }
    public function getLicense() { return $this->license; }

    public static function findByEmail($email) {
        $result = query("SELECT * FROM users WHERE email = ?", [$email]);
        return $result->fetch_assoc();
    }

    public static function find($id) {
        $result = query("SELECT * FROM users WHERE id = ?", [$id]);
        return $result->fetch_assoc();
    }

    public static function emailExists($email) {
        $result = query("SELECT id FROM users WHERE email = ?", [$email]);
        return (bool) $result->fetch_assoc();
    }

    public static function create($user, $passwordHash, $status) {
        query(
            "INSERT INTO users (name, email, password, role, phone, license_no, status) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$user->getName(), $user->getEmail(), $passwordHash, $user->getRole(), $user->getPhone(), $user->getLicense(), $status]
        );
    }

    public static function updateProfile($id, $name, $phone) {
        query("UPDATE users SET name = ?, phone = ? WHERE id = ?", [$name, $phone, $id]);
    }

    public static function passwordHash($id) {
        $result = query("SELECT password FROM users WHERE id = ?", [$id]);
        return $result->fetch_column();
    }

    public static function updatePassword($id, $passwordHash) {
        query("UPDATE users SET password = ? WHERE id = ?", [$passwordHash, $id]);
    }

    public static function nonDrivers($role = "") {
        if ($role !== "") {
            $result = query("SELECT * FROM users WHERE role = ? ORDER BY name", [$role]);
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        $result = query("SELECT * FROM users WHERE role <> 'Driver' ORDER BY role, name");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function drivers($status = "") {
        $order = "ORDER BY FIELD(status, 'Pending', 'Active', 'Blocked'), name";
        if ($status !== "") {
            $result = query("SELECT * FROM users WHERE role = 'Driver' AND status = ? $order", [$status]);
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        $result = query("SELECT * FROM users WHERE role = 'Driver' $order");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function activeDrivers() {
        $result = query("SELECT id, name FROM users WHERE role = 'Driver' AND status = 'Active' ORDER BY name");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function count($where = "", $params = []) {
        $sql = "SELECT COUNT(*) FROM users";
        if ($where !== "") {
            $sql .= " WHERE $where";
        }
        $result = query($sql, $params);
        return (int) $result->fetch_column();
    }
}
