<?php
/**
 * Database connection wrapper (PDO).
 * XAMPP default: host "localhost", db "bahon", user "root", empty password.
 */
class Database {
    private static $pdo = null;

    public static function connect() {
        if (self::$pdo === null) {
            $host = "localhost";
            $name = "bahon";
            $user = "root";
            $pass = "";

            self::$pdo = new PDO(
                "mysql:host=$host;dbname=$name;charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        }

        return self::$pdo;
    }

    public static function query($sql, $params = []) {
        $statement = self::connect()->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    public static function lastInsertId() {
        return self::connect()->lastInsertId();
    }

    // Run $work as one transaction: all of its queries are saved together, or none
    // are if it throws. Returns whatever $work returns.
    // Don't redirect (exit) inside $work; return a result and redirect afterwards.
    public static function transaction(callable $work) {
        $pdo = self::connect();
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }
}

// Convenience wrapper kept for simplicity across models.
function query($sql, $params = []) {
    return Database::query($sql, $params);
}
