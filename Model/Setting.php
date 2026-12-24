<?php
class Setting {
    private $company;
    private $phone;
    private $cancelHours;
    private $maxSeats;
    private $cancelFee;

    public function __construct($company, $phone, $cancelHours, $maxSeats, $cancelFee) {
        $this->company = $company;
        $this->phone = $phone;
        $this->cancelHours = $cancelHours;
        $this->maxSeats = $maxSeats;
        $this->cancelFee = $cancelFee;
    }

    public function getCompany() { return $this->company; }
    public function getPhone() { return $this->phone; }
    public function getCancelHours() { return $this->cancelHours; }
    public function getMaxSeats() { return $this->maxSeats; }
    public function getCancelFee() { return $this->cancelFee; }

    public static function get() {
        $result = query("SELECT * FROM settings WHERE id = 1");
        return $result->fetch_assoc();
    }

    public static function update($setting) {
        query(
            "UPDATE settings SET company_name = ?, support_phone = ?, cancel_hours = ?, max_seats = ?, cancel_fee = ? WHERE id = 1",
            [$setting->getCompany(), $setting->getPhone(), $setting->getCancelHours(), $setting->getMaxSeats(), $setting->getCancelFee()]
        );
    }
}
