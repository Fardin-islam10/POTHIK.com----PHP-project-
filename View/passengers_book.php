<div class="two-col">
    <section>
        <h2>Choose seats</h2>

        <form method="post">
            <div class="seat-key">
                <span>□ Free</span>
                <span>■ Picked</span>
                <span><s>Taken</s></span>
                <span>Max <?php echo $max_seats; ?> seats</span>
            </div>

            <div class="seat-picker" id="seats" data-fare="<?php echo $trip["fare"]; ?>">
                <?php foreach ($all_seats as $i => $seat): ?>
                    <?php if ($i % 4 == 2): ?>
                        <div class="aisle"></div>
                    <?php endif; ?>
                    <label class="seat">
                        <input type="checkbox" name="seats[]" onchange="countSeats()" value="<?php echo $seat; ?>" <?php if (in_array($seat, $taken)) echo "disabled"; ?>>
                        <span><?php echo $seat; ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <p class="total-line">
                <span id="seat-count">0</span> seat(s) · Total <b>BDT <span id="seat-total">0</span></b>
            </p>

            <button type="submit">Book and pay</button>
        </form>
    </section>

    <section>
        <h3>Trip</h3>
        <dl class="details">
            <dt>Route</dt>      <dd><?php echo e($trip["from_place"]); ?> → <?php echo e($trip["to_place"]); ?></dd>
            <dt>Departure</dt>  <dd><?php echo trip_time($trip["departure"]); ?></dd>
            <dt>Vehicle</dt>    <dd><?php echo e($trip["vehicle"]); ?> (<?php echo e($trip["vehicle_type"]); ?>)</dd>
            <dt>Fare</dt>       <dd><?php echo money($trip["fare"]); ?> per seat</dd>
        </dl>

        <h3>Passenger</h3>
        <dl class="details">
            <dt>Name</dt>   <dd><?php echo e($me["name"]); ?></dd>
            <dt>Email</dt>  <dd><?php echo e($me["email"]); ?></dd>
        </dl>
        <p class="sub">Wrong details? Change them on your <a href="<?php echo url('passengers/profile'); ?>">profile</a>.</p>
    </section>
</div>
