<section>
    <h2>Search trips</h2>

    <form method="get" class="inline-form">
        <input type="hidden" name="url" value="passengers/search-trips">
        <select name="from">
            <option value="">From anywhere</option>
            <?php foreach ($places as $place): ?>
                <option <?= $place == $from ? "selected" : "" ?>><?= e($place) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="to">
            <option value="">To anywhere</option>
            <?php foreach ($places as $place): ?>
                <option <?= $place == $to ? "selected" : "" ?>><?= e($place) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="date" value="<?= e($date) ?>" min="<?= date("Y-m-d") ?>">
        <button type="submit">Search</button>
        <?php if ($searching): ?>
            <a class="link" href="<?= url('passengers/search-trips') ?>">Show all</a>
        <?php endif; ?>
    </form>

    <?php if ($error != ""): ?>
        <p class="empty"><?= e($error) ?></p>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Route</th>
                <th>Departure</th>
                <th>Vehicle</th>
                <th>Seats left</th>
                <th>Fare</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($trips as $trip): ?>
                <tr>
                    <td><?= e($trip["from_place"]) ?> → <?= e($trip["to_place"]) ?></td>
                    <td><?= trip_time($trip["departure"]) ?></td>
                    <td><?= e($trip["vehicle_type"]) ?></td>
                    <td><?= $trip["seats_left"] ?> / <?= $trip["seats"] ?></td>
                    <td><?= money($trip["fare"]) ?></td>
                    <td>
                        <?php if ($trip["seats_left"] > 0): ?>
                            <a class="button" href="<?= url('passengers/book?trip=' . $trip['id']) ?>">Choose seats</a>
                        <?php else: ?>
                            <span class="sub">Full</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($trips) == 0 && $error == ""): ?>
                <tr><td colspan="6" class="empty">No trips found. Try another date or place.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
