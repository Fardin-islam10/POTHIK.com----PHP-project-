<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POTHIK - Register</title>
    <link rel="stylesheet" href="<?php echo url('View/login.css'); ?>">
</head>
<body>
    <div class="login-box">
        <h1>POTHIK</h1>
        <h2>Create your account</h2>
        <p class="subtitle">Book bus seats across Bangladesh.</p>

        <form method="post" id="register-form" onsubmit="return checkRegister()" novalidate
              data-check-url="<?php echo url('auth/check-email'); ?>">
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" value="<?php echo e($name); ?>" required>
            <span class="error"><?php echo e($errors["name"] ?? ""); ?></span>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" onchange="checkEmail()" value="<?php echo e($email); ?>" required>
            <span class="error"><?php echo e($errors["email"] ?? ""); ?></span>
            <p id="email-status" class="hint"></p>

            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="<?php echo e($phone); ?>" required>
            <span class="error"><?php echo e($errors["phone"] ?? ""); ?></span>

            <label for="role">I am a</label>
            <select id="role" name="role" onchange="showLicense()">
                <option <?php if ($role == "Passenger") echo "selected"; ?>>Passenger</option>
                <option <?php if ($role == "Driver") echo "selected"; ?>>Driver</option>
            </select>
            <span class="error"><?php echo e($errors["role"] ?? ""); ?></span>

            <div id="driver-only">
                <label for="license">License no.</label>
                <input type="text" id="license" name="license" value="<?php echo e($license); ?>">
                <span class="error"><?php echo e($errors["license"] ?? ""); ?></span>
                <p class="hint">Drivers only.</p>
            </div>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
            <span class="error"><?php echo e($errors["password"] ?? ""); ?></span>

            <label for="confirm">Confirm password</label>
            <input type="password" id="confirm" name="confirm" required>
            <span class="error"><?php echo e($errors["confirm"] ?? ""); ?></span>

            <p id="message"></p>

            <button type="submit">Register</button>
        </form>

        <p>Already have an account? <a href="<?php echo url('auth/login'); ?>">Log in</a></p>
    </div>

    <script src="<?php echo url('View/main.js'); ?>"></script>
</body>
</html>
