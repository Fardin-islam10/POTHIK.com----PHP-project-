<?php
class Expense {
    private $type;
    private $amount;
    private $vehicleId;
    private $description;
    private $spentOn;
    private $addedBy;

    public function __construct($type, $amount, $vehicleId, $description, $spentOn, $addedBy) {
        $this->type = $type;
        $this->amount = $amount;
        $this->vehicleId = $vehicleId;
        $this->description = $description;
        $this->spentOn = $spentOn;
        $this->addedBy = $addedBy;
    }

    public function getType() { return $this->type; }
    public function getAmount() { return $this->amount; }
    public function getVehicleId() { return $this->vehicleId; }
    public function getDescription() { return $this->description; }
    public function getSpentOn() { return $this->spentOn; }
    public function getAddedBy() { return $this->addedBy; }

    public static function create($expense) {
        query(
            "INSERT INTO expenses (type, amount, vehicle_id, description, spent_on, added_by) VALUES (?, ?, ?, ?, ?, ?)",
            [$expense->getType(), $expense->getAmount(), $expense->getVehicleId(), $expense->getDescription(), $expense->getSpentOn(), $expense->getAddedBy()]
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
        $result = query("$sql ORDER BY expenses.spent_on DESC, expenses.id DESC", $params);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function totalsByTypeForMonth($month) {
        $result = query(
            "SELECT type, SUM(amount) AS total FROM expenses WHERE DATE_FORMAT(spent_on, '%Y-%m') = ? GROUP BY type",
            [$month]
        );

        $totals = [];
        while ($row = $result->fetch_assoc()) {
            $totals[$row["type"]] = $row["total"];
        }
        return $totals;
    }

    public static function countAddedBy($userId) {
        $result = query("SELECT COUNT(*) FROM expenses WHERE added_by = ?", [$userId]);
        return (int) $result->fetch_column();
    }
}
