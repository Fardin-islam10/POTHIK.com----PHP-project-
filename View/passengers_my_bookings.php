<?php foreach ($tables as $heading => $list): ?>
    <section class="spaced">
        <h2><?php echo $heading; ?></h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Trip</th>
                    <th>Seats</th>
                    <th>Amount</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($list as $booking): ?>
                    <?php
                    $payment = $booking["payment_status"] ?? "Unpaid";
                    $can_pay = $booking["status"] != "Cancelled" && in_array($payment, ["Unpaid", "Rejected", "Refunded"]);
                    ?>
                    <tr>
                        <td>BK-<?php echo $booking["id"]; ?></td>
                        <td>
                            <?php echo e($booking["route"]); ?>
                            <span class="sub"><?php echo trip_time($booking["departure"]); ?></span>
                        </td>
                        <td><?php echo e($booking["seat_numbers"]); ?></td>
                        <td><?php echo money($booking["amount"]); ?></td>
                        <?php echo status_cell($payment); ?>
                        <?php echo status_cell($booking["status"]); ?>
                        <td>
                            <form method="post" class="row-actions">
                                <input type="hidden" name="id" value="<?php echo $booking["id"]; ?>">
                                <a class="button light" href="<?php echo url('passengers/ticket?id=' . $booking['id']); ?>">Ticket</a>
                                <?php if ($can_pay): ?>
                                    <a class="button" href="<?php echo url('passengers/payment?id=' . $booking['id']); ?>">Pay</a>
                                <?php endif; ?>
                                <?php if ($booking["can_cancel"]): ?>
                                    <button class="small danger" onclick="return askFirst(this)" data-confirm="Cancel booking BK-<?php echo $booking["id"]; ?>?">Cancel</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (count($list) == 0): ?>
                    <tr><td colspan="7" class="empty">Nothing here yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
<?php endforeach; ?>

<p class="sub">You can cancel a booking until <?php echo $cancel_hours; ?> hours before departure.</p>
