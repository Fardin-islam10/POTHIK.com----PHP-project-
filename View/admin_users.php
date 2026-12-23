<section>
    <h2>Users</h2>

    <form method="post" class="inline-form">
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
        <select name="role" class="filter">
            <option value="">All roles</option>
            <?php foreach ($roles as $r): ?>
                <option <?= $r == $role ? "selected" : "" ?>><?= $r ?></option>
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
                    <td><?= e($user["name"]) ?></td>
                    <td><?= e($user["email"]) ?></td>
                    <td><?= e($user["role"]) ?></td>
                    <?= status_cell($user["status"]) ?>
                    <td>
                        <?php if ($user["id"] == $me["id"]): ?>
                            <span class="sub">This is you</span>
                        <?php else: ?>
                            <?= row_buttons("users", $user["id"], $user["status"], $user["name"]) ?>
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
