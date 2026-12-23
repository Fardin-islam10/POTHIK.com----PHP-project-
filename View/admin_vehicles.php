<section>
    <h2>Vehicles</h2>

    <form method="post" class="inline-form">
        <input type="text" name="number" placeholder="Number plate">
        <select name="type">
            <option>Bus</option>
            <option>Minibus</option>
            <option>Car</option>
        </select>
        <input type="number" name="seats" min="1" placeholder="Seats">
        <button type="submit" name="add">Add</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Number</th>
                <th>Type</th>
                <th>Seats</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($vehicles as $vehicle): ?>
                <tr>
                    <td><?= e($vehicle["number"]) ?></td>
                    <td><?= e($vehicle["type"]) ?></td>
                    <td><?= e($vehicle["seats"]) ?></td>
                    <?= status_cell($vehicle["status"]) ?>
                    <td><?= row_buttons("vehicles", $vehicle["id"], $vehicle["status"], $vehicle["number"]) ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($vehicles) == 0): ?>
                <tr><td colspan="5" class="empty">No vehicles yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
