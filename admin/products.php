<?php

if (!defined('ADMIN_PAGE')) {
    exit;
}

// 1. A single button and the bulk buttons use the same update.
function saveMenu($action, $data)
{
    if ($action === 'availability') {
        checkValue(is_bool($data['off']) && is_array($data['ids']));

        $ids = array_unique($data['ids']);

        checkValue(count($ids) > 0 && count($ids) <= 10);

        sort($ids);

        foreach ($ids as $id) {
            wholeNumber($id);

            $sql = "
                SELECT name
                FROM menu_items
                WHERE item_id = ?
                FOR UPDATE
            ";

            $name = runQuery($sql, [$id])->fetchColumn();

            checkValue($name !== false, 'A dish was removed. Reload the menu.');

            $sql = "
                UPDATE menu_items
                SET is_available = ?
                WHERE item_id = ?
            ";

            $change = runQuery($sql, [(int) !$data['off'], $id]);

            if ($change->rowCount()) {
                logActivity(
                    'Availability',
                    $name,
                    $data['off'] ? 'Sold out' : 'Available'
                );
            }
        }

        return;
    }

    $id = $data['id'] ?? 0;

    if ($id) {
        wholeNumber($id);

        $sql = "
            SELECT *
            FROM menu_items
            WHERE item_id = ?
            FOR UPDATE
        ";

        $old = runQuery($sql, [$id])->fetch();

        checkValue($old, 'This dish no longer exists.');
    }

    // 2. Keep dishes linked to orders or recipes.
    if ($action === 'delete') {
        checkValue($id);

        foreach (['order_items', 'menu_item_ingredients'] as $table) {
            $sql = "
                SELECT COUNT(*)
                FROM $table
                WHERE item_id = ?
            ";

            $used = runQuery($sql, [$id])->fetchColumn();

            checkValue(
                !$used,
                'This dish is linked to a sale or recipe. Mark it sold out instead.'
            );
        }

        $sql = "
            DELETE FROM menu_items
            WHERE item_id = ?
        ";

        runQuery($sql, [$id]);

        logActivity('Menu', $old['name'], 'Deleted');

        return;
    }

    // 3. Check the dish details before adding or updating it.
    $name = cleanText($data['name'], 120);

    $sql = "
        SELECT category_id
        FROM categories
        WHERE name = ?
    ";

    $category = runQuery($sql, [$data['category']])->fetchColumn();

    checkValue($category && is_bool($data['off']));

    $price = decimalNumber($data['price']);

    $values = [
        $name,
        $category,
        $price,
        (int) !$data['off'],
        cleanText($data['description'], 5000, false)
    ];

    if (!$id) {
        $sql = "
            INSERT INTO menu_items (
                name,
                category_id,
                price,
                is_available,
                description
            )
            VALUES (?, ?, ?, ?, ?)
        ";

        runQuery($sql, $values);

        logActivity('Menu', $name, 'Added at RM ' . $price);

        return;
    }

    $values[] = $id;

    $sql = "
        UPDATE menu_items
        SET
            name = ?,
            category_id = ?,
            price = ?,
            is_available = ?,
            description = ?
        WHERE item_id = ?
    ";

    runQuery($sql, $values);

    if ((float) $old['price'] !== $price) {
        logActivity(
            'Price',
            $name,
            money($old['price']) . ' to ' . money($price)
        );
    }

    if ((int) $old['is_available'] !== $values[3]) {
        logActivity(
            'Availability',
            $name,
            $data['off'] ? 'Sold out' : 'Available'
        );
    }

    logActivity('Menu', $name, 'Edited dish');
}

// 4. Check whether someone else has changed the stock.
function saveStock($action, $data)
{
    $id = $data['id'] ?? 0;
    $linked = false;

    if ($id) {
        wholeNumber($id);

        $sql = "
            SELECT *
            FROM ingredients
            WHERE ingredient_id = ?
            FOR UPDATE
        ";

        $row = runQuery($sql, [$id])->fetch();

        checkValue(
            $row && (float) $row['stock_qty'] === (float) $data['previous'],
            'Stock changed since this page opened. Reload first.'
        );

        $sql = "
            SELECT COUNT(*)
            FROM menu_item_ingredients
            WHERE ingredient_id = ?
        ";

        $linked = runQuery($sql, [$id])->fetchColumn();
    }

    // 5. Keep ingredients that are still used in a recipe.
    if ($action === 'archive') {
        checkValue($id && is_bool($data['remove']));

        checkValue(
            !$linked || !$data['remove'],
            'This ingredient is used in a recipe. Remove that link before archiving.'
        );

        $sql = "
            UPDATE ingredients
            SET archived = ?
            WHERE ingredient_id = ?
        ";

        runQuery($sql, [(int) $data['remove'], $id]);

        logActivity(
            'Stock',
            $row['name'],
            $data['remove'] ? 'Archived' : 'Restored'
        );

        return;
    }

    checkValue(!$id || !$row['archived']);

    $amount = decimalNumber($data['amount']);

    // 6. Change the quantity without changing the other details.
    if ($action === 'adjust') {
        checkValue(
            $id && ($row['unit'] !== 'pcs' || floor($amount) === $amount)
        );

        $sql = "
            UPDATE ingredients
            SET stock_qty = ?
            WHERE ingredient_id = ?
        ";

        runQuery($sql, [$amount, $id]);

        logActivity(
            'Stock',
            $row['name'],
            $row['stock_qty'] . ' to ' . $amount . ' ' . $row['unit']
        );

        return;
    }

    // 7. Check the unit and minimum before saving the ingredient.
    $name = cleanText($data['name'], 60);
    $unit = cleanText($data['unit'], 20);
    $minimum = decimalNumber($data['minimum']);

    checkValue(
        in_array($unit, ['kg', 'g', 'pcs', 'L', 'ml'], true) || ($id &&
            $unit === $row['unit'])
    );

    checkValue(
        !$linked || $unit === $row['unit'],
        'A recipe uses this unit. Update the recipe first.'
    );

    checkValue(
        $minimum > 0 &&
            ($unit !== 'pcs' || (floor($amount) === $amount &&
            floor($minimum) === $minimum))
    );

    if ($id) {
        $sql = "
            UPDATE ingredients
            SET
                name = ?,
                stock_qty = ?,
                min_qty = ?,
                unit = ?
            WHERE ingredient_id = ?
        ";

        runQuery($sql, [$name, $amount, $minimum, $unit, $id]);
    } else {
        $sql = "
            INSERT INTO ingredients (
                name,
                stock_qty,
                min_qty,
                unit
            )
            VALUES (?, ?, ?, ?)
        ";

        runQuery($sql, [$name, $amount, $minimum, $unit]);
    }

    logActivity(
        'Stock',
        $name,
        ($id ? 'Edited' : 'Added') . " · $amount $unit · Minimum $minimum"
    );
}
