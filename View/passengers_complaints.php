<section>
    <h2>Complaints</h2>

    <form method="post" class="inline-form" onsubmit="return checkForm(this)">
        <input type="text" name="subject" maxlength="200" placeholder="What went wrong? e.g. Bus left 40 minutes late" class="grow">
        <button type="submit">Send</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Complaint</th>
                <th>Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($complaints as $complaint): ?>
                <tr>
                    <td><?php echo e($complaint["subject"]); ?></td>
                    <td><?php echo date("Y-m-d", strtotime($complaint["created_at"])); ?></td>
                    <?php echo status_cell($complaint["status"]); ?>
                </tr>
            <?php endforeach; ?>

            <?php if (count($complaints) == 0): ?>
                <tr><td colspan="3" class="empty">You have not sent any complaints.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
