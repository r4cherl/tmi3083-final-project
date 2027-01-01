
<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/db.php';

// Initialise cart for public users and members.
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message = '';

// Add item to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['add_to_cart'])) {

    csrf_check();

    $itemId = filter_var(
        $_POST['item_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    if (!$itemId || $itemId < 1) {
        $message = 'Invalid menu item.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT item_id FROM menu_items
             WHERE item_id = ? AND is_available = 1"
        );
        $stmt->execute([$itemId]);

        if ($stmt->fetch()) {
            $_SESSION['cart'][$itemId] =
                ($_SESSION['cart'][$itemId] ?? 0) + 1;

            header('Location: menu.php?added=1');
            exit;
        } else {
            $message = 'This item is currently unavailable.';
        }
    }
}

// Fetch available menu items and categories
$stmt = $pdo->query(
    "SELECT
        c.category_id,
        c.name AS category_name,
        c.sort_order,
        m.item_id,
        m.name AS item_name,
        m.description,
        m.price
     FROM categories c
     LEFT JOIN menu_items m
        ON c.category_id = m.category_id
        AND m.is_available = 1
     ORDER BY c.sort_order, c.name, m.name"
);

$rows = $stmt->fetchAll();

$categories = [];

foreach ($rows as $row) {
    $categoryId = $row['category_id'];

    if (!isset($categories[$categoryId])) {
        $categories[$categoryId] = [
            'name' => $row['category_name'],
            'items' => []
        ];
    }

    if ($row['item_id'] !== null) {
        $categories[$categoryId]['items'][] = $row;
    }
}

// Count cart quantities
$cartCount = array_sum($_SESSION['cart']);

$added = isset($_GET['added']) && $_GET['added'] === '1';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Our Menu | Fusion by Wazzaabi</title>

<style>
* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    margin: 0;
    background: #FAF7F2;
    color: #003E39;
    font-family: Arial, sans-serif;
}

/* Header */

header {
    background: #003E39;
    color: white;
    padding: 17px 20px;
}

.header-inner {
    max-width: 1100px;
    margin: auto;
}

.brand {
    font-size: 22px;
    font-weight: bold;
    letter-spacing: 1px;
}

.brand small {
    display: block;
    font-size: 10px;
    color: #DCE8D4;
    letter-spacing: 2px;
    margin-top: 4px;
}

/* Main content */

.container {
    max-width: 1100px;
    margin: auto;
    padding: 25px 18px 110px;
}

h1 {
    font-size: 27px;
    margin: 5px 0 8px;
}

.subtitle {
    color: #707A73;
    font-size: 14px;
    margin-bottom: 20px;
}

/* Search */

.search-box {
    width: 100%;
    padding: 13px;
    border: 1px solid #E2E8DF;
    border-radius: 10px;
    background: white;
    font-size: 14px;
    margin-bottom: 20px;
    outline: none;
}

.search-box:focus {
    border-color: #527A3A;
}

/* Main menu layout */

.menu-layout {
    display: flex;
    align-items: stretch;
    gap: 15px;
}

/* Left category sidebar */

.category-nav {
    width: 125px;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    gap: 5px;

    position: sticky;
    top: 10px;
    align-self: flex-start;

    max-height: calc(100vh - 125px);
    overflow-y: auto;

    padding-right: 7px;
}

.category-nav a {
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;

    min-height: 58px;
    padding: 10px 5px;

    background: #EEF2E9;
    color: #234A3F;

    border-radius: 8px;
    text-decoration: none;

    font-size: 11px;
    font-weight: bold;
    line-height: 1.4;

    transition: background 0.2s;
}

.category-nav a:hover,
.category-nav a.active {
    background: #003E39;
    color: white;
}

/* Right menu content */

#menuContent {
    flex: 1;
    min-width: 0;
}

.category-section {
    margin-bottom: 35px;
    scroll-margin-top: 15px;
}

.category-title {
    font-size: 19px;
    margin: 0 0 15px;
    padding-bottom: 10px;
    border-bottom: 1px solid #DCE5D9;
}

