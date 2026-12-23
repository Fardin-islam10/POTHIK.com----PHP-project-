<?php
// Start of every panel page.
// Passed by Controller::render(): $title, optional $css
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POTHIK - <?= e($title) ?></title>
    <link rel="stylesheet" href="<?= url('views/style.css') ?>">
    <?php if (!empty($css)): ?>
        <link rel="stylesheet" href="<?= url('views/' . $css) ?>">
    <?php endif; ?>
</head>
<body>
