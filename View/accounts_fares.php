<section>
    <h2>Fares</h2>
    <p class="sub">A new fare is used for new bookings only. Bookings already made keep the price they were booked at.</p>

    <table>
        <thead>
            <tr>
                <th>Route</th>
                <th>Seats sold</th>
                <th>Fare per seat</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($routes as $route): ?>
                <tr>
                    <td><?php echo e($route["from_place"]); ?> → <?php echo e($route["to_place"]); ?></td>
                    <td><?php echo $route["seats_sold"]; ?></td>
                    <td><?php echo money($route["fare"]); ?></td>
                    <td>
                        <form method="post" class="row-actions">
                            <input type="hidden" name="id" value="<?php echo $route["id"]; ?>">
                            <input type="number" name="fare" min="1" step="1" value="<?php echo (int) $route["fare"]; ?>">
                            <button class="small">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($routes) == 0): ?>
                <tr><td colspan="4" class="empty">No routes yet. Admin adds routes.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
