<section>
    <h2>Users</h2>

    <form method="post" class="inline-form" onsubmit="return checkForm(this)">
        <input type="text" name="name" placeholder="Name">
        <input type="email" name="email" placeholder="Email">
        <input type="password" name="password" placeholder="Password">
        <select name="role">
            <option>Accounts</option>
            <option>Admin</option>
        </select>
        <button type="submit" name="add">Add staff</button>
    </form>

    <form method="get" class="inline-form filter-form">
        <input type="hidden" name="url" value="admin/users">
        <select name="role" class="filter" onchange="this.form.submit()">
            <option value="">All roles</option>
            <?php foreach ($roles as $r): ?>
                <option <?php if ($r == $role) echo "selected"; ?>><?php echo $r; ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?php echo e($user["name"]); ?></td>
                    <td><?php echo e($user["email"]); ?></td>
                    <td><?php echo e($user["role"]); ?></td>
                    <?php echo status_cell($user["status"]); ?>
                    <td>
                        <?php if ($user["id"] == $me["id"]): ?>
                            <span class="sub">This is you</span>
                        <?php else: ?>
                            <?php echo row_buttons("users", $user["id"], $user["status"], $user["name"]); ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($users) == 0): ?>
                <tr><td colspan="5" class="empty">No users found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
