<?php
class Complaint {
    public static function create($userId, $subject) {
        query("INSERT INTO complaints (user_id, subject) VALUES (?, ?)", [$userId, $subject]);
    }

    public static function adminList($status = "") {
        $sql = "SELECT complaints.id, complaints.subject, complaints.status, complaints.created_at,
                       users.name AS sender, users.role
                FROM complaints
                JOIN users ON users.id = complaints.user_id";
        $order = "ORDER BY FIELD(complaints.status, 'Open', 'Resolved'), complaints.created_at DESC";

        if ($status !== "") {
            return query("$sql WHERE complaints.status = ? $order", [$status])->fetchAll();
        }
        return query("$sql $order")->fetchAll();
    }

    public static function forUser($userId) {
        return query(
            "SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC",
            [$userId]
        )->fetchAll();
    }

    public static function countOpen() {
        return (int) query("SELECT COUNT(*) FROM complaints WHERE status = 'Open'")->fetchColumn();
    }

    public static function countOpenForVehicle($userId, $vehicleNumber) {
        return (int) query(
            "SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status = 'Open' AND subject LIKE ?",
            [$userId, "%" . $vehicleNumber . "%"]
        )->fetchColumn();
    }
}
