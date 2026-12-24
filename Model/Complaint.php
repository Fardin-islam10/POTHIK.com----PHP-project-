<?php
class Complaint {
    private $userId;
    private $subject;

    public function __construct($userId, $subject) {
        $this->userId = $userId;
        $this->subject = $subject;
    }

    public function getUserId() { return $this->userId; }
    public function getSubject() { return $this->subject; }

    public static function create($complaint) {
        query("INSERT INTO complaints (user_id, subject) VALUES (?, ?)", [$complaint->getUserId(), $complaint->getSubject()]);
    }

    public static function adminList($status = "") {
        $sql = "SELECT complaints.id, complaints.subject, complaints.status, complaints.created_at,
                       users.name AS sender, users.role
                FROM complaints
                JOIN users ON users.id = complaints.user_id";
        $order = "ORDER BY FIELD(complaints.status, 'Open', 'Resolved'), complaints.created_at DESC";

        if ($status !== "") {
            $result = query("$sql WHERE complaints.status = ? $order", [$status]);
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        $result = query("$sql $order");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function forUser($userId) {
        $result = query(
            "SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC",
            [$userId]
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function countOpen() {
        $result = query("SELECT COUNT(*) FROM complaints WHERE status = 'Open'");
        return (int) $result->fetch_column();
    }

    public static function countOpenForVehicle($userId, $vehicleNumber) {
        $result = query(
            "SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status = 'Open' AND subject LIKE ?",
            [$userId, "%" . $vehicleNumber . "%"]
        );
        return (int) $result->fetch_column();
    }
}
