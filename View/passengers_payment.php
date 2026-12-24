<div class="two-col">
    <section>
        <h2>Payment</h2>

        <form method="post" class="stacked-form">
            <label>Payment method
                <select name="method">
                    <option value="">Choose a method</option>
                    <?php foreach ($methods as $method): ?>
                        <option <?= $method == $chosen ? "selected" : "" ?>><?= $method ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Transaction ID
                <input type="text" name="transaction" value="<?= e($transaction) ?>" placeholder="Not needed for Cash">
            </label>
            <p class="total-line">Total <b><?= money($booking["amount"]) ?></b></p>
            <button type="submit">Pay now</button>
        </form>
    </section>

    <section>
        <h3>Booking</h3>
        <dl class="details">
            <dt>Booking ID</dt>  <dd>BK-<?= $booking["id"] ?></dd>
            <dt>Route</dt>       <dd><?= e($booking["route"]) ?></dd>
            <dt>Departure</dt>   <dd><?= trip_time($booking["departure"]) ?></dd>
            <dt>Vehicle</dt>     <dd><?= e($booking["vehicle"]) ?></dd>
            <dt>Seats</dt>       <dd><?= e($booking["seat_numbers"]) ?></dd>
            <dt>Fare</dt>        <dd><?= money($booking["fare"]) ?> × <?= $booking["seats"] ?></dd>
            <dt>Total</dt>       <dd><?= money($booking["amount"]) ?></dd>
        </dl>
    </section>
</div>
