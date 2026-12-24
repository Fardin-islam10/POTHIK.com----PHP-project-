<div class="stats">
    <div class="stat">
        <small>Total in <?php echo date("F Y", strtotime("$month-01")); ?></small>
        <strong><?php echo number_format($month_total); ?></strong>
        <span>BDT</span>
    </div>
    <div class="stat">
        <small>Fuel</small>
        <strong><?php echo number_format($by_type["Fuel"] ?? 0); ?></strong>
        <span>BDT</span>
    </div>
    <div class="stat">
        <small>Maintenance</small>
        <strong><?php echo number_format($by_type["Maintenance"] ?? 0); ?></strong>
        <span>BDT</span>
    </div>
    <div class="stat">
        <small>Salary and other</small>
        <strong><?php echo number_format($month_total - ($by_type["Fuel"] ?? 0) - ($by_type["Maintenance"] ?? 0)); ?></strong>
        <span>BDT</span>
    </div>
</div>

<section>
    <h2>Expenses</h2>

    <form method="post" class="inline-form">
        <select name="type">
            <option value="">Type</option>
            <?php foreach ($types as $t): ?>
                <option><?php echo $t; ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="amount" min="1" step="0.01" placeholder="Amount (BDT)">
        <select name="vehicle">
            <option value="">No vehicle</option>
            <?php foreach ($vehicles as $vehicle): ?>
                <option value="<?php echo $vehicle["id"]; ?>"><?php echo e($vehicle["number"]); ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="description" maxlength="200" placeholder="Diesel 60 L, Sayedabad pump" class="grow">
        <input type="date" name="date" value="<?php echo date("Y-m-d"); ?>" max="<?php echo date("Y-m-d"); ?>">
        <button type="submit" name="add">Add</button>
    </form>

    <form method="get" class="inline-form filter-form">
        <input type="hidden" name="url" value="accounts/expenses">
        <input type="month" name="month" value="<?php echo e($month); ?>" class="filter" onchange="this.form.submit()">
        <select name="type" class="filter" onchange="this.form.submit()">
            <option value="">All types</option>
            <?php foreach ($types as $t): ?>
                <option <?php if ($t == $type) echo "selected"; ?>><?php echo $t; ?></option>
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
                    <td><?php echo date("j M Y", strtotime($expense["spent_on"])); ?></td>
                    <td><?php echo e($expense["type"]); ?></td>
                    <td>
                        <?php echo e($expense["description"]); ?>
                        <span class="sub">added by <?php echo e($expense["added_by_name"]); ?></span>
                    </td>
                    <td><?php echo e($expense["vehicle"] ?? "—"); ?></td>
                    <td><?php echo money($expense["amount"]); ?></td>
                    <td><?php echo row_buttons("expenses", $expense["id"], "", "this " . strtolower($expense["type"]) . " expense"); ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (count($expenses) == 0): ?>
                <tr><td colspan="6" class="empty">No expenses for this month.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
