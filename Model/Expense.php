<?php
class Expense {
    public static function create($type, $amount, $vehicleId, $description, $spentOn, $addedBy) {
        query(
            "INSERT INTO expenses (type, amount, vehicle_id, description, spent_on, added_by) VALUES (?, ?, ?, ?, ?, ?)",
            [$type, $amount, $vehicleId, $description, $spentOn, $addedBy]
        );
    }

    public static function forMonth($month, $type = "") {
        $params = [$month];
        $sql = "SELECT expenses.*, vehicles.number AS vehicle, users.name AS added_by_name
                FROM expenses
                LEFT JOIN vehicles ON vehicles.id = expenses.vehicle_id
                JOIN users ON users.id = expenses.added_by
                WHERE DATE_FORMAT(expenses.spent_on, '%Y-%m') = ?";
        if ($type !== "") {
            $sql .= " AND expenses.type = ?";
            $params[] = $type;
        }
        return query("$sql ORDER BY expenses.spent_on DESC, expenses.id DESC", $params)->fetchAll();
    }

    public static function totalsByTypeForMonth($month) {
        return query(
            "SELECT type, SUM(amount) AS total FROM expenses WHERE DATE_FORMAT(spent_on, '%Y-%m') = ? GROUP BY type",
            [$month]
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public static function countAddedBy($userId) {
        return (int) query("SELECT COUNT(*) FROM expenses WHERE added_by = ?", [$userId])->fetchColumn();
    }
}
