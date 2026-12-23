<div class="welcome">
    <div>
        <h2><?= $greeting ?>, <?= e($me["name"]) ?></h2>
        <p><?= date("l, j F Y") ?></p>
    </div>
    <div class="quick-actions">
        <a class="quick" href="<?= url('admin/trips') ?>">+ New trip</a>
        <a class="quick" href="<?= url('admin/vehicles') ?>">+ Add vehicle</a>
        <a class="quick" href="<?= url('admin/notices') ?>">+ Post notice</a>
    </div>
</div>

<div class="stats">
    <a class="stat" href="<?= url('admin/users') ?>">
        <small>Users</small>
        <strong><?= $total_users ?></strong>
        <span><?= $drivers ?> drivers · <?= $passengers ?> passengers</span>
    </a>
    <a class="stat" href="<?= url('admin/trips') ?>">
        <small>Trips today</small>
        <strong><?= $trips_today ?></strong>
        <span><?= $trips_running ?> running now</span>
    </a>
    <a class="stat" href="<?= url('admin/bookings') ?>">
        <small>Revenue (BDT)</small>
        <strong><?= number_format($revenue) ?></strong>
        <span>from <?= $paid_payments ?> paid bookings</span>
    </a>
    <a class="stat" href="<?= url('admin/complaints?status=Open') ?>">
        <small>Open complaints</small>
        <strong><?= $open_complaints ?></strong>
        <span>need a reply</span>
    </a>
</div>

<div class="board">
    <section>
        <div class="panel-head">
            <h3>Today's trips</h3>
            <a class="see-all" href="<?= url('admin/trips') ?>">See all →</a>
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
                        <td><?= e($trip["route"]) ?></td>
                        <td><?= e($trip["driver"]) ?></td>
                        <td><?= date("H:i", strtotime($trip["departure"])) ?></td>
                        <?= status_cell($trip["status"]) ?>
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
            $percent = $total > 0 ? round($value / $total * 100) : 0;
            ?>
            <div class="meter">
                <div class="meter-label">
                    <span><?= $label ?></span>
                    <b><?= $value ?> / <?= $total ?></b>
                </div>
                <div class="meter-bar">
                    <div class="meter-fill" style="width: <?= $percent ?>%"></div>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <section>
        <div class="panel-head">
            <h3>Needs attention</h3>
            <span class="count <?= count($attention) == 0 ? "zero" : "" ?>"><?= count($attention) ?></span>
        </div>

        <ul class="todo-list">
            <?php foreach ($attention as $item): ?>
                <li>
                    <span><?= e($item[0]) ?></span>
                    <a href="<?= $item[1] ?>">Open</a>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if (count($attention) == 0): ?>
            <p class="empty">All done. Nothing needs attention.</p>
        <?php endif; ?>
    </section>
</div>
