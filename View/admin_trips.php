<section>
    <h2>Trips</h2>

    <form method="post" class="inline-form">
        <select name="route">
            <option value="">Choose route</option>
            <?php foreach ($routes as $route): ?>
                <option value="<?= $route["id"] ?>"><?= e($route["name"]) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="vehicle">
            <option value="">Choose vehicle</option>
            <?php foreach ($vehicles as $vehicle): ?>
                <option value="<?= $vehicle["id"] ?>"><?= e($vehicle["number"]) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="driver">
            <option value="">Choose driver</option>
            <?php foreach ($drivers as $driver): ?>
                <option value="<?= $driver["id"] ?>"><?= e($driver["name"]) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="datetime-local" name="time">
        <button type="submit" name="add">Assign</button>
    </form>

    <form method="get" class="inline-form filter-form">
        <input type="hidden" name="url" value="admin/trips">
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
                <th>Vehicle</th>
                <th>Driver</th>
                <th>Time</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($trips as $trip): ?>
                <?php $time = date("Y-m-d H:i", strtotime($trip["departure"])); ?>
                <tr>
                    <td><?= e($trip["route"]) ?></td>
                    <td><?= e($trip["vehicle"]) ?></td>
                    <td><?= e($trip["driver"]) ?></td>
                    <td><?= $time ?></td>
                    <?= status_cell($trip["status"]) ?>
                    <td><?= row_buttons("trips", $trip["id"], $trip["status"], $trip["route"] . " " . $time) ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($trips) == 0): ?>
                <tr><td colspan="6" class="empty">No trips found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
