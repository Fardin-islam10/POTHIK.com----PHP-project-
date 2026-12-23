<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POTHIK - Register</title>
    <link rel="stylesheet" href="<?= url('views/login.css') ?>">
</head>
<body>
    <div class="login-box">
        <h1>POTHIK</h1>  <!-- shown on phones only; the map shows the name on bigger screens -->
        <h2>Create your account</h2>
        <p class="subtitle">Book bus seats across Bangladesh.</p>

        <form method="post">
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" value="<?= e($name) ?>" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required>

            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="<?= e($phone) ?>" required>

            <label for="role">I am a</label>
            <select id="role" name="role">
                <option <?= $role == "Passenger" ? "selected" : "" ?>>Passenger</option>
                <option <?= $role == "Driver" ? "selected" : "" ?>>Driver</option>
            </select>

            <!-- Shown only when "Driver" is chosen (see views/main.js) -->
            <div id="driver-only">
                <label for="license">License no.</label>
                <input type="text" id="license" name="license" value="<?= e($license) ?>">
                <p class="hint">Drivers only.</p>
            </div>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <label for="confirm">Confirm password</label>
            <input type="password" id="confirm" name="confirm" required>

            <p id="message"><?= e($message) ?></p>

            <button type="submit">Register</button>
        </form>

        <p>Already have an account? <a href="<?= url('auth/login') ?>">Log in</a></p>
    </div>

    <script src="<?= url('views/main.js') ?>"></script>
</body>
</html>
