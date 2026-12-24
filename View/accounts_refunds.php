<section class="spaced">
    <h2>Refunds waiting</h2>
    <p class="sub">
        Paid bookings that were cancelled. A <?= $fee_percent ?>% cancellation fee is kept when the passenger cancelled.
        There is no fee when Pothik cancelled the trip. Admin can change the fee in Settings.
    </p>

    <table>
        <thead>
            <tr>
                <th>Payment</th>
                <th>Passenger</th>
                <th>Booking</th>
                <th>Paid</th>
                <th>Refund</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($due as $payment): ?>
                <?php
                $company_cancelled = $payment["trip_status"] == "Cancelled";
                $fee = $company_cancelled ? 0 : round($payment["amount"] * $fee_percent / 100);
                ?>
                <tr>
                    <td>
                        PAY-<?= $payment["id"] ?>
                        <span class="sub"><?= e($payment["method"]) ?> · <?= e($payment["transaction_id"] ?? "Cash") ?></span>
                    </td>
                    <td>
                        <?= e($payment["passenger"]) ?>
                        <span class="sub"><?= e($payment["phone"]) ?></span>
                    </td>
                    <td>
                        BK-<?= $payment["booking_id"] ?>
                        <span class="sub"><?= e($payment["route"]) ?> · <?= $company_cancelled ? "trip cancelled by Pothik" : "cancelled by passenger" ?></span>
                    </td>
                    <td><?= money($payment["amount"]) ?></td>
                    <td>
                        <?= money($payment["amount"] - $fee) ?>
                        <span class="sub"><?= $fee > 0 ? money($fee) . " fee" : "no fee" ?></span>
                    </td>
                    <td>
                        <form method="post" class="row-actions">
                            <input type="hidden" name="id" value="<?= $payment["id"] ?>">
                            <button class="small" data-confirm="Refund <?= money($payment["amount"] - $fee) ?> for PAY-<?= $payment["id"] ?>?">Refund</button>
                            <?php if ($fee > 0): ?>
                                <button class="small danger" name="no_fee" value="1" data-confirm="Refund the full <?= money($payment["amount"]) ?> with no fee?">Full refund</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($due) == 0): ?>
                <tr><td colspan="6" class="empty">No refunds waiting.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<section>
    <h2>Refunded</h2>

    <table>
        <thead>
            <tr>
                <th>Payment</th>
                <th>Passenger</th>
                <th>Paid</th>
                <th>Returned</th>
                <th>Fee kept</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($done as $payment): ?>
                <tr>
                    <td>PAY-<?= $payment["id"] ?></td>
                    <td><?= e($payment["passenger"]) ?></td>
                    <td><?= money($payment["amount"]) ?></td>
                    <td><?= money($payment["amount"] - $payment["refund_fee"]) ?></td>
                    <td><?= money($payment["refund_fee"]) ?></td>
                    <td>
                        <?= $payment["refunded_at"] ? date("j M Y", strtotime($payment["refunded_at"])) : "—" ?>
                        <?php if ($payment["checker"]): ?>
                            <span class="sub">by <?= e($payment["checker"]) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($done) == 0): ?>
                <tr><td colspan="6" class="empty">No refunds yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
