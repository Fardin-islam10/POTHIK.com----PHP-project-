<section>
    <h2>Drivers</h2>

    <form method="post" class="inline-form" onsubmit="return checkForm(this)">
        <input type="text" name="name" placeholder="Name">
        <input type="email" name="email" placeholder="Email">
        <input type="text" name="phone" placeholder="Phone">
        <input type="text" name="license" placeholder="License no.">
        <input type="password" name="password" placeholder="Password">
        <button type="submit" name="add">Add driver</button>
    </form>

    <form method="get" class="inline-form filter-form">
        <input type="hidden" name="url" value="admin/drivers">
        <select name="status" class="filter" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $s): ?>
                <option <?php if ($s == $status) echo "selected"; ?>><?php echo $s; ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>License</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($drivers as $driver): ?>
                <tr>
                    <td><?php echo e($driver["name"]); ?></td>
                    <td><?php echo e($driver["email"]); ?></td>
                    <td><?php echo e($driver["phone"]); ?></td>
                    <td><?php echo e($driver["license_no"]); ?></td>
                    <?php echo status_cell($driver["status"]); ?>
                    <td><?php echo row_buttons("users", $driver["id"], $driver["status"], $driver["name"]); ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($drivers) == 0): ?>
                <tr><td colspan="6" class="empty">No drivers found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
