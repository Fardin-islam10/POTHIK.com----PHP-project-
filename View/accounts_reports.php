<section class="spaced">
    <h2>Financial report</h2>

    <form method="get" class="inline-form no-print">
        <input type="hidden" name="url" value="accounts/reports">
        <label class="sub">From <input type="date" name="from" value="<?php echo e($from); ?>"></label>
        <label class="sub">To <input type="date" name="to" value="<?php echo e($to); ?>"></label>
        <button type="submit">Show report</button>
        <a class="link" href="<?php echo url('accounts/reports?from=' . date('Y-m-d') . '&to=' . date('Y-m-d')); ?>">Today</a>
        <a class="link" href="<?php echo url('accounts/reports'); ?>">This month</a>
        <button type="button" class="danger" onclick="window.print()">Print</button>
    </form>

    <p class="sub"><?php echo date("j F Y", strtotime($from)); ?> to <?php echo date("j F Y", strtotime($to)); ?></p>
</section>

<div class="stats">
    <div class="stat">
        <small>Income (BDT)</small>
        <strong><?php echo number_format($total_income); ?></strong>
        <span>paid tickets + kept fees</span>
    </div>
    <div class="stat">
        <small>Expenses (BDT)</small>
        <strong><?php echo number_format($total_expenses); ?></strong>
        <span>all types</span>
    </div>
    <div class="stat">
        <small>Profit (BDT)</small>
        <strong><?php echo number_format($profit); ?></strong>
        <span><?php if ($profit >= 0) { echo "income − expenses"; } else { echo "loss"; } ?></span>
    </div>
    <div class="stat">
        <small>Refunded (BDT)</small>
        <strong><?php echo number_format($refunded); ?></strong>
        <span>returned to passengers</span>
    </div>
</div>

<div class="two-col spaced">
    <section>
        <h3>Income by route</h3>
        <table>
            <thead><tr><th>Route</th><th>Payments</th><th>Income</th></tr></thead>
            <tbody>
                <?php foreach ($by_route as $row): ?>
                    <tr><td><?php echo e($row["name"]); ?></td><td><?php echo $row["payments"]; ?></td><td><?php echo money($row["total"]); ?></td></tr>
                <?php endforeach; ?>
                <?php if (count($by_route) == 0): ?>
                    <tr><td colspan="3" class="empty">No income in this period.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <h3>Income by payment method</h3>
        <table>
            <thead><tr><th>Method</th><th>Payments</th><th>Income</th></tr></thead>
            <tbody>
                <?php foreach ($by_method as $row): ?>
                    <tr><td><?php echo e($row["name"]); ?></td><td><?php echo $row["payments"]; ?></td><td><?php echo money($row["total"]); ?></td></tr>
                <?php endforeach; ?>
                <?php if (count($by_method) == 0): ?>
                    <tr><td colspan="3" class="empty">No income in this period.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>

    <section>
        <h3>Expenses by type</h3>
        <table>
            <thead><tr><th>Type</th><th>Items</th><th>Total</th></tr></thead>
            <tbody>
                <?php foreach ($by_type as $row): ?>
                    <tr><td><?php echo e($row["name"]); ?></td><td><?php echo $row["items"]; ?></td><td><?php echo money($row["total"]); ?></td></tr>
                <?php endforeach; ?>
                <?php if (count($by_type) == 0): ?>
                    <tr><td colspan="3" class="empty">No expenses in this period.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <h3>Profit per bus</h3>
        <table>
            <thead><tr><th>Vehicle</th><th>Income</th><th>Costs</th><th>Profit</th></tr></thead>
            <tbody>
                <?php foreach ($per_bus as $row): ?>
                    <tr>
                        <td><?php echo e($row["number"]); ?> <span class="sub"><?php echo e($row["type"]); ?></span></td>
                        <td><?php echo money($row["income"]); ?></td>
                        <td><?php echo money($row["costs"]); ?></td>
                        <td><b><?php if (($row["income"] - $row["costs"]) < 0) echo "−"; ?><?php echo money(abs($row["income"] - $row["costs"])); ?></b></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<section>
    <h3>Daily closing</h3>
    <p class="sub">Money taken each day by method. The Cash column is what the counter should hand over.</p>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <?php foreach ($methods as $method): ?>
                    <th><?php echo $method; ?></th>
                <?php endforeach; ?>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($daily as $day => $amounts): ?>
                <tr>
                    <td><?php echo date("D, j M Y", strtotime($day)); ?></td>
                    <?php foreach ($methods as $method): ?>
                        <td><?php if (isset($amounts[$method])) { echo money($amounts[$method]); } else { echo "—"; } ?></td>
                    <?php endforeach; ?>
                    <td><b><?php echo money(array_sum($amounts)); ?></b></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($daily) == 0): ?>
                <tr><td colspan="<?php echo count($methods) + 2; ?>" class="empty">No money taken in this period.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
