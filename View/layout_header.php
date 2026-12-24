<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POTHIK - <?php echo e($title); ?></title>
    <link rel="stylesheet" href="<?php echo url('View/style.css'); ?>">
    <?php if (!empty($css)): ?>
        <link rel="stylesheet" href="<?php echo url('View/' . $css); ?>">
    <?php endif; ?>
</head>
<body>
