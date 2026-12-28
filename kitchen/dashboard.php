<?php
require __DIR__.'/core.php';
requireKitchen();
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="token" content="<?= escape($_SESSION['csrf']) ?>">
<title>FusionConnect · Kitchen</title>
<link rel="stylesheet" href="style.css"></head><body>

<header id=bar></header><main id=screenView></main><dialog id=modal></dialog><div id=toast role=status></div>
<div id="connection" style="text-align:center">Connecting…</div>
<form id="signout" method="post" action="logout.php" hidden><?= formToken() ?></form>
<script src="../staff/live.js"></script>
<script src="kitchen.js"></script>
<script>connect(2000)</script></body></html>