<section>
    <h2>Complaints</h2>

    <form method="get" class="inline-form filter-form">
        <input type="hidden" name="url" value="admin/complaints">
        <select name="status" class="filter">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $s): ?>
                <option <?= $s == $status ? "selected" : "" ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <table>
        <thead>
            <tr>
                <th>From</th>
                <th>Subject</th>
                <th>Date</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($complaints as $complaint): ?>
                <tr>
                    <td>
                        <?= e($complaint["sender"]) ?>
                        <span class="sub"><?= e($complaint["role"]) ?></span>
                    </td>
                    <td><?= e($complaint["subject"]) ?></td>
                    <td><?= date("Y-m-d", strtotime($complaint["created_at"])) ?></td>
                    <?= status_cell($complaint["status"]) ?>
                    <td><?= row_buttons("complaints", $complaint["id"], $complaint["status"], "Complaint from " . $complaint["sender"]) ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($complaints) == 0): ?>
                <tr><td colspan="5" class="empty">No complaints found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
