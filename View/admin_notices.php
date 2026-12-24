<section>
    <h2>Notices</h2>

    <form method="post" class="inline-form" onsubmit="return checkForm(this)">
        <input type="text" name="title" placeholder="Title">
        <select name="audience">
            <?php foreach ($audiences as $a): ?>
                <option><?php echo $a; ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="message" placeholder="Message">
        <button type="submit" name="add">Post</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>For</th>
                <th>Message</th>
                <th>Date</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($notices as $notice): ?>
                <tr>
                    <td><?php echo e($notice["title"]); ?></td>
                    <td><?php echo e($notice["audience"]); ?></td>
                    <td><?php echo e($notice["message"]); ?></td>
                    <td><?php echo date("Y-m-d", strtotime($notice["created_at"])); ?></td>
                    <td><?php echo row_buttons("notices", $notice["id"], "", $notice["title"]); ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($notices) == 0): ?>
                <tr><td colspan="5" class="empty">No notices yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
