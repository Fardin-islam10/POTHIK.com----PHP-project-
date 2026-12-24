<div class="welcome">
    <div>
        <h2><?= $greeting ?>, <?= e($me["name"]) ?></h2>
        <p><?= date("l, j F Y") ?></p>
    </div>
    <div class="quick-actions">
        <a class="quick" href="<?= url('passengers/search-trips') ?>">+ Book a trip</a>
        <a class="quick" href="<?= url('passengers/my-bookings') ?>">My bookings</a>
        <a class="quick" href="<?= url('passengers/complaints') ?>">Send a complaint</a>
    </div>
</div>

<div class="stats">
    <a class="stat" href="<?= url('passengers/my-bookings') ?>">
        <small>Upcoming trips</small>
        <strong><?= count($upcoming) ?></strong>
        <span>booked and not cancelled</span>
    </a>
    <a class="stat" href="<?= url('passengers/my-bookings') ?>">
        <small>Completed trips</small>
        <strong><?= $completed ?></strong>
        <span>travelled with POTHIK</span>
    </a>
    <a class="stat" href="<?= url('passengers/my-bookings') ?>">
        <small>Amount due (BDT)</small>
        <strong><?= number_format($amount_due) ?></strong>
        <span><?= $amount_due > 0 ? "waiting for payment" : "all paid" ?></span>
    </a>
    <a class="stat" href="#notices">
        <small>Notices</small>
        <strong><?= count($notices) ?></strong>
        <span>for passengers</span>
    </a>
</div>

<div class="board">
    <section>
        <div class="panel-head">
            <h3>My next trip</h3>
            <?php if ($next): ?>
                <a class="see-all" href="<?= url('passengers/ticket?id=' . $next['id']) ?>">View ticket →</a>
            <?php endif; ?>
        </div>

        <?php if ($next): ?>
            <dl class="details">
                <dt>Booking ID</dt>  <dd>BK-<?= $next["id"] ?></dd>
                <dt>Route</dt>       <dd><?= e($next["route"]) ?></dd>
                <dt>Departure</dt>   <dd><?= trip_time($next["departure"]) ?></dd>
                <dt>Vehicle</dt>     <dd><?= e($next["vehicle"]) ?> (<?= e($next["vehicle_type"]) ?>)</dd>
                <dt>Seats</dt>       <dd><?= e($next["seat_numbers"]) ?></dd>
                <dt>Amount</dt>      <dd><?= money($next["amount"]) ?></dd>
                <dt>Status</dt>      <dd><?= e($next["status"]) ?> · <?= e($next["payment_status"] ?? "Unpaid") ?></dd>
            </dl>
        <?php else: ?>
            <p class="empty">No upcoming trips. <a href="<?= url('passengers/search-trips') ?>">Search trips</a> to book one.</p>
        <?php endif; ?>

        <div class="panel-head">
            <h3>Recent bookings</h3>
            <a class="see-all" href="<?= url('passengers/my-bookings') ?>">See all →</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Route</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $booking): ?>
                    <tr>
                        <td><a href="<?= url('passengers/ticket?id=' . $booking['id']) ?>">BK-<?= $booking["id"] ?></a></td>
                        <td><?= e($booking["route"]) ?></td>
                        <td><?= date("j M Y", strtotime($booking["departure"])) ?></td>
                        <?= status_cell($booking["status"]) ?>
                    </tr>
                <?php endforeach; ?>

                <?php if (count($recent) == 0): ?>
                    <tr><td colspan="4" class="empty">No bookings yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

    <section id="notices">
        <div class="panel-head">
            <h3>Notices</h3>
            <span class="count <?= count($notices) == 0 ? "zero" : "" ?>"><?= count($notices) ?></span>
        </div>

        <ul class="todo-list">
            <?php foreach ($notices as $notice): ?>
                <li>
                    <span>
                        <b><?= e($notice["title"]) ?></b>
                        <span class="sub"><?= e($notice["message"]) ?></span>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if (count($notices) == 0): ?>
            <p class="empty">No notices right now.</p>
        <?php endif; ?>

        <h3 class="fleet-title">Help and support</h3>
        <p>Arrive at the counter 30 minutes before departure and keep your ticket with you.</p>
        <p>Need help? Call <b><?= e($settings["support_phone"]) ?></b>.</p>
    </section>
</div>
