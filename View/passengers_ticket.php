<div class="ticket">
    <div class="ticket-head">
        <strong>POTHIK</strong>
        <span class="badge <?= $booking["status"] == "Confirmed" ? "dark" : "" ?>"><?= e($booking["status"]) ?></span>
    </div>

    <p class="ticket-route"><?= e($booking["route"]) ?></p>

    <dl class="details">
        <dt>Booking ID</dt>  <dd>BK-<?= $booking["id"] ?></dd>
        <dt>Passenger</dt>   <dd><?= e($me["name"]) ?></dd>
        <dt>Departure</dt>   <dd><?= trip_time($booking["departure"]) ?></dd>
        <dt>Vehicle</dt>     <dd><?= e($booking["vehicle"]) ?> (<?= e($booking["vehicle_type"]) ?>)</dd>
        <dt>Seats</dt>       <dd><?= e($booking["seat_numbers"]) ?></dd>
        <dt>Amount</dt>      <dd><?= money($booking["amount"]) ?></dd>
        <dt>Payment</dt>     <dd><?= e($payment) ?></dd>
    </dl>

    <p class="sub">Arrive at the counter 30 minutes before departure. Show your booking ID when asked.</p>

    <div class="actions">
        <?php if ($can_pay): ?>
            <a class="button" href="<?= url('passengers/payment?id=' . $booking['id']) ?>">Pay now</a>
        <?php endif; ?>
        <button type="button" class="danger" onclick="window.print()">Print ticket</button>
        <a class="button light" href="<?= url('passengers/my-bookings') ?>">Back to my bookings</a>
    </div>
</div>
