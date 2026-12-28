<?php

if (!defined('ADMIN_PAGE')) {
    exit;
}

// 1. Convert a restaurant time to minutes after midnight.
function minuteOfDay($time)
{
    checkValue(
        is_string($time) && preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/D', $time)
    );

    return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
}

// 2. Count how many seats are in use as groups arrive and leave.
function busiestMoment($date, $start, $end, $skip = 0)
{
    $sql = "
        SELECT
            reserve_time,
            duration_minutes,
            pax
        FROM reservations
        WHERE reserve_date = ?
          AND reservation_id <> ?
          AND status IN ('approved', 'arrived', 'completed')
        FOR UPDATE
    ";

    $changes = [];

    foreach (runQuery($sql, [$date, $skip]) as $group) {
        $from = minuteOfDay(substr($group['reserve_time'], 0, 5));
        $to = min($end, $from + $group['duration_minutes']);
        $from = max($start, $from);

        if ($from >= $to) {
            continue;
        }

        $changes[$from] = ($changes[$from] ?? 0) + $group['pax'];
        $changes[$to] = ($changes[$to] ?? 0) - $group['pax'];
    }

    ksort($changes);
    $busy = 0;
    $peak = 0;

    foreach ($changes as $change) {
        $busy += $change;
        $peak = max($peak, $busy);
    }

    return $peak;
}

// 3. Make sure the new seating limit still fits existing bookings.
function saveHours($data)
{
    $start = minuteOfDay($data['open']);
    $end = minuteOfDay($data['close']);
    $duration = wholeNumber($data['duration'], 1439);
    $capacity = wholeNumber($data['capacity']);

    checkValue(
        $end - $start >= $duration,
        'Allow time for a full visit before closing.'
    );

    checkValue(in_array($data['step'], [15, 30, 60], true));

    $days = $data['closed'];

    checkValue(is_array($days) && count($days) <= 7);

    foreach ($days as $day) {
        checkValue(is_int($day) && $day >= 0 && $day <= 6);
    }

    $sql = "
        SELECT DISTINCT reserve_date
        FROM reservations
        WHERE reserve_date >= CURRENT_DATE
    ";

    $dates = runQuery($sql)->fetchAll(PDO::FETCH_COLUMN);

    foreach ($dates as $date) {
        $first = $date === date('Y-m-d') ? minuteOfDay(date('H:i')) : 0;

        checkValue(
            busiestMoment($date, $first, 1440) <= $capacity,
            "Existing bookings exceed the limit on $date."
        );
    }

    $sql = "
        UPDATE admin_booking_settings
        SET
            opens = ?,
            closes = ?,
            step_minutes = ?,
            duration_minutes = ?,
            capacity = ?,
            closed_days = ?
        WHERE id = 1
    ";

    runQuery(
        $sql,
        [
            $data['open'],
            $data['close'],
            $data['step'],
            $duration,
            $capacity,
            implode(',', $days)
        ]
    );

    logActivity(
        'Reservation',
        'Booking settings',
        $data['open'] . ' to ' . $data['close'] . " · $capacity seats"
    );
}

// 4. Recheck the whole visit when a booking is added, moved or approved.
function checkSlot($settings, $day, $time, $people, $skip)
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $day);

    checkValue(
        $date && $date->format('Y-m-d') === $day,
        'Choose a valid date.'
    );

    $start = minuteOfDay($time);
    $end = $start + $settings['duration_minutes'];

    checkValue(
        "$day $time" >= date('Y-m-d H:i'),
        'That start time has passed.'
    );

    checkValue(
        !in_array($date->format('w'), explode(',', $settings['closed_days']), true),
        'The restaurant is closed on this day.'
    );

    checkValue(
        $start >= minuteOfDay(substr($settings['opens'], 0, 5)) &&
            $end <= minuteOfDay(substr($settings['closes'], 0, 5)),
        'Choose a time within opening hours.'
    );

    $free = $settings['capacity'] - busiestMoment($day, $start, $end, $skip);

    checkValue(
        $people <= $free,
        'Not enough seats for the full visit. Try a different time.'
    );
}

