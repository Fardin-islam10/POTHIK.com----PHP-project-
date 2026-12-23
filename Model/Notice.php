<?php
class Notice {
    public static function all() {
        return query("SELECT * FROM notices ORDER BY created_at DESC")->fetchAll();
    }

    public static function forAudience($audience, $limit = 5) {
        return query(
            "SELECT * FROM notices WHERE audience IN ('Everyone', ?) ORDER BY created_at DESC LIMIT " . (int) $limit,
            [$audience]
        )->fetchAll();
    }

    public static function create($title, $audience, $message) {
        query("INSERT INTO notices (title, audience, message) VALUES (?, ?, ?)", [$title, $audience, $message]);
    }
}
