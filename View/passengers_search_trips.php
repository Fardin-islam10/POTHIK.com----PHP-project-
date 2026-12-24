<section>
    <h2>Search trips</h2>

    <form method="get" class="inline-form">
        <input type="hidden" name="url" value="passengers/search-trips">
        <select name="from">
            <option value="">From anywhere</option>
            <?php foreach ($places as $place): ?>
                <option <?php if ($place == $from) echo "selected"; ?>><?php echo e($place); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="to">
            <option value="">To anywhere</option>
            <?php foreach ($places as $place): ?>
                <option <?php if ($place == $to) echo "selected"; ?>><?php echo e($place); ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="date" value="<?php echo e($date); ?>" min="<?php echo date("Y-m-d"); ?>">
        <button type="submit">Search</button>
        <?php if ($searching): ?>
            <a class="link" href="<?php echo url('passengers/search-trips'); ?>">Show all</a>
        <?php endif; ?>
    </form>

    <?php if ($error != ""): ?>
        <p class="empty"><?php echo e($error); ?></p>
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
                    <td><?php echo e($trip["from_place"]); ?> → <?php echo e($trip["to_place"]); ?></td>
                    <td><?php echo trip_time($trip["departure"]); ?></td>
                    <td><?php echo e($trip["vehicle_type"]); ?></td>
                    <td><?php echo $trip["seats_left"]; ?> / <?php echo $trip["seats"]; ?></td>
                    <td><?php echo money($trip["fare"]); ?></td>
                    <td>
                        <?php if ($trip["seats_left"] > 0): ?>
                            <a class="button" href="<?php echo url('passengers/book?trip=' . $trip['id']); ?>">Choose seats</a>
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
