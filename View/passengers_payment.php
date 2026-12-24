<div class="two-col">
    <section>
        <h2>Payment</h2>

        <form method="post" class="stacked-form">
            <label>Payment method
                <select name="method">
                    <option value="">Choose a method</option>
                    <?php foreach ($methods as $method): ?>
                        <option <?php if ($method == $chosen) echo "selected"; ?>><?php echo $method; ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Transaction ID
                <input type="text" name="transaction" value="<?php echo e($transaction); ?>" placeholder="Not needed for Cash">
            </label>
            <p class="total-line">Total <b><?php echo money($booking["amount"]); ?></b></p>
            <button type="submit">Pay now</button>
        </form>
    </section>

    <section>
        <h3>Booking</h3>
        <dl class="details">
            <dt>Booking ID</dt>  <dd>BK-<?php echo $booking["id"]; ?></dd>
            <dt>Route</dt>       <dd><?php echo e($booking["route"]); ?></dd>
            <dt>Departure</dt>   <dd><?php echo trip_time($booking["departure"]); ?></dd>
            <dt>Vehicle</dt>     <dd><?php echo e($booking["vehicle"]); ?></dd>
            <dt>Seats</dt>       <dd><?php echo e($booking["seat_numbers"]); ?></dd>
            <dt>Fare</dt>        <dd><?php echo money($booking["fare"]); ?> × <?php echo $booking["seats"]; ?></dd>
            <dt>Total</dt>       <dd><?php echo money($booking["amount"]); ?></dd>
        </dl>
    </section>
</div>
