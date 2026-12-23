<?php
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

function query($sql, $params = []) {
    return Database::query($sql, $params);
}
