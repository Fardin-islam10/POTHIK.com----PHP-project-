<?php
class AuthController extends Controller {
    private $homePages = [
        "Admin"     => "admin/dashboard",
        "Accounts"  => "accounts/dashboard",
        "Driver"    => "driver/dashboard",
        "Passenger" => "passengers/dashboard",
    ];

    public function login() {
        $message = take_message();
        $email = "";

        if ($this->isPost()) {
            $email = strtolower(post("email"));
            $password = $_POST["password"] ?? "";

            $user = User::findByEmail($email);

            if ($email == "" || $password == "") {
                $message = "Please fill in all fields.";
            } elseif (!$user || !password_verify($password, $user["password"])) {
                $message = "Wrong email or password.";
            } elseif ($user["status"] == "Blocked") {
                $message = "Account is blocked.";
            } elseif ($user["status"] == "Pending") {
                $message = "Waiting for admin approval.";
            } else {
                session_regenerate_id(true);
                $_SESSION["user"] = [
                    "id"    => $user["id"],
                    "name"  => $user["name"],
                    "email" => $user["email"],
                    "role"  => $user["role"],
                ];
                $this->redirectTo($this->homePages[$user["role"]]);
            }
        }

        $this->renderStandalone("auth_login", [
            "message" => $message,
            "email"   => $email,
        ]);
    }

    public function register() {
        $message = "";
        $name = "";
        $email = "";
        $phone = "";
        $license = "";
        $role = "Passenger";

        if ($this->isPost()) {
            $name = post("name");
            $email = strtolower(post("email"));
            $phone = post("phone");
            $license = post("license");
            $role = post("role");
            $password = $_POST["password"] ?? "";
            $confirm = $_POST["confirm"] ?? "";

            if ($name == "" || $email == "" || $phone == "" || $password == "") {
                $message = "Please fill in all fields.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $message = "Please enter a valid email.";
            } elseif (!preg_match('/^01[0-9]{9}$/', str_replace("-", "", $phone))) {
                $message = "Phone must be 11 digits and start with 01.";
            } elseif ($role != "Passenger" && $role != "Driver") {
                $message = "Please choose Passenger or Driver.";
            } elseif ($role == "Driver" && $license == "") {
                $message = "Drivers must enter a license number.";
            } elseif (strlen($password) < 6) {
                $message = "Password must be at least 6 characters.";
            } elseif ($password != $confirm) {
                $message = "Passwords do not match.";
            } elseif (User::emailExists($email)) {
                $message = "An account with this email already exists.";
            } else {
                $status = $role == "Driver" ? "Pending" : "Active";
                User::create(
                    $name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    $role,
                    $phone,
                    $role == "Driver" ? $license : null,
                    $status
                );

                if ($role == "Driver") {
                    $this->redirectTo("auth/login", "Account created. An admin must approve it before you can log in.");
                }
                $this->redirectTo("auth/login", "Account created. You can log in now.");
            }
        }

        $this->renderStandalone("auth_register", [
            "message" => $message,
            "name"    => $name,
            "email"   => $email,
            "phone"   => $phone,
            "license" => $license,
            "role"    => $role,
        ]);
    }

    // Ajax: the register page asks if an email is taken. Replies with JSON.
    public function checkEmail() {
        $email = strtolower(trim($_GET["email"] ?? ""));

        header("Content-Type: application/json");
        echo json_encode(["taken" => User::emailExists($email)]);
    }

    public function logout() {
        unset($_SESSION["user"]);
        session_regenerate_id(true);
        $this->redirectTo("auth/login", "You are logged out.");
    }
}
