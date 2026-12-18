<?php
require_once(__DIR__ . '/security.php');
header('Content-Type: application/json; charset=utf-8');

$username = tm_user_username();
if ($username === null) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

require('koneksi.php');

$stmt = $koneksi->prepare('SELECT task_id, task_name, date, description, status, priority FROM task WHERE username = ? ORDER BY date ASC, task_id DESC');
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();

date_default_timezone_set('Asia/Jakarta');
$today = new DateTime('today');
$events = [];

while ($row = $result->fetch_assoc()) {
    $dateStr = $row['date'];
    $taskStatus = ($row['status'] === 'done') ? 'done' : 'pending';
    $priority = in_array($row['priority'], ['low', 'medium', 'high'], true) ? $row['priority'] : 'medium';
    $visualState = 'upcoming';

    if ($taskStatus === 'done') {
        $visualState = 'done';
    } elseif (!empty($dateStr)) {
        try {
            $target = new DateTime($dateStr);
            $diff = (int) $today->diff($target)->format('%r%a');
            if ($diff < 0) {
                $visualState = 'overdue';
            } elseif ($diff <= 3) {
                $visualState = 'soon';
            }
        } catch (Exception $e) {
            $visualState = 'upcoming';
        }
    }

    $events[] = [
        'id' => (int) $row['task_id'],
        'title' => $row['task_name'],
        'start' => $dateStr,
        'allDay' => true,
        'classNames' => ['tm-fc-event', 'tm-fc-' . $visualState],
        'extendedProps' => [
            'task_id' => (int) $row['task_id'],
            'description' => $row['description'],
            'date' => $dateStr,
            'status' => $taskStatus,
            'priority' => $priority,
            'visual_state' => $visualState,
        ],
    ];
}

$stmt->close();
echo json_encode($events);
