<section>
    <h2>Settings</h2>

    <form method="post" class="stacked-form" onsubmit="return checkForm(this)">
        <label>Company name
            <input type="text" name="company" value="<?php echo e($settings["company_name"]); ?>">
        </label>
        <label>Support phone
            <input type="text" name="phone" value="<?php echo e($settings["support_phone"]); ?>">
        </label>
        <label>Cancel booking before (hours)
            <input type="number" name="cancel_hours" min="0" value="<?php echo e($settings["cancel_hours"]); ?>">
        </label>
        <label>Max seats per booking
            <input type="number" name="max_seats" min="1" value="<?php echo e($settings["max_seats"]); ?>">
        </label>
        <label>Cancellation fee kept on refunds (%)
            <input type="number" name="cancel_fee" min="0" max="100" value="<?php echo e($settings["cancel_fee"]); ?>">
        </label>
        <button type="submit">Save settings</button>
    </form>
</section>
