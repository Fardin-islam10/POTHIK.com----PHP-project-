<div class="welcome">
    <div>
        <h2><?= $greeting ?>, <?= e($me["name"]) ?></h2>
        <p><?= date("l, j F Y") ?></p>
    </div>
    <div class="quick-actions">
        <a class="quick" href="<?= url('driver/my-trips') ?>">My trips</a>
        <a class="quick" href="<?= url('driver/vehicle') ?>">My vehicle</a>
        <a class="quick" href="<?= url('driver/report-issue') ?>">Report an issue</a>
    </div>
</div>

<div class="stats">
    <a class="stat" href="<?= url('driver/my-trips') ?>">
        <small>Trips today</small>
        <strong><?= count($today_trips) ?></strong>
        <span>assigned to you</span>
    </a>
    <a class="stat" href="<?= url('driver/my-trips') ?>">
        <small>Passengers today</small>
        <strong><?= $passengers_today ?></strong>
        <span>booked seats</span>
    </a>
    <a class="stat" href="<?= url('driver/my-trips?status=Scheduled') ?>">
        <small>Upcoming trips</small>
        <strong><?= $upcoming ?></strong>
        <span>scheduled</span>
    </a>
    <a class="stat" href="<?= url('driver/my-trips?status=Completed') ?>">
        <small>Completed this month</small>
        <strong><?= $completed_month ?></strong>
        <span><?= date("F") ?></span>
    </a>
</div>

<div class="board">
    <section>
        <div class="panel-head">
            <h3><?= $next && $next["status"] == "InProgress" ? "Running now" : "My next trip" ?></h3>
            <?php if ($next): ?>
                <a class="see-all" href="<?= url('driver/trip-details?id=' . $next['id']) ?>">Open trip →</a>
            <?php endif; ?>
        </div>

        <?php if ($next): ?>
            <dl class="details">
                <dt>Route</dt>       <dd><?= e($next["route"]) ?></dd>
                <dt>Departure</dt>   <dd><?= trip_time($next["departure"]) ?></dd>
                <dt>Vehicle</dt>     <dd><?= e($next["vehicle"]) ?> (<?= e($next["vehicle_type"]) ?>)</dd>
                <dt>Passengers</dt>  <dd><?= $next["booked"] ?> of <?= $next["vehicle_seats"] ?> seats booked</dd>
                <dt>Status</dt>      <dd><?= e($next["status"]) ?></dd>
            </dl>
        <?php else: ?>
            <p class="empty">No trips assigned to you yet.</p>
        <?php endif; ?>

        <div class="panel-head">
            <h3>Today's trips</h3>
            <a class="see-all" href="<?= url('driver/my-trips') ?>">See all →</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Route</th>
                    <th>Time</th>
                    <th>Passengers</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($today_trips as $trip): ?>
                    <tr>
                        <td><a href="<?= url('driver/trip-details?id=' . $trip['id']) ?>"><?= e($trip["route"]) ?></a></td>
                        <td><?= date("H:i", strtotime($trip["departure"])) ?></td>
                        <td><?= $trip["booked"] ?> / <?= $trip["vehicle_seats"] ?></td>
                        <?= status_cell($trip["status"]) ?>
                    </tr>
                <?php endforeach; ?>

                <?php if (count($today_trips) == 0): ?>
                    <tr><td colspan="4" class="empty">No trips today.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

    <section>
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
    </section>
</div>
