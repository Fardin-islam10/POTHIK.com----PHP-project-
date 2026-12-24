<div class="two-col">
    <section>
        <h2>My profile</h2>

        <form method="post" class="stacked-form">
            <label>Full name
                <input type="text" name="name" value="<?= e($user["name"]) ?>">
            </label>
            <label>Phone
                <input type="text" name="phone" value="<?= e($user["phone"]) ?>" placeholder="01XXXXXXXXX">
            </label>
            <label>Email
                <input type="email" value="<?= e($user["email"]) ?>" disabled>
            </label>
            <button type="submit" name="save_details">Save details</button>
        </form>
    </section>

    <section>
        <h3>Account</h3>
        <dl class="details">
            <dt>Staff ID</dt>           <dd>A-<?= $user["id"] ?></dd>
            <dt>Role</dt>               <dd>Accounts</dd>
            <dt>Payments checked</dt>   <dd><?= $checked ?></dd>
            <dt>Expenses added</dt>     <dd><?= $added ?></dd>
        </dl>

        <h3>Change password</h3>
        <form method="post" class="stacked-form">
            <label>Current password
                <input type="password" name="current">
            </label>
            <label>New password
                <input type="password" name="new">
            </label>
            <label>Confirm new password
                <input type="password" name="confirm">
            </label>
            <button type="submit" name="save_password">Change password</button>
        </form>
    </section>
</div>
