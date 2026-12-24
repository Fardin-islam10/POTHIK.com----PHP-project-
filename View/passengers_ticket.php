<div class="ticket">
    <div class="ticket-head">
        <strong>POTHIK</strong>
        <span class="badge <?php if ($booking["status"] == "Confirmed") echo "dark"; ?>"><?php echo e($booking["status"]); ?></span>
    </div>

    <p class="ticket-route"><?php echo e($booking["route"]); ?></p>

    <dl class="details">
        <dt>Booking ID</dt>  <dd>BK-<?php echo $booking["id"]; ?></dd>
        <dt>Passenger</dt>   <dd><?php echo e($me["name"]); ?></dd>
        <dt>Departure</dt>   <dd><?php echo trip_time($booking["departure"]); ?></dd>
        <dt>Vehicle</dt>     <dd><?php echo e($booking["vehicle"]); ?> (<?php echo e($booking["vehicle_type"]); ?>)</dd>
        <dt>Seats</dt>       <dd><?php echo e($booking["seat_numbers"]); ?></dd>
        <dt>Amount</dt>      <dd><?php echo money($booking["amount"]); ?></dd>
        <dt>Payment</dt>     <dd><?php echo e($payment); ?></dd>
    </dl>

    <p class="sub">Arrive at the counter 30 minutes before departure. Show your booking ID when asked.</p>

    <div class="actions">
        <?php if ($can_pay): ?>
            <a class="button" href="<?php echo url('passengers/payment?id=' . $booking['id']); ?>">Pay now</a>
        <?php endif; ?>
        <button type="button" class="danger" onclick="window.print()">Print ticket</button>
        <a class="button light" href="<?php echo url('passengers/my-bookings'); ?>">Back to my bookings</a>
    </div>
</div>
