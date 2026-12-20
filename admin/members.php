<?php

require __DIR__ . '/core.php';

$name = requireAdmin();
$search = trim((string) ($_GET['search'] ?? ''));

// A blank search shows all members. Admin accounts are left out.
$sql = "SELECT user_id, full_name, email, loyalty_points, status, created_at
        FROM users
        WHERE role = 'member'
          AND (full_name LIKE ? OR email LIKE ?)
        ORDER BY user_id DESC";

$members = runQuery($sql, ["%$search%", "%$search%"])->fetchAll();

showHeader('Members', $name);
?>

<form class="tools">
    <input name="search" aria-label="Search members"
           placeholder="Name or email" value="<?= escape($search) ?>">
    <button>Search</button>
</form>

<section class="panel">
    <h2>Registered members · <?= count($members) ?></h2>

    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Points</th>
                    <th>Status</th>
                    <th>Joined</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($members as $member): ?>
                    <tr>
                        <td><?= escape($member['user_id']) ?></td>
                        <td><?= escape($member['full_name']) ?></td>
                        <td><?= escape($member['email']) ?></td>
                        <td><?= escape($member['loyalty_points']) ?></td>
                        <td><?= escape($member['status']) ?></td>
                        <td><?= escape($member['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (!$members): ?>
        <p>No members found. Administrator accounts are excluded.</p>
    <?php endif; ?>
</section>

<?php showFooter(); ?>
