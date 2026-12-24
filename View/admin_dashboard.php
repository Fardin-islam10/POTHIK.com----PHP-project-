<div class="welcome">
    <div>
        <h2><?php echo $greeting; ?>, <?php echo e($me["name"]); ?></h2>
        <p><?php echo date("l, j F Y"); ?></p>
    </div>
    <div class="quick-actions">
        <a class="quick" href="<?php echo url('admin/trips'); ?>">+ New trip</a>
        <a class="quick" href="<?php echo url('admin/vehicles'); ?>">+ Add vehicle</a>
        <a class="quick" href="<?php echo url('admin/notices'); ?>">+ Post notice</a>
    </div>
</div>

<div class="stats">
    <a class="stat" href="<?php echo url('admin/users'); ?>">
        <small>Users</small>
        <strong><?php echo $total_users; ?></strong>
        <span><?php echo $drivers; ?> drivers · <?php echo $passengers; ?> passengers</span>
    </a>
    <a class="stat" href="<?php echo url('admin/trips'); ?>">
        <small>Trips today</small>
        <strong><?php echo $trips_today; ?></strong>
        <span><?php echo $trips_running; ?> running now</span>
    </a>
    <a class="stat" href="<?php echo url('admin/bookings'); ?>">
        <small>Revenue (BDT)</small>
        <strong><?php echo number_format($revenue); ?></strong>
        <span>from <?php echo $paid_payments; ?> paid bookings</span>
    </a>
    <a class="stat" href="<?php echo url('admin/complaints?status=Open'); ?>">
        <small>Open complaints</small>
        <strong><?php echo $open_complaints; ?></strong>
        <span>need a reply</span>
    </a>
</div>

<div class="board">
    <section>
        <div class="panel-head">
            <h3>Today's trips</h3>
            <a class="see-all" href="<?php echo url('admin/trips'); ?>">See all →</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Route</th>
                    <th>Driver</th>
                    <th>Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($today_trips as $trip): ?>
                    <tr>
                        <td><?php echo e($trip["route"]); ?></td>
                        <td><?php echo e($trip["driver"]); ?></td>
                        <td><?php echo date("H:i", strtotime($trip["departure"])); ?></td>
                        <?php echo status_cell($trip["status"]); ?>
                    </tr>
                <?php endforeach; ?>

                <?php if (count($today_trips) == 0): ?>
                    <tr><td colspan="4" class="empty">No trips today.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <h3 class="fleet-title">Fleet</h3>

        <?php foreach ($meters as $meter): ?>
            <?php
            [$label, $value, $total] = $meter;
            if ($total > 0) {
                $percent = round($value / $total * 100);
            } else {
                $percent = 0;
            }
            ?>
            <div class="meter">
                <div class="meter-label">
                    <span><?php echo $label; ?></span>
                    <b><?php echo $value; ?> / <?php echo $total; ?></b>
                </div>
                <div class="meter-bar">
                    <div class="meter-fill" style="width: <?php echo $percent; ?>%"></div>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <section>
        <div class="panel-head">
            <h3>Needs attention</h3>
            <span class="count <?php if (count($attention) == 0) echo "zero"; ?>"><?php echo count($attention); ?></span>
        </div>

        <ul class="todo-list">
            <?php foreach ($attention as $item): ?>
                <li>
                    <span><?php echo e($item[0]); ?></span>
                    <a href="<?php echo $item[1]; ?>">Open</a>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if (count($attention) == 0): ?>
            <p class="empty">All done. Nothing needs attention.</p>
        <?php endif; ?>
    </section>
</div>
