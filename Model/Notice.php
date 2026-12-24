<?php
class Notice {
    private $title;
    private $audience;
    private $message;

    public function __construct($title, $audience, $message) {
        $this->title = $title;
        $this->audience = $audience;
        $this->message = $message;
    }

    public function getTitle() { return $this->title; }
    public function getAudience() { return $this->audience; }
    public function getMessage() { return $this->message; }

    public static function all() {
        $result = query("SELECT * FROM notices ORDER BY created_at DESC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function forAudience($audience, $limit = 5) {
        $result = query(
            "SELECT * FROM notices WHERE audience IN ('Everyone', ?) ORDER BY created_at DESC LIMIT " . (int) $limit,
            [$audience]
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public static function create($notice) {
        query("INSERT INTO notices (title, audience, message) VALUES (?, ?, ?)", [$notice->getTitle(), $notice->getAudience(), $notice->getMessage()]);
    }
}
