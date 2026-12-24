<div class="welcome">
    <div>
        <h2><?php echo $greeting; ?>, <?php echo e($me["name"]); ?></h2>
        <p><?php echo date("l, j F Y"); ?></p>
    </div>
    <div class="quick-actions">
        <a class="quick" href="<?php echo url('accounts/payments?status=Pending'); ?>">Check payments</a>
        <a class="quick" href="<?php echo url('accounts/expenses'); ?>">+ Add expense</a>
        <a class="quick" href="<?php echo url('accounts/reports'); ?>">Reports</a>
    </div>
</div>

<div class="stats">
    <a class="stat" href="<?php echo url('accounts/reports?from=' . date('Y-m-d') . '&to=' . date('Y-m-d')); ?>">
        <small>Collected today (BDT)</small>
        <strong><?php echo number_format($today_income); ?></strong>
        <span>checked and paid</span>
    </a>
    <a class="stat" href="<?php echo url('accounts/reports'); ?>">
        <small>Income this month (BDT)</small>
        <strong><?php echo number_format($month_income); ?></strong>
        <span><?php echo date("F"); ?></span>
    </a>
    <a class="stat" href="<?php echo url('accounts/expenses'); ?>">
        <small>Expenses this month (BDT)</small>
        <strong><?php echo number_format($month_expenses); ?></strong>
        <span>fuel, salary, repairs…</span>
    </a>
    <a class="stat" href="<?php echo url('accounts/reports'); ?>">
        <small>Profit this month (BDT)</small>
        <strong><?php echo number_format($month_profit); ?></strong>
        <span>income − expenses</span>
    </a>
</div>

<div class="board">
    <section>
        <div class="panel-head">
            <h3>Recent payments</h3>
            <a class="see-all" href="<?php echo url('accounts/payments'); ?>">See all →</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Passenger</th>
                    <th>Method</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent as $payment): ?>
                    <tr>
                        <td>PAY-<?php echo $payment["id"]; ?></td>
                        <td><?php echo e($payment["passenger"]); ?></td>
                        <td><?php echo e($payment["method"]); ?></td>
                        <td><?php echo money($payment["amount"]); ?></td>
                        <?php echo status_cell($payment["status"]); ?>
                    </tr>
                <?php endforeach; ?>

                <?php if (count($recent) == 0): ?>
                    <tr><td colspan="5" class="empty">No payments yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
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
