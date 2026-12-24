<section>
    <h2>Routes</h2>

    <form method="post" class="inline-form" onsubmit="return checkForm(this)">
        <input type="text" name="from" placeholder="From">
        <input type="text" name="to" placeholder="To">
        <input type="number" name="fare" min="1" placeholder="Fare (BDT)">
        <button type="submit" name="add">Add</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>From</th>
                <th>To</th>
                <th>Fare</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($routes as $route): ?>
                <?php $name = $route["from_place"] . " → " . $route["to_place"]; ?>
                <tr>
                    <td><?php echo e($route["from_place"]); ?></td>
                    <td><?php echo e($route["to_place"]); ?></td>
                    <td><?php echo money($route["fare"]); ?></td>
                    <td><?php echo row_buttons("routes", $route["id"], "", $name); ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($routes) == 0): ?>
                <tr><td colspan="4" class="empty">No routes yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
