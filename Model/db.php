<?php
$conn = new mysqli("localhost", "root", "", "bahon");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

function query($sql, $params = []) {
    global $conn;

    $stmt = $conn->prepare($sql);

    if (count($params) > 0) {
        $types = str_repeat("s", count($params));
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    if ($result === false) {
        return $stmt->affected_rows;
    }
    return $result;
}