/* Two-column food grid */

.product-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 13px;
}

/* Individual food card */

.product-card {
    display: flex;
    flex-direction: column;

    min-width: 0;
    min-height: 175px;

    padding: 13px;
    background: white;
    border-radius: 12px;

    box-shadow: 0 3px 10px rgba(0,62,57,0.06);
}

.product-info {
    display: flex;
    flex-direction: column;
    flex: 1;
    gap: 12px;
}

.product-name {
    font-size: 14px;
    font-weight: bold;
    line-height: 1.4;
    margin: 0;
    overflow-wrap: anywhere;
}

.product-description {
    font-size: 11px;
    color: #707A73;
    line-height: 1.5;
    margin: 6px 0;
}

.product-price {
    font-size: 14px;
    font-weight: bold;
    color: #527A3A;
    margin-top: 10px;
}

/* Add to Cart */

.product-info form {
    margin-top: auto;
}

.add-button {
    display: block;
    width: 100%;

    background: #003E39;
    color: white;

    border: none;
    border-radius: 7px;

    padding: 11px 5px;

    font-size: 11px;
    font-weight: bold;

    cursor: pointer;
    transition: background 0.2s;
}

.add-button:hover {
    background: #002F2B;
}

.add-button:active {
    transform: scale(0.98);
}

/* Feedback messages */

.message {
    padding: 12px;
    background: #E8F1DF;
    color: #285B35;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 15px;
}

.empty-message {
    color: #707A73;
    font-size: 13px;
    padding: 20px;
    text-align: center;
}

/* Bottom navigation */

.bottom-nav {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;

    background: white;

    display: flex;
    justify-content: space-around;

    padding: 12px 5px;
    box-shadow: 0 -3px 15px rgba(0,50,43,0.07);

    z-index: 100;
}

.bottom-nav a {
    color: #707A73;
    text-decoration: none;
    font-size: 12px;
    text-align: center;
    padding: 5px;
}

.bottom-nav a.active {
    color: #003E39;
    font-weight: bold;
}

/* Tablet and desktop */

@media (min-width: 700px) {
    .container {
        padding-top: 35px;
    }

    .category-nav {
        width: 155px;
    }

    .product-grid {
        gap: 16px;
    }

    .product-card {
        min-height: 190px;
        padding: 17px;
    }

    .product-name {
        font-size: 16px;
    }

    .product-description {
        font-size: 13px;
    }

    .product-price {
        font-size: 15px;
    }

    .add-button {
        font-size: 12px;
    }
}

/* Mobile phones */

@media (max-width: 480px) {
    .container {
        padding: 18px 8px 100px;
    }

    .menu-layout {
        gap: 8px;
    }

    .category-nav {
        width: 82px;
        padding-right: 3px;
        gap: 5px;
    }

    .category-nav a {
        min-height: 55px;
        padding: 7px 3px;
        font-size: 10px;
    }

    .product-grid {
        gap: 8px;
    }

    .product-card {
        min-height: 170px;
        padding: 9px;
    }

    .category-title {
        font-size: 16px;
    }

    .product-name {
        font-size: 12px;
    }

    .product-description {
        font-size: 10px;
    }

    .product-price {
        font-size: 12px;
    }

    .add-button {
        font-size: 10px;
        padding: 10px 3px;
    }
}
</style>
</head>

<body>

<header>
    <div class="header-inner">
        <div class="brand">
            FUSION
            <small>BY WAZZAABI</small>
        </div>
    </div>
</header>

