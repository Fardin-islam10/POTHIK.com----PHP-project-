<section>
    <h2>Payments</h2>

    <form method="get" class="inline-form filter-form">
        <input type="hidden" name="url" value="accounts/payments">
        <select name="status" class="filter">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $s): ?>
                <option <?= $s == $status ? "selected" : "" ?>><?= $s ?></option>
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
                        PAY-<?= $payment["id"] ?>
                        <span class="sub"><?= date("j M, H:i", strtotime($payment["created_at"])) ?></span>
                    </td>
                    <td>
                        <?= e($payment["passenger"]) ?>
                        <span class="sub"><?= e($payment["phone"]) ?></span>
                    </td>
                    <td>
                        BK-<?= $payment["booking_id"] ?> · <?= e($payment["booking_status"]) ?>
                        <span class="sub"><?= e($payment["route"]) ?></span>
                    </td>
                    <td><?= e($payment["method"]) ?></td>
                    <td>
                        <?= e($payment["transaction_id"] ?? "—") ?>
                        <?php if ($payment["same_trx"] > 0): ?>
                            <span class="flag">Used before</span>
                        <?php endif; ?>
                    </td>
                    <td><?= money($payment["amount"]) ?></td>
                    <?= status_cell($payment["status"]) ?>
                    <td>
                        <?php if ($payment["status"] == "Pending"): ?>
                            <form method="post" class="row-actions">
                                <input type="hidden" name="id" value="<?= $payment["id"] ?>">
                                <button class="small" name="do" value="paid">Mark paid</button>
                                <button class="small danger" name="do" value="reject" data-confirm="Reject PAY-<?= $payment["id"] ?>?">Reject</button>
                            </form>
                        <?php elseif ($payment["checker"]): ?>
                            <span class="sub">by <?= e($payment["checker"]) ?>, <?= date("j M", strtotime($payment["checked_at"])) ?></span>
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
