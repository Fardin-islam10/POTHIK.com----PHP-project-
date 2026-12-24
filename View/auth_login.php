<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POTHIK - Log in</title>
    <link rel="stylesheet" href="<?php echo url('View/login.css'); ?>">
</head>
<body>
    <div class="login-box">
        <h1>POTHIK</h1>
        <h2>Welcome back</h2>
        <p class="subtitle">Log in to manage your trips and bookings.</p>

        <form method="post" onsubmit="return checkForm(this)" novalidate>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo e($email); ?>" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <p id="message"><?php echo e($message); ?></p>

            <button type="submit">Log in</button>
        </form>

        <p>New here? <a href="<?php echo url('auth/register'); ?>">Register</a></p>
    </div>

    <script src="<?php echo url('View/main.js'); ?>"></script>
</body>
</html>
