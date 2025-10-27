<?php
$title = $title ?? 'LONTAR';
$vf    = $GLOBALS['__viewFile'] ?? null;
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

  <style>
    body {
      background: #0b1220;
      color: #e6edf3;
    }

    .navbar {
      background: #111827;
    }

    .card {
      background: #111827;
      border: 1px solid #1f2937;
    }

    a {
      color: #93c5fd;
    }

    .form-control,
    .form-select {
      background: #ffffff;
      color: #000000;
      border-color: #ced4da;
    }

    .form-control:focus,
    .form-select:focus {
      background: #ffffff;
      color: #000000;
      border-color: #80bdff;
      box-shadow: 0 0 0 .2rem rgba(0, 123, 255, .25);
    }

    label {
      color: #e6edf3;
    }

    .btn-primary {
      background: #2563eb;
      border-color: #2563eb;
    }

    .card h1,
    .card h5,
    .card .h5,
    .card .h4 {
      color: #ffffff;
    }

    .card label {
      color: #e6edf3;
    }

    .badge.bg-purple {
      background-color: #6f42c1;
      color: #fff;
    }

    .badge.bg-dark-green {
      background-color: #0f5132;
      color: #fff;
    }

    .badge.bg-dark-red {
      background-color: #842029;
      color: #fff;
    }

    .dropdown-menu.bg-dark.text-light {
      color: #f8f9fa !important;
    }

    .dropdown-menu.bg-dark.text-light a {
      color: #f8f9fa !important;
    }

    .dropdown-menu.bg-dark.text-light .text-muted {
      color: #bdbdbd !important;
    }
  </style>


</head>

<body>
  <?php include __DIR__ . '/../partials/nav.php'; ?>



  <main class="container py-4">
    <?php if (!empty($error)): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <?php

    // var_dump($vf);
    // ✅ load the actual view
    if (!empty($vf) && file_exists($vf)) {
      include $vf;
    } else {
      echo "<div class='alert alert-warning'>View not found: " . e($vf ?? 'undefined') . "</div>";
    }
    ?>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>