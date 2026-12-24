<div class="two-col spaced">
    <section>
        <h2><?= e($trip["route"]) ?></h2>

        <dl class="details">
            <dt>Trip ID</dt>     <dd>TR-<?= $trip["id"] ?></dd>
            <dt>Departure</dt>   <dd><?= trip_time($trip["departure"]) ?></dd>
            <dt>Vehicle</dt>     <dd><?= e($trip["vehicle"]) ?> (<?= e($trip["vehicle_type"]) ?>)</dd>
            <dt>Passengers</dt>  <dd><?= $trip["booked"] ?> of <?= $trip["vehicle_seats"] ?> seats booked</dd>
            <dt>Status</dt>      <dd><?= e($trip["status"]) ?></dd>
        </dl>

        <form method="post" class="actions">
            <?php if ($trip["status"] == "Scheduled"): ?>
                <button name="do" value="start" data-confirm="Start this trip now?">Start trip</button>
            <?php endif; ?>
            <?php if ($can_complete): ?>
                <button name="do" value="complete" data-confirm="Mark this trip as completed?">Complete trip</button>
            <?php endif; ?>
            <a class="button light" href="<?= url('driver/report-issue?vehicle=' . $trip['vehicle_id']) ?>">Report an issue</a>
        </form>

        <?php if ($trip["status"] == "Scheduled" && !$can_start): ?>
            <p class="sub">You can start this trip from 1 hour before departure.</p>
        <?php endif; ?>
    </section>

    <section>
        <h3>Before you leave</h3>
        <ul class="todo-list">
            <li><span>Check tyres, brakes and lights</span></li>
            <li><span>Check every passenger's booking ID and seat</span></li>
            <li><span>Collect payment from passengers marked "Unpaid"</span></li>
            <li><span>Report any problem before you start the trip</span></li>
        </ul>
    </section>
</div>

<section>
    <h2>Passengers</h2>

    <table>
        <thead>
            <tr>
                <th>Booking</th>
                <th>Passenger</th>
                <th>Phone</th>
                <th>Seats</th>
                <th>Payment</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($passengers as $passenger): ?>
                <tr>
                    <td>BK-<?= $passenger["id"] ?></td>
                    <td><?= e($passenger["name"]) ?></td>
                    <td><?= e($passenger["phone"]) ?></td>
                    <td><?= e($passenger["seat_numbers"]) ?></td>
                    <?= status_cell($passenger["payment_status"] ?? "Unpaid") ?>
                    <?= status_cell($passenger["status"]) ?>
                </tr>
            <?php endforeach; ?>

            <?php if (count($passengers) == 0): ?>
                <tr><td colspan="6" class="empty">No passengers have booked this trip yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
