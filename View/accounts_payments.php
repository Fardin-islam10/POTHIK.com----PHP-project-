<section>
    <h2>Payments</h2>

    <form method="get" class="inline-form filter-form">
        <input type="hidden" name="url" value="accounts/payments">
        <select name="status" class="filter" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $s): ?>
                <option <?php if ($s == $status) echo "selected"; ?>><?php echo $s; ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <p class="sub">Check each transaction ID against the company's bKash, Nagad or Rocket statement before marking it paid.</p>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Passenger</th>
                <th>Booking</th>
                <th>Method</th>
                <th>Transaction ID</th>
                <th>Amount</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($payments as $payment): ?>
                <tr>
                    <td>
                        PAY-<?php echo $payment["id"]; ?>
                        <span class="sub"><?php echo date("j M, H:i", strtotime($payment["created_at"])); ?></span>
                    </td>
                    <td>
                        <?php echo e($payment["passenger"]); ?>
                        <span class="sub"><?php echo e($payment["phone"]); ?></span>
                    </td>
                    <td>
                        BK-<?php echo $payment["booking_id"]; ?> · <?php echo e($payment["booking_status"]); ?>
                        <span class="sub"><?php echo e($payment["route"]); ?></span>
                    </td>
                    <td><?php echo e($payment["method"]); ?></td>
                    <td>
                        <?php echo e($payment["transaction_id"] ?? "—"); ?>
                        <?php if ($payment["same_trx"] > 0): ?>
                            <span class="flag">Used before</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo money($payment["amount"]); ?></td>
                    <?php echo status_cell($payment["status"]); ?>
                    <td>
                        <?php if ($payment["status"] == "Pending"): ?>
                            <form method="post" class="row-actions">
                                <input type="hidden" name="id" value="<?php echo $payment["id"]; ?>">
                                <button class="small" name="do" value="paid">Mark paid</button>
                                <button class="small danger" name="do" value="reject" onclick="return askFirst(this)" data-confirm="Reject PAY-<?php echo $payment["id"]; ?>?">Reject</button>
                            </form>
                        <?php elseif ($payment["checker"]): ?>
                            <span class="sub">by <?php echo e($payment["checker"]); ?>, <?php echo date("j M", strtotime($payment["checked_at"])); ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($payments) == 0): ?>
                <tr><td colspan="8" class="empty">No payments found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
