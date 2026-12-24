<section>
    <h2>My trips</h2>

    <form method="get" class="inline-form filter-form">
        <input type="hidden" name="url" value="driver/my-trips">
        <select name="status" class="filter">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $s): ?>
                <option <?= $s == $status ? "selected" : "" ?>><?= $s ?></option>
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
                    <td><?= e($trip["route"]) ?></td>
                    <td><?= trip_time($trip["departure"]) ?></td>
                    <td>
                        <?= e($trip["vehicle"]) ?>
                        <span class="sub"><?= e($trip["vehicle_type"]) ?></span>
                    </td>
                    <td><?= $trip["booked"] ?> / <?= $trip["vehicle_seats"] ?></td>
                    <?= status_cell($trip["status"]) ?>
                    <td><a class="button" href="<?= url('driver/trip-details?id=' . $trip['id']) ?>">Details</a></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($trips) == 0): ?>
                <tr><td colspan="6" class="empty">No trips found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
