<section>
    <h2>My trips</h2>

    <form method="get" class="inline-form filter-form">
        <input type="hidden" name="url" value="driver/my-trips">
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
                <th>Route</th>
                <th>Departure</th>
                <th>Vehicle</th>
                <th>Passengers</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($trips as $trip): ?>
                <tr>
                    <td><?php echo e($trip["route"]); ?></td>
                    <td><?php echo trip_time($trip["departure"]); ?></td>
                    <td>
                        <?php echo e($trip["vehicle"]); ?>
                        <span class="sub"><?php echo e($trip["vehicle_type"]); ?></span>
                    </td>
                    <td><?php echo $trip["booked"]; ?> / <?php echo $trip["vehicle_seats"]; ?></td>
                    <?php echo status_cell($trip["status"]); ?>
                    <td><a class="button" href="<?php echo url('driver/trip-details?id=' . $trip['id']); ?>">Details</a></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($trips) == 0): ?>
                <tr><td colspan="6" class="empty">No trips found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
