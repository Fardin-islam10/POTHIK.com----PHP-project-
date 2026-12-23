<section>
    <h2>Bookings</h2>

    <form method="get" class="inline-form filter-form">
        <input type="hidden" name="url" value="admin/bookings">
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
                    <td><?= $code ?></td>
                    <td><?= e($booking["passenger"]) ?></td>
                    <td>
                        <?= e($booking["route"]) ?>
                        <span class="sub"><?= date("Y-m-d H:i", strtotime($booking["departure"])) ?></span>
                    </td>
                    <td><?= e($booking["seats"]) ?></td>
                    <td><?= money($booking["amount"]) ?></td>
                    <?= status_cell($booking["status"]) ?>
                    <td><?= row_buttons("bookings", $booking["id"], $booking["status"], $code) ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($bookings) == 0): ?>
                <tr><td colspan="7" class="empty">No bookings found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
