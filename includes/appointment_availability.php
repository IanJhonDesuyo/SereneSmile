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
    $day = (int)(new DateTimeImmutable($date, new DateTimeZone('Asia/Manila')))->format('w');
    $query = $pdo->prepare(
        "SELECT d.id, CONCAT(d.first_name, ' ', d.last_name) AS name, s.start_time, s.end_time
         FROM dentists d
         JOIN dentist_schedules s ON s.dentist_id = d.id
         WHERE d.is_active = 1 AND s.is_active = 1 AND s.day_of_week = ?
         ORDER BY d.last_name, d.first_name, d.id"
    );
    $query->execute([$day]);
    $dentists = [];
    foreach ($query->fetchAll() as $shift) {
        $id = $shift['id'];
        $dentists[$id]['name'] = $shift['name'];
        $dentists[$id]['hours'][] = $shift;
    }
    if (!$dentists) return [];

    $query = $pdo->prepare(
        "SELECT dentist_id, start_time, end_time FROM unavailable_slots WHERE unavailable_date = ?
         UNION ALL
         SELECT dentist_id, start_time, end_time FROM appointments
         WHERE appointment_date = ? AND status IN ('Pending', 'Approved')"
    );
    $query->execute([$date, $date]);
    $clinicBlocks = $dentistBusy = [];
    foreach ($query->fetchAll() as $period) {
        if ($period['dentist_id'] === null) {
            $clinicBlocks[] = $period;
        } else {
            $dentistBusy[$period['dentist_id']][] = $period;
        }
    }

    $results = [];
    foreach ($dentists as $id => $dentist) {
        if (dentist_has_opening($dentist['hours'], array_merge($clinicBlocks, $dentistBusy[$id] ?? []))) {
            $results[] = ['id' => (int)$id, 'name' => $dentist['name']];
        }
    }
    return $results;
}
