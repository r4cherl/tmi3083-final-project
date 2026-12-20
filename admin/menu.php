<?php

require __DIR__ . '/core.php';

$name = requireAdmin();

$sql = "SELECT category_id, name FROM categories ORDER BY sort_order";
$categories = runQuery($sql)->fetchAll(PDO::FETCH_KEY_PAIR);

// An existing ID means we are editing a dish. Zero means a new dish.
$id = (int) ($_POST['id'] ?? $_GET['edit'] ?? 0);
$dish = [];
$error = '';

if ($id) {
    $dish = runQuery('SELECT * FROM menu_items WHERE item_id = ?', [$id])->fetch();

    if (!$dish) {
        redirectTo('menu.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';

    // Keep dishes that are still needed by past orders.
    if ($action === 'delete' && $id) {
        try {
            runQuery('DELETE FROM menu_items WHERE item_id = ?', [$id]);
            $_SESSION['notice'] = 'Dish deleted.';
        } catch (PDOException $errorDetails) {
            if ($errorDetails->getCode() !== '23000') {
                throw $errorDetails;
            }

            $_SESSION['notice'] = 'This dish has linked records. Edit it and untick Available.';
        }

        redirectTo('menu.php');
    }

    // Read the details typed into the form.
    $title = trim((string) ($_POST['name'] ?? ''));
    $price = trim((string) ($_POST['price'] ?? ''));
    $category = (int) ($_POST['category_id'] ?? 0);
    $description = trim((string) ($_POST['description'] ?? ''));
    $available = (int) isset($_POST['is_available']);

    // Prices can have up to eight digits before the decimal point and two after it.
    $validPrice = preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $price);

    if ($title === '' || mb_strlen($title) > 120) {
        $error = 'Enter a dish name of up to 120 characters.';
    } elseif (!isset($categories[$category])) {
        $error = 'Choose a category.';
    } elseif (!$validPrice) {
        $error = 'Enter a non-negative price with up to two decimal places.';
    } elseif (mb_strlen($description) > 2000) {
        $error = 'Keep the description within 2,000 characters.';
    }

    if ($error) {
        // Keep the details so the admin can correct just the mistake.
        $dish = $_POST;
        $dish['is_available'] = $available;
    } else {
        $values = [$title, $category, $price, $description, $available];

        if ($id) {
            $sql = "UPDATE menu_items
                    SET name = ?, category_id = ?, price = ?,
                        description = ?, is_available = ?
                    WHERE item_id = ?";

            $values[] = $id;
        } else {
            $sql = "INSERT INTO menu_items
                        (name, category_id, price, description, is_available)
                    VALUES (?, ?, ?, ?, ?)";
        }

        runQuery($sql, $values);
        $_SESSION['notice'] = $id ? 'Dish updated.' : 'Dish added.';
        redirectTo('menu.php');
    }
}

$dishes = runQuery('SELECT * FROM menu_items ORDER BY category_id, name')->fetchAll();

showHeader('Menu', $name);
?>

<?php if (isset($_SESSION['notice'])): ?>
    <p class="panel"><?= escape($_SESSION['notice']) ?></p>
    <?php unset($_SESSION['notice']); ?>
<?php endif; ?>

<!-- One form handles both adding and editing a dish. -->
<section class="panel">
    <h2><?= $id ? 'Edit dish' : 'Add a dish' ?></h2>

    <?php if ($error): ?>
        <p role="alert"><?= escape($error) ?></p>
    <?php endif; ?>

    <form method="post">
        <?= formToken() ?>
        <input type="hidden" name="id" value="<?= $id ?>">

        <div class="tools">
            <label>
                Dish name
                <input name="name" maxlength="120" required
                       value="<?= escape($dish['name'] ?? '') ?>">
            </label>

            <label>
                Category
                <select name="category_id">
                    <?php foreach ($categories as $key => $label): ?>
                        <?php $selected = ($dish['category_id'] ?? 0) == $key; ?>
                        <option value="<?= $key ?>" <?= $selected ? 'selected' : '' ?>>
                            <?= escape($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Price (RM)
                <input name="price" type="number" min="0" max="99999999.99"
                       step="0.01" required value="<?= escape($dish['price'] ?? '') ?>">
            </label>
        </div>

        <label>
            Description
            <input name="description" maxlength="2000"
                   value="<?= escape($dish['description'] ?? '') ?>">
        </label>

        <div class="tools">
            <label>
                <input type="checkbox" name="is_available"
                       <?= ($dish['is_available'] ?? 1) ? 'checked' : '' ?>>
                Available
            </label>

            <button><?= $id ? 'Save changes' : 'Add dish' ?></button>

            <?php if ($id): ?>
                <a href="menu.php">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="panel">
    <h2>All dishes · <?= count($dishes) ?></h2>
    <input id="search" type="search" placeholder="Find a dish or category" aria-label="Search dishes">

    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($dishes as $row): ?>
                    <tr>
                        <td><?= escape($row['name']) ?></td>
                        <td><?= escape($categories[$row['category_id']]) ?></td>
                        <td><?= money($row['price']) ?></td>
                        <td><?= $row['is_available'] ? 'Available' : 'Sold out' ?></td>
                        <td>
                            <form method="post" class="remove-dish">
                                <?= formToken() ?>
                                <input type="hidden" name="id" value="<?= $row['item_id'] ?>">
                                <a href="?edit=<?= $row['item_id'] ?>">Edit</a>
                                <button class="delete" name="action" value="delete">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
    // Hide dishes that do not match the search.
    document.querySelector('#search').addEventListener('input', function () {
        const search = this.value.toLowerCase();

        for (const row of document.querySelectorAll('tbody tr')) {
            row.hidden = !row.textContent.toLowerCase().includes(search);
        }
    });

    for (const form of document.querySelectorAll('.remove-dish')) {
        form.onsubmit = function () {
            return confirm('Delete this dish and its ingredient links permanently?');
        };
    }
</script>

<?php showFooter(); ?>
