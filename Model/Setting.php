<?php
class Setting {
    public static function get() {
        return query("SELECT * FROM settings WHERE id = 1")->fetch();
    }

    public static function update($company, $phone, $cancelHours, $maxSeats, $cancelFee) {
        query(
            "UPDATE settings SET company_name = ?, support_phone = ?, cancel_hours = ?, max_seats = ?, cancel_fee = ? WHERE id = 1",
            [$company, $phone, $cancelHours, $maxSeats, $cancelFee]
        );
    }
}
