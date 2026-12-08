<?php
declare(strict_types=1);

function dentist_has_opening(array $hours, array $busy): bool
{
    usort($busy, static fn(array $a, array $b): int => strcmp($a['start_time'] ?? '', $b['start_time'] ?? ''));

    foreach ($hours as $shift) {
        $cursor = $shift['start_time'];
        foreach ($busy as $period) {
            if ($period['start_time'] === null) return false;
            if ($period['end_time'] === null || $period['end_time'] <= $cursor) continue;
            if ($period['start_time'] > $cursor) return true;
            $cursor = $period['end_time'];
            if ($cursor >= $shift['end_time']) break;
        }
        if ($cursor < $shift['end_time']) return true;
    }

    return false;
}

function available_dentists(PDO $pdo, string $date): array
{
    return dentist_openings_by_date($pdo, $date, $date)[$date] ?? [];
}

function available_appointment_times(PDO $pdo, string $date, int $dentist, int $service): array
{
    $day = new DateTimeImmutable($date, new DateTimeZone('Asia/Manila'));
    $query = $pdo->prepare(
        'SELECT s.start_time, s.end_time, s.slot_minutes, service.duration_minutes
         FROM dentist_schedules s
         JOIN dentists d ON d.id = s.dentist_id AND d.is_active = 1
         JOIN dental_services service ON service.id = ? AND service.is_active = 1
         WHERE s.dentist_id = ? AND s.day_of_week = ? AND s.is_active = 1'
    );
    $query->execute([$service, $dentist, (int)$day->format('w')]);
    $shifts = $query->fetchAll();
    if (!$shifts) return [];

    $query = $pdo->prepare(
        "SELECT start_time, end_time FROM unavailable_slots
         WHERE unavailable_date = ? AND (dentist_id = ? OR dentist_id IS NULL)
         UNION ALL
         SELECT start_time, end_time FROM appointments
         WHERE appointment_date = ? AND dentist_id = ? AND status IN ('Pending','Approved')"
    );
    $query->execute([$date, $dentist, $date, $dentist]);
    $busy = [];
    foreach ($query->fetchAll() as $period) {
        if ($period['start_time'] === null) return [];
        if ($period['end_time'] !== null) {
            $busy[] = [
                $day->modify($period['start_time'])->getTimestamp(),
                $day->modify($period['end_time'])->getTimestamp(),
            ];
        }
    }

    $times = [];
    foreach ($shifts as $shift) {
        $start = $day->modify($shift['start_time'])->getTimestamp();
        $finish = $day->modify($shift['end_time'])->getTimestamp();
        $start = (int)ceil($start / 60) * 60;
        $finish = min($finish, $day->modify('+1 day')->getTimestamp() - 1);
        $duration = max(1, (int)$shift['duration_minutes']) * 60;
        $step = max(1, (int)$shift['slot_minutes']) * 60;
        for (; $start + $duration <= $finish; $start += $step) {
            foreach ($busy as [$busyStart, $busyEnd]) {
                if ($start < $busyEnd && $start + $duration > $busyStart) continue 2;
            }
            $time = $day->setTimestamp($start);
            $times[$time->format('H:i')] = ['value' => $time->format('H:i'), 'label' => $time->format('g:i A')];
        }
    }
    ksort($times);
    return array_values($times);
}

function dentist_openings_by_date(PDO $pdo, string $firstDate, string $lastDate): array
{
    $timezone = new DateTimeZone('Asia/Manila');
    $first = new DateTimeImmutable($firstDate, $timezone);
    $last = new DateTimeImmutable($lastDate, $timezone);
    $query = $pdo->prepare(
        "SELECT d.id, CONCAT(d.first_name, ' ', d.last_name) AS name, s.day_of_week, s.start_time, s.end_time
         FROM dentists d
         JOIN dentist_schedules s ON s.dentist_id = d.id
         WHERE d.is_active = 1 AND s.is_active = 1
         ORDER BY d.last_name, d.first_name, d.id"
    );
    $query->execute();
    $weekly = [];
    foreach ($query->fetchAll() as $shift) {
        $day = (int)$shift['day_of_week'];
        $id = $shift['id'];
        $weekly[$day][$id]['name'] = $shift['name'];
        $weekly[$day][$id]['hours'][] = $shift;
    }
    if (!$weekly) return [];

    $query = $pdo->prepare(
        "SELECT unavailable_date AS booking_date, dentist_id, start_time, end_time FROM unavailable_slots
         WHERE unavailable_date BETWEEN ? AND ?
         UNION ALL
         SELECT appointment_date AS booking_date, dentist_id, start_time, end_time FROM appointments
         WHERE appointment_date BETWEEN ? AND ? AND status IN ('Pending', 'Approved')"
    );
    $query->execute([$firstDate, $lastDate, $firstDate, $lastDate]);
    $clinicBlocks = $dentistBusy = [];
    foreach ($query->fetchAll() as $period) {
        $date = $period['booking_date'];
        if ($period['dentist_id'] === null) {
            $clinicBlocks[$date][] = $period;
        } else {
            $dentistBusy[$date][$period['dentist_id']][] = $period;
        }
    }

    $results = [];
    for ($day = $first; $day <= $last; $day = $day->modify('+1 day')) {
        $date = $day->format('Y-m-d');
        foreach ($weekly[(int)$day->format('w')] ?? [] as $id => $dentist) {
            $busy = array_merge($clinicBlocks[$date] ?? [], $dentistBusy[$date][$id] ?? []);
            if (dentist_has_opening($dentist['hours'], $busy)) {
                $results[$date][] = ['id' => (int)$id, 'name' => $dentist['name']];
            }
        }
    }
    return $results;
}