<main class="container">

    <h1>Explore Our Menu</h1>

    <p class="subtitle">
        Discover our food and drinks.
    </p>

    <?php if ($added): ?>
        <div class="message">
            Item successfully added to your cart!
        </div>
    <?php endif; ?>

    <?php if ($message): ?>
        <div class="message">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <!-- Search -->
    <input
        type="search"
        id="menuSearch"
        class="search-box"
        placeholder="Search food and drinks..."
        autocomplete="off"
    >

    <div class="menu-layout">

        <!-- Left category sidebar -->

        <nav class="category-nav" aria-label="Menu categories">

            <?php foreach ($categories as $id => $category): ?>

                <?php if (!empty($category['items'])): ?>

                    <a
                        href="#category-<?= (int)$id ?>"
                        data-category-link
                    >
                        <?= e($category['name']) ?>
                    </a>

                <?php endif; ?>

            <?php endforeach; ?>

        </nav>

        <!-- Right menu content -->

        <div id="menuContent">

            <?php foreach ($categories as $id => $category): ?>

                <?php if (!empty($category['items'])): ?>

                    <section
                        class="category-section"
                        id="category-<?= (int)$id ?>"
                        data-category
                    >

                        <h2 class="category-title">
                            <?= e($category['name']) ?>
                        </h2>

                        <div class="product-grid">

                            <?php foreach ($category['items'] as $item): ?>

                                <article
                                    class="product-card"
                                    data-product
                                    data-search="<?= e(strtolower(
                                        $item['item_name'] . ' ' .
                                        ($item['description'] ?? '')
                                    )) ?>"
                                >

                                    <div class="product-info">

                                        <div>
                                            <h3 class="product-name">
                                                <?= e($item['item_name']) ?>
                                            </h3>

                                            <p class="product-description">
                                                <?= e($item['description'] ?? '') ?>
                                            </p>

                                            <div class="product-price">
                                                RM <?= number_format(
                                                    (float)$item['price'], 2
                                                ) ?>
                                            </div>
                                        </div>

                                        <form method="POST" action="menu.php">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e(csrf_token()) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="item_id"
                                                value="<?= (int)$item['item_id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="add_to_cart"
                                                value="1"
                                                class="add-button"
                                            >
                                                + Add to Cart
                                            </button>

                                        </form>

                                    </div>

                                </article>

                            <?php endforeach; ?>

                        </div>

                    </section>

                <?php endif; ?>

            <?php endforeach; ?>

            <p id="noResults" class="empty-message" hidden>
                No matching food or drinks found.
            </p>

        </div>

    </div>

</main>

<!-- Bottom navigation -->

<nav class="bottom-nav">
    <a href="../index.php">Home</a>

    <a href="menu.php" class="active">Menu</a>

    <a href="cart.php">
        Cart (<?= (int)$cartCount ?>)
    </a>

    <a href="../members/dashboard.php">Account</a>
</nav>

<script>
// Search menu items without refreshing the page.

const searchInput = document.getElementById('menuSearch');
const products = document.querySelectorAll('[data-product]');
const sections = document.querySelectorAll('[data-category]');
const noResults = document.getElementById('noResults');

searchInput.addEventListener('input', function () {

    const keyword = this.value.toLowerCase().trim();
    let totalVisible = 0;

    products.forEach(product => {

        const text = product.dataset.search;
        const matches = text.includes(keyword);

        product.hidden = !matches;

        if (matches) {
            totalVisible++;
        }
    });

    sections.forEach(section => {

        const visibleProducts = section.querySelectorAll(
            '[data-product]:not([hidden])'
        );

        section.hidden = visibleProducts.length === 0;
    });

    noResults.hidden = totalVisible > 0;
});

// Highlight the category currently being viewed.
// This does not automatically scroll or switch categories.

const categoryLinks = document.querySelectorAll('[data-category-link]');

const categoryObserver = new IntersectionObserver((entries) => {

    entries.forEach(entry => {

        if (entry.isIntersecting) {

            categoryLinks.forEach(link => {
                link.classList.remove('active');
            });

            const activeLink = document.querySelector(
                `a[href="#${entry.target.id}"]`
            );

            if (activeLink) {
                activeLink.classList.add('active');
            }
        }
    });

}, {
    rootMargin: '-10% 0px -75% 0px'
});

sections.forEach(section => {
    categoryObserver.observe(section);
});
</script>

</body>
</html>