function saveReservation($action, $data)
{
    global $pdo;

    // 5. Check one booking at a time so two admins cannot take the same seats.
    $sql = "
        SELECT *
        FROM admin_booking_settings
        WHERE id = 1
        FOR UPDATE
    ";

    $settings = runQuery($sql)->fetch();

    checkValue($settings, 'Import the V10 database update first.');

    if ($action === 'settings') {
        saveHours($data);

        return;
    }

    $id = $data['key'] ?? 0;

    if ($id) {
        wholeNumber($id);

        $sql = "
            SELECT *
            FROM reservations
            WHERE reservation_id = ?
            FOR UPDATE
        ";

        $old = runQuery($sql, [$id])->fetch();

        checkValue(
            $old && $old['status'] === $data['expected'],
            'This booking changed. Refresh before editing.'
        );
    }

    // 6. Allow only the next valid steps for this booking.
    if ($action === 'status') {
        checkValue($id);

        $choices = [
            'pending' => ['approved', 'rejected', 'cancelled'],
            'approved' => ['arrived', 'no_show', 'cancelled'],
            'arrived' => ['completed']
        ];

        $next = $data['next'];

        checkValue(
            in_array($next, $choices[$old['status']] ?? [], true),
            'Invalid status change.'
        );

        $duration = $old['duration_minutes'];

        if ($next === 'approved') {
            checkSlot(
                $settings,
                $old['reserve_date'],
                substr($old['reserve_time'], 0, 5),
                $old['pax'],
                $id
            );

            $duration = $settings['duration_minutes'];
        }

        if (in_array($next, ['arrived', 'no_show'], true)) {
            checkValue(
                $old['reserve_date'] . ' ' . $old['reserve_time'] <= date('Y-m-d H:i:s'),
                'This visit has not started yet.'
            );
        }

        $sql = "
            UPDATE reservations
            SET
                status = ?,
                duration_minutes = ?
            WHERE reservation_id = ?
        ";

        // Return unused ingredients when a booking with an unstarted meal is cancelled.
        $linked = runQuery("SELECT order_id,order_status FROM orders
            WHERE reservation_id=? AND order_status<>'cancelled' FOR UPDATE", [$id]);
        foreach ($linked->fetchAll() as $meal) {
            if (in_array($next, ['cancelled','rejected','no_show'], true)) {
                if ($meal['order_status']==='received') cancelUnstartedOrder($meal['order_id']);
                else checkValue($next==='no_show','The kitchen has started this meal. Check with staff.');
            }
            if ($next==='completed') {
                checkValue(in_array($meal['order_status'],['ready','completed'],true), 'Finish the meal in the kitchen first.');
            }
        }
        runQuery($sql, [$next, $duration, $id]);

        logActivity('Reservation', "Booking #$id", $next);

        return;
    }

    // 7. Check the contact details and seats before saving.
    $name = cleanText($data['name'], 75);
    $phone = cleanText($data['phone'], 22);

    checkValue(
        preg_match('/^[+]?[0-9 ()-]+$/D', $phone) &&
            strlen(preg_replace('/\D/', '', $phone)) >= 7,
        'Enter a valid contact number.'
    );

    $source = $data['source'];

    checkValue(
        in_array($source, ['Website', 'Phone', 'WhatsApp', 'Walk-in'], true)
    );

    $pax = wholeNumber($data['guests']);
    checkSlot($settings, $data['date'], $data['time'], $pax, $id);

    $values = [
        $name,
        $phone,
        $source,
        $data['date'],
        $data['time'],
        $pax,
        cleanText($data['note'], 255, false),
        $settings['duration_minutes']
    ];

    if ($id) {
        checkValue(in_array($old['status'], ['pending', 'approved'], true));

        $values[] = $id;

        $sql = "
            UPDATE reservations
            SET
                guest_name = ?,
                guest_phone = ?,
                booking_source = ?,
                reserve_date = ?,
                reserve_time = ?,
                pax = ?,
                notes = ?,
                duration_minutes = ?
            WHERE reservation_id = ?
        ";

        runQuery($sql, $values);
        if ($old['reserve_date'] !== $data['date'] || substr($old['reserve_time'],0,5) !== $data['time']) {
            checkValue(!runQuery("SELECT 1 FROM orders WHERE reservation_id=? AND order_status NOT IN ('received','cancelled')",[$id])->fetchColumn(),
                'This pre-order is already in progress.');
            runQuery("UPDATE orders SET pickup_time=TIMESTAMP(?,?) WHERE reservation_id=? AND order_status='received'",
                [$data['date'],$data['time'],$id]);
        }
    } else {
        $sql = "
            INSERT INTO reservations (
                guest_name,
                guest_phone,
                booking_source,
                reserve_date,
                reserve_time,
                pax,
                notes,
                duration_minutes
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ";

        runQuery($sql, $values);

        $id = $pdo->lastInsertId();
    }

    logActivity(
        'Reservation',
        "Booking #$id",
        $data['date'] . ' ' . $data['time'] . " · $pax guests"
    );
}
