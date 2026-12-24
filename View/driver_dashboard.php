<div class="welcome">
    <div>
        <h2><?php echo $greeting; ?>, <?php echo e($me["name"]); ?></h2>
        <p><?php echo date("l, j F Y"); ?></p>
    </div>
    <div class="quick-actions">
        <a class="quick" href="<?php echo url('driver/my-trips'); ?>">My trips</a>
        <a class="quick" href="<?php echo url('driver/vehicle'); ?>">My vehicle</a>
        <a class="quick" href="<?php echo url('driver/report-issue'); ?>">Report an issue</a>
    </div>
</div>

<div class="stats">
    <a class="stat" href="<?php echo url('driver/my-trips'); ?>">
        <small>Trips today</small>
        <strong><?php echo count($today_trips); ?></strong>
        <span>assigned to you</span>
    </a>
    <a class="stat" href="<?php echo url('driver/my-trips'); ?>">
        <small>Passengers today</small>
        <strong><?php echo $passengers_today; ?></strong>
        <span>booked seats</span>
    </a>
    <a class="stat" href="<?php echo url('driver/my-trips?status=Scheduled'); ?>">
        <small>Upcoming trips</small>
        <strong><?php echo $upcoming; ?></strong>
        <span>scheduled</span>
    </a>
    <a class="stat" href="<?php echo url('driver/my-trips?status=Completed'); ?>">
        <small>Completed this month</small>
        <strong><?php echo $completed_month; ?></strong>
        <span><?php echo date("F"); ?></span>
    </a>
</div>

<div class="board">
    <section>
        <div class="panel-head">
            <h3><?php if ($next && $next["status"] == "InProgress") { echo "Running now"; } else { echo "My next trip"; } ?></h3>
            <?php if ($next): ?>
                <a class="see-all" href="<?php echo url('driver/trip-details?id=' . $next['id']); ?>">Open trip →</a>
            <?php endif; ?>
        </div>

        <?php if ($next): ?>
            <dl class="details">
                <dt>Route</dt>       <dd><?php echo e($next["route"]); ?></dd>
                <dt>Departure</dt>   <dd><?php echo trip_time($next["departure"]); ?></dd>
                <dt>Vehicle</dt>     <dd><?php echo e($next["vehicle"]); ?> (<?php echo e($next["vehicle_type"]); ?>)</dd>
                <dt>Passengers</dt>  <dd><?php echo $next["booked"]; ?> of <?php echo $next["vehicle_seats"]; ?> seats booked</dd>
                <dt>Status</dt>      <dd><?php echo e($next["status"]); ?></dd>
            </dl>
        <?php else: ?>
            <p class="empty">No trips assigned to you yet.</p>
        <?php endif; ?>

        <div class="panel-head">
            <h3>Today's trips</h3>
            <a class="see-all" href="<?php echo url('driver/my-trips'); ?>">See all →</a>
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
                        <td><a href="<?php echo url('driver/trip-details?id=' . $trip['id']); ?>"><?php echo e($trip["route"]); ?></a></td>
                        <td><?php echo date("H:i", strtotime($trip["departure"])); ?></td>
                        <td><?php echo $trip["booked"]; ?> / <?php echo $trip["vehicle_seats"]; ?></td>
                        <?php echo status_cell($trip["status"]); ?>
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
            <span class="count <?php if (count($notices) == 0) echo "zero"; ?>"><?php echo count($notices); ?></span>
        </div>

        <ul class="todo-list">
            <?php foreach ($notices as $notice): ?>
                <li>
                    <span>
                        <b><?php echo e($notice["title"]); ?></b>
                        <span class="sub"><?php echo e($notice["message"]); ?></span>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if (count($notices) == 0): ?>
            <p class="empty">No notices right now.</p>
        <?php endif; ?>
    </section>
</div>
