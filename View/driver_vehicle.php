<?php if (!$vehicle): ?>
    <section>
        <h2>Vehicle</h2>
        <p class="empty">You have no upcoming trips, so no vehicle is assigned to you right now.</p>
    </section>
<?php else: ?>
    <div class="two-col spaced">
        <section>
            <h2><?= e($vehicle["number"]) ?></h2>

            <dl class="details">
                <dt>Type</dt>          <dd><?= e($vehicle["type"]) ?></dd>
                <dt>Seats</dt>         <dd><?= e($vehicle["seats"]) ?></dd>
                <dt>Status</dt>        <dd><?= e($vehicle["status"]) ?></dd>
                <dt>Your reports</dt>  <dd><?= $open_reports ?> open</dd>
            </dl>

            <?php if ($vehicle["status"] == "Maintenance"): ?>
                <p class="empty">This vehicle is in maintenance. Contact the admin before your trip.</p>
            <?php endif; ?>

            <div class="actions">
                <a class="button" href="<?= url('driver/report-issue?vehicle=' . $vehicle['id']) ?>">Report a problem</a>
            </div>
        </section>

        <section>
            <h3>Daily checklist</h3>
            <ul class="todo-list">
                <li><span>Fuel and engine oil</span></li>
                <li><span>Tyres and spare tyre</span></li>
                <li><span>Brakes, lights and horn</span></li>
                <li><span>Mirrors and wipers</span></li>
                <li><span>First aid box and fire extinguisher</span></li>
            </ul>
        </section>
    </div>

    <section>
        <h2>My trips in this vehicle</h2>

        <table>
            <thead>
                <tr>
                    <th>Route</th>
                    <th>Departure</th>
                    <th>Passengers</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vehicle_trips as $t): ?>
                    <tr>
                        <td><?= e($t["route"]) ?></td>
                        <td><?= trip_time($t["departure"]) ?></td>
                        <td><?= $t["booked"] ?> / <?= $t["vehicle_seats"] ?></td>
                        <?= status_cell($t["status"]) ?>
                        <td><a class="button" href="<?= url('driver/trip-details?id=' . $t['id']) ?>">Details</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>
