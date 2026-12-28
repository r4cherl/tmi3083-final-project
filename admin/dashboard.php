<?php
require __DIR__.'/core.php';
requireAdmin();
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="token" content="<?= escape($_SESSION['csrf']) ?>">
<title>FusionConnect · Admin</title>
<link rel="stylesheet" href="style.css"></head><body>

<aside id=side></aside><main><div class=bar><button id=hamb aria-label="Open navigation" onclick="side.classList.add('open')"></button><strong>Admin dashboard</strong><span style="margin-left:auto" class=badge><span id="connection">Connecting…</span></span></div><article id=view></article></main><dialog id=modal></dialog><div id=toast role=status></div>

<form id="signout" method="post" action="logout.php" hidden><?= formToken() ?></form>
<script src="../staff/live.js"></script>
<script src="js/chart.umd.js"></script>
<script src="js/dashboard.js"></script>
<script src="js/manage.js"></script>
<script src="js/reports.js"></script>
<script>connect(5000)</script></body></html>