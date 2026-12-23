<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POTHIK - Log in</title>
    <link rel="stylesheet" href="<?= url('views/login.css') ?>">
</head>
<body>
    <div class="login-box">
        <h1>POTHIK</h1>  <!-- shown on phones only; the map shows the name on bigger screens -->
        <h2>Welcome back</h2>
        <p class="subtitle">Log in to manage your trips and bookings.</p>

        <form method="post">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <p id="message"><?= e($message) ?></p>

            <button type="submit">Log in</button>
        </form>

        <p>New here? <a href="<?= url('auth/register') ?>">Register</a></p>
    </div>
</body>
</html>
