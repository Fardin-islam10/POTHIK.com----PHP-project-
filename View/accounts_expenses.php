<div class="stats">
    <div class="stat">
        <small>Total in <?= date("F Y", strtotime("$month-01")) ?></small>
        <strong><?= number_format($month_total) ?></strong>
        <span>BDT</span>
    </div>
    <div class="stat">
        <small>Fuel</small>
        <strong><?= number_format($by_type["Fuel"] ?? 0) ?></strong>
        <span>BDT</span>
    </div>
    <div class="stat">
        <small>Maintenance</small>
        <strong><?= number_format($by_type["Maintenance"] ?? 0) ?></strong>
        <span>BDT</span>
    </div>
    <div class="stat">
        <small>Salary and other</small>
        <strong><?= number_format($month_total - ($by_type["Fuel"] ?? 0) - ($by_type["Maintenance"] ?? 0)) ?></strong>
        <span>BDT</span>
    </div>
</div>

<section>
    <h2>Expenses</h2>

    <form method="post" class="inline-form">
        <select name="type">
            <option value="">Type</option>
            <?php foreach ($types as $t): ?>
                <option><?= $t ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="amount" min="1" step="0.01" placeholder="Amount (BDT)">
        <select name="vehicle">
            <option value="">No vehicle</option>
            <?php foreach ($vehicles as $vehicle): ?>
                <option value="<?= $vehicle["id"] ?>"><?= e($vehicle["number"]) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="description" maxlength="200" placeholder="Diesel 60 L, Sayedabad pump" class="grow">
        <input type="date" name="date" value="<?= date("Y-m-d") ?>" max="<?= date("Y-m-d") ?>">
        <button type="submit" name="add">Add</button>
    </form>

    <form method="get" class="inline-form filter-form">
        <input type="hidden" name="url" value="accounts/expenses">
        <input type="month" name="month" value="<?= e($month) ?>" class="filter">
        <select name="type" class="filter">
            <option value="">All types</option>
            <?php foreach ($types as $t): ?>
                <option <?= $t == $type ? "selected" : "" ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Description</th>
                <th>Vehicle</th>
                <th>Amount</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($expenses as $expense): ?>
                <tr>
                    <td><?= date("j M Y", strtotime($expense["spent_on"])) ?></td>
                    <td><?= e($expense["type"]) ?></td>
                    <td>
                        <?= e($expense["description"]) ?>
                        <span class="sub">added by <?= e($expense["added_by_name"]) ?></span>
                    </td>
                    <td><?= e($expense["vehicle"] ?? "—") ?></td>
                    <td><?= money($expense["amount"]) ?></td>
                    <td><?= row_buttons("expenses", $expense["id"], "", "this " . strtolower($expense["type"]) . " expense") ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($expenses) == 0): ?>
                <tr><td colspan="6" class="empty">No expenses for this month.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
