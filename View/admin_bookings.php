<section>
    <h2>Bookings</h2>

    <form method="get" class="inline-form filter-form">
        <input type="hidden" name="url" value="admin/bookings">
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
                <th>ID</th>
                <th>Passenger</th>
                <th>Trip</th>
                <th>Seats</th>
                <th>Amount</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bookings as $booking): ?>
                <?php $code = "BK-" . $booking["id"]; ?>
                <tr>
                    <td><?php echo $code; ?></td>
                    <td><?php echo e($booking["passenger"]); ?></td>
                    <td>
                        <?php echo e($booking["route"]); ?>
                        <span class="sub"><?php echo date("Y-m-d H:i", strtotime($booking["departure"])); ?></span>
                    </td>
                    <td><?php echo e($booking["seats"]); ?></td>
                    <td><?php echo money($booking["amount"]); ?></td>
                    <?php echo status_cell($booking["status"]); ?>
                    <td><?php echo row_buttons("bookings", $booking["id"], $booking["status"], $code); ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($bookings) == 0): ?>
                <tr><td colspan="7" class="empty">No bookings found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
