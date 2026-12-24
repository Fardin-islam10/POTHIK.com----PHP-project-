<?php
class AuthController extends Controller {
    public function login() {
        $message = take_message();
        $email = "";
        $errors = [];

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $email    = strtolower(trim($_POST["email"] ?? ""));
            $password = $_POST["password"] ?? "";

            $user = User::findByEmail($email);

            if ($email === "" || $password === "") {
                $errors[] = "Please fill in all fields.";
            } elseif (!$user || !password_verify($password, $user["password"])) {
                $errors[] = "Wrong email or password.";
            } elseif ($user["status"] == "Blocked") {
                $errors[] = "Account is blocked.";
            } elseif ($user["status"] == "Pending") {
                $errors[] = "Waiting for admin approval.";
            }

            if (empty($errors)) {
                session_regenerate_id(true);
                $_SESSION["user"] = [
                    "id"    => $user["id"],
                    "name"  => $user["name"],
                    "email" => $user["email"],
                    "role"  => $user["role"],
                ];

                if ($user["role"] == "Admin") {
                    $this->redirectTo("admin/dashboard");
                } elseif ($user["role"] == "Accounts") {
                    $this->redirectTo("accounts/dashboard");
                } elseif ($user["role"] == "Driver") {
                    $this->redirectTo("driver/dashboard");
                } else {
                    $this->redirectTo("passengers/dashboard");
                }
            }

            $message = implode(" ", $errors);
        }

        $this->renderStandalone("auth_login", [
            "message" => $message,
            "email"   => $email,
        ]);
    }

    public function register() {
        $name = "";
        $email = "";
        $phone = "";
        $license = "";
        $role = "Passenger";
        $errors = [];

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $name     = trim($_POST["name"] ?? "");
            $email    = strtolower(trim($_POST["email"] ?? ""));
            $phone    = trim($_POST["phone"] ?? "");
            $license  = trim($_POST["license"] ?? "");
            $role     = $_POST["role"] ?? "";
            $password = $_POST["password"] ?? "";
            $confirm  = $_POST["confirm"] ?? "";

            if ($name === "") {
                $errors["name"] = "Full name is required.";
            } elseif (name_error($name) !== "") {
                $errors["name"] = name_error($name);
            }

            if ($email === "") {
                $errors["email"] = "Email is required.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors["email"] = "Please enter a valid email.";
            } elseif (User::emailExists($email)) {
                $errors["email"] = "An account with this email already exists.";
            }

            if ($phone === "") {
                $errors["phone"] = "Phone number is required.";
            } elseif (phone_error($phone) !== "") {
                $errors["phone"] = phone_error($phone);
            }

            if (!in_array($role, ["Passenger", "Driver"], true)) {
                $errors["role"] = "Please choose Passenger or Driver.";
            }

            if ($role == "Driver" && $license === "") {
                $errors["license"] = "Drivers must enter a license number.";
            }

            if (password_error($password) !== "") {
                $errors["password"] = password_error($password);
            }

            if ($password !== $confirm) {
                $errors["confirm"] = "Passwords do not match.";
            }

            if (empty($errors)) {
                if ($role == "Driver") {
                    $status = "Pending";
                    $done = "Account created. An admin must approve it before you can log in.";
                } else {
                    $status = "Active";
                    $license = null;
                    $done = "Account created. You can log in now.";
                }

                $user = new User($name, $email, $phone, $role, $license);

                $hash = password_hash($password, PASSWORD_DEFAULT);
                User::create($user, $hash, $status);

                $this->redirectTo("auth/login", $done);
            }
        }

        $this->renderStandalone("auth_register", [
            "errors"  => $errors,
            "name"    => $name,
            "email"   => $email,
            "phone"   => $phone,
            "license" => $license,
            "role"    => $role,
        ]);
    }

    public function checkEmail() {
        header("Content-Type: application/json");

        $email = strtolower(trim($_GET["email"] ?? ""));

        if (User::emailExists($email)) {
            echo json_encode(array("taken" => true));
        } else {
            echo json_encode(array("taken" => false));
        }
    }

    public function logout() {
        unset($_SESSION["user"]);
        session_regenerate_id(true);
        $this->redirectTo("auth/login", "You are logged out.");
    }
}
