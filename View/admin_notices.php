<section>
    <h2>Notices</h2>

    <form method="post" class="inline-form">
        <input type="text" name="title" placeholder="Title">
        <select name="audience">
            <?php foreach ($audiences as $a): ?>
                <option><?= $a ?></option>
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
                    <td><?= e($notice["title"]) ?></td>
                    <td><?= e($notice["audience"]) ?></td>
                    <td><?= e($notice["message"]) ?></td>
                    <td><?= date("Y-m-d", strtotime($notice["created_at"])) ?></td>
                    <td><?= row_buttons("notices", $notice["id"], "", $notice["title"]) ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($notices) == 0): ?>
                <tr><td colspan="5" class="empty">No notices yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
