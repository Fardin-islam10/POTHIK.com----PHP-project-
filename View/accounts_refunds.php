<section class="spaced">
    <h2>Refunds waiting</h2>
    <p class="sub">
        Paid bookings that were cancelled. A <?php echo $fee_percent; ?>% cancellation fee is kept when the passenger cancelled.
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
                if ($company_cancelled) {
                    $fee = 0;
                } else {
                    $fee = round($payment["amount"] * $fee_percent / 100);
                }
                ?>
                <tr>
                    <td>
                        PAY-<?php echo $payment["id"]; ?>
                        <span class="sub"><?php echo e($payment["method"]); ?> · <?php echo e($payment["transaction_id"] ?? "Cash"); ?></span>
                    </td>
                    <td>
                        <?php echo e($payment["passenger"]); ?>
                        <span class="sub"><?php echo e($payment["phone"]); ?></span>
                    </td>
                    <td>
                        BK-<?php echo $payment["booking_id"]; ?>
                        <span class="sub"><?php echo e($payment["route"]); ?> · <?php if ($company_cancelled) { echo "trip cancelled by Pothik"; } else { echo "cancelled by passenger"; } ?></span>
                    </td>
                    <td><?php echo money($payment["amount"]); ?></td>
                    <td>
                        <?php echo money($payment["amount"] - $fee); ?>
                        <span class="sub"><?php if ($fee > 0) { echo money($fee) . " fee"; } else { echo "no fee"; } ?></span>
                    </td>
                    <td>
                        <form method="post" class="row-actions">
                            <input type="hidden" name="id" value="<?php echo $payment["id"]; ?>">
                            <button class="small" onclick="return askFirst(this)" data-confirm="Refund <?php echo money($payment["amount"] - $fee); ?> for PAY-<?php echo $payment["id"]; ?>?">Refund</button>
                            <?php if ($fee > 0): ?>
                                <button class="small danger" name="no_fee" value="1" onclick="return askFirst(this)" data-confirm="Refund the full <?php echo money($payment["amount"]); ?> with no fee?">Full refund</button>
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
                    <td>PAY-<?php echo $payment["id"]; ?></td>
                    <td><?php echo e($payment["passenger"]); ?></td>
                    <td><?php echo money($payment["amount"]); ?></td>
                    <td><?php echo money($payment["amount"] - $payment["refund_fee"]); ?></td>
                    <td><?php echo money($payment["refund_fee"]); ?></td>
                    <td>
                        <?php if ($payment["refunded_at"]) { echo date("j M Y", strtotime($payment["refunded_at"])); } else { echo "—"; } ?>
                        <?php if ($payment["checker"]): ?>
                            <span class="sub">by <?php echo e($payment["checker"]); ?></span>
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
