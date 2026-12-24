<div class="two-col">
    <section>
        <h2>Choose seats</h2>

        <form method="post">
            <div class="seat-key">
                <span>□ Free</span>
                <span>■ Picked</span>
                <span><s>Taken</s></span>
                <span>Max <?= $max_seats ?> seats</span>
            </div>

            <div class="seat-picker" data-fare="<?= $trip["fare"] ?>">
                <?php foreach ($all_seats as $i => $seat): ?>
                    <?php if ($i % 4 == 2): ?>
                        <div class="aisle"></div>
                    <?php endif; ?>
                    <label class="seat">
                        <input type="checkbox" name="seats[]" value="<?= $seat ?>" <?= in_array($seat, $taken) ? "disabled" : "" ?>>
                        <span><?= $seat ?></span>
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
            <dt>Route</dt>      <dd><?= e($trip["from_place"]) ?> → <?= e($trip["to_place"]) ?></dd>
            <dt>Departure</dt>  <dd><?= trip_time($trip["departure"]) ?></dd>
            <dt>Vehicle</dt>    <dd><?= e($trip["vehicle"]) ?> (<?= e($trip["vehicle_type"]) ?>)</dd>
            <dt>Fare</dt>       <dd><?= money($trip["fare"]) ?> per seat</dd>
        </dl>

        <h3>Passenger</h3>
        <dl class="details">
            <dt>Name</dt>   <dd><?= e($me["name"]) ?></dd>
            <dt>Email</dt>  <dd><?= e($me["email"]) ?></dd>
        </dl>
        <p class="sub">Wrong details? Change them on your <a href="<?= url('passengers/profile') ?>">profile</a>.</p>
    </section>
</div>
