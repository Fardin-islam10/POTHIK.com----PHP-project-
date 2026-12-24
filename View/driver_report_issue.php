<section class="spaced">
    <h2>Report an issue</h2>

    <form method="post" class="inline-form" onsubmit="return checkForm(this)">
        <select name="type">
            <option value="">Type of issue</option>
            <?php foreach ($types as $type): ?>
                <option><?php echo $type; ?></option>
            <?php endforeach; ?>
        </select>
        <select name="vehicle">
            <option value="">No vehicle</option>
            <?php foreach ($vehicles as $vehicle): ?>
                <option value="<?php echo $vehicle["id"]; ?>" <?php if ($vehicle["id"] == $chosen_vehicle) echo "selected"; ?>><?php echo e($vehicle["number"]); ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="details" maxlength="150" placeholder="What happened? Engine overheating near Comilla" class="grow">
        <button type="submit">Send</button>
    </form>

    <p class="sub">For an emergency, call the office first, then report it here.</p>
</section>

<section>
    <h2>My reports</h2>

    <table>
        <thead>
            <tr>
                <th>Report</th>
                <th>Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reports as $report): ?>
                <tr>
                    <td><?php echo e($report["subject"]); ?></td>
                    <td><?php echo date("Y-m-d", strtotime($report["created_at"])); ?></td>
                    <?php echo status_cell($report["status"]); ?>
                </tr>
            <?php endforeach; ?>

            <?php if (count($reports) == 0): ?>
                <tr><td colspan="3" class="empty">You have not reported any issues.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
