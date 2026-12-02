<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';
$data = request_data();

function get_conflicts(array $items): array
{
    $faculty = 0; $batch = 0; $room = 0;
    $count = count($items);
    for ($i = 0; $i < $count; $i++) {
        for ($j = $i + 1; $j < $count; $j++) {
            if ($items[$i]['day'] !== $items[$j]['day'] || $items[$i]['period'] !== $items[$j]['period']) continue;
            if ($items[$i]['faculty_id'] === $items[$j]['faculty_id']) $faculty++;
            if ($items[$i]['batch'] === $items[$j]['batch']) $batch++;
            if ($items[$i]['room_id'] === $items[$j]['room_id']) $room++;
        }
    }
    return ['faculty' => $faculty, 'batch' => $batch, 'room' => $room, 'total' => $faculty + $batch + $room];
}

function score_schedule(array $items): int
{
    $c = get_conflicts($items);
    return ($c['faculty'] * 10) + ($c['batch'] * 10) + ($c['room'] * 8);
}

function make_genes(array $subjects): array
{
    $genes = [];
    foreach ($subjects as $subject) {
        for ($i = 0; $i < (int)$subject['sessions_per_week']; $i++) {
            $genes[] = [
                'subject_id' => (int)$subject['id'],
                'subject' => $subject['name'],
                'code' => $subject['code'],
                'faculty_id' => (int)$subject['faculty_id'],
                'faculty' => $subject['faculty_name'],
                'batch' => $subject['batch'],
                'students' => (int)$subject['students'],
                'day' => random_int(0, 4),
                'period' => random_int(1, 6),
                'room_id' => 0,
                'room' => '',
            ];
        }
    }
    return $genes;
}

function assign_rooms(array &$candidate, array $rooms): void
{
    foreach ($candidate as &$gene) {
        $eligible = array_values(array_filter($rooms, fn($r) => (int)$r['capacity'] >= $gene['students']));
        if (!$eligible) $eligible = $rooms;
        $selected = $eligible[array_rand($eligible)];
        $gene['room_id'] = (int)$selected['id'];
        $gene['room'] = $selected['name'];
    }
    unset($gene);
}

function mutate_candidate(array &$candidate, array $rooms): void
{
    if (!$candidate) return;
    $index = array_rand($candidate);
    $candidate[$index]['day'] = random_int(0, 4);
    $candidate[$index]['period'] = random_int(1, 6);
    $eligible = array_values(array_filter($rooms, fn($r) => (int)$r['capacity'] >= $candidate[$index]['students']));
    if (!$eligible) $eligible = $rooms;
    $room = $eligible[array_rand($eligible)];
    $candidate[$index]['room_id'] = (int)$room['id'];
    $candidate[$index]['room'] = $room['name'];
}

function generate_ga(array $subjects, array $rooms): array
{
    $populationSize = 36;
    $generations = 90;
    $population = [];
    for ($i = 0; $i < $populationSize; $i++) {
        $candidate = make_genes($subjects);
        assign_rooms($candidate, $rooms);
        $population[] = $candidate;
    }
    for ($generation = 0; $generation < $generations; $generation++) {
        usort($population, fn($a, $b) => score_schedule($a) <=> score_schedule($b));
        $next = array_slice($population, 0, 4); // elitism
        while (count($next) < $populationSize) {
            $parentA = $population[random_int(0, min(11, count($population) - 1))];
            $parentB = $population[random_int(0, min(11, count($population) - 1))];
            $child = [];
            foreach ($parentA as $index => $gene) {
                $child[] = (random_int(0, 1) === 0 && isset($parentB[$index])) ? $parentB[$index] : $gene;
            }
            if (random_int(1, 100) <= 28) mutate_candidate($child, $rooms);
            $next[] = $child;
        }
        $population = $next;
    }
    usort($population, fn($a, $b) => score_schedule($a) <=> score_schedule($b));
    return $population[0] ?? [];
}

function optimize_sa(array $current, array $rooms): array
{
    if (!$current) return [];
    $best = $current;
    $currentScore = score_schedule($current);
    $bestScore = $currentScore;
    $temperature = 100.0;
    for ($iteration = 0; $iteration < 5000; $iteration++) {
        $candidate = $current;
        mutate_candidate($candidate, $rooms);
        $candidateScore = score_schedule($candidate);
        $delta = $candidateScore - $currentScore;
        if ($delta < 0 || (random_int(0, 1000000) / 1000000) < exp(-$delta / max($temperature, 0.01))) {
            $current = $candidate;
            $currentScore = $candidateScore;
        }
        if ($currentScore < $bestScore) {
            $best = $current;
            $bestScore = $currentScore;
        }
        $temperature *= 0.997;
    }
    return $best;
}

function load_schedule(PDO $pdo): array
{
    $sql = "SELECT te.id, te.subject_id, s.name AS subject, s.code, te.faculty_id, f.name AS faculty,
                   te.room_id, r.name AS room, te.batch, te.day_name AS day,
                   te.period_no AS period
            FROM timetable_entries te
            JOIN subjects s ON s.id = te.subject_id
            JOIN faculty f ON f.id = te.faculty_id
            JOIN rooms r ON r.id = te.room_id
            ORDER BY FIELD(te.day_name,'Monday','Tuesday','Wednesday','Thursday','Friday'), te.period_no";
    return $pdo->query($sql)->fetchAll();
}

function save_schedule(PDO $pdo, array $schedule, string $algorithm): array
{
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM timetable_entries');
        $insert = $pdo->prepare('INSERT INTO timetable_entries (subject_id, faculty_id, room_id, batch, day_name, period_no) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($schedule as $item) {
            $insert->execute([$item['subject_id'], $item['faculty_id'], $item['room_id'], $item['batch'], $days[(int)$item['day']], (int)$item['period']]);
        }
        $conflicts = get_conflicts($schedule);
        $quality = count($schedule) ? max(0, 100 - ($conflicts['total'] * 100 / max(1, count($schedule) * 3))) : 0;
        $run = $pdo->prepare('INSERT INTO schedule_runs (algorithm, conflict_count, quality_score, sessions_count) VALUES (?, ?, ?, ?)');
        $run->execute([$algorithm, $conflicts['total'], round($quality, 2), count($schedule)]);
        $pdo->commit();
        return ['conflicts' => $conflicts, 'quality' => round($quality, 2), 'count' => count($schedule)];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

try {
    switch ($action) {
        case 'dashboard':
            $result = [];
            foreach (['subjects', 'faculty', 'rooms', 'timetable_entries'] as $table) {
                $result[$table] = (int)$pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
            }
            $latest = $pdo->query('SELECT * FROM schedule_runs ORDER BY id DESC LIMIT 1')->fetch();
            $result['latest'] = $latest ?: null;
            send_json(['success' => true, 'data' => $result]);

        case 'list':
            $faculty = $pdo->query('SELECT * FROM faculty ORDER BY name')->fetchAll();
            $rooms = $pdo->query('SELECT * FROM rooms ORDER BY name')->fetchAll();
            $subjects = $pdo->query('SELECT s.*, f.name AS faculty_name FROM subjects s JOIN faculty f ON f.id=s.faculty_id ORDER BY s.code')->fetchAll();
            $schedule = load_schedule($pdo);
            $latest = $pdo->query('SELECT * FROM schedule_runs ORDER BY id DESC LIMIT 1')->fetch();
            send_json(['success' => true, 'data' => ['faculty' => $faculty, 'rooms' => $rooms, 'subjects' => $subjects, 'schedule' => $schedule, 'latest' => $latest ?: null]]);

        case 'add_faculty':
            $name = trim((string)($data['name'] ?? ''));
            $department = trim((string)($data['department'] ?? ''));
            if ($name === '' || $department === '') send_json(['success' => false, 'message' => 'Enter faculty name and department.'], 422);
            $stmt = $pdo->prepare('INSERT INTO faculty (name, department) VALUES (?, ?)');
            $stmt->execute([$name, $department]);
            send_json(['success' => true, 'message' => 'Faculty member added.']);

        case 'add_room':
            $name = trim((string)($data['name'] ?? ''));
            $capacity = filter_var($data['capacity'] ?? null, FILTER_VALIDATE_INT);
            if ($name === '' || !$capacity || $capacity < 1 || $capacity > 500) send_json(['success' => false, 'message' => 'Enter a valid room name and capacity (1–500).'], 422);
            $stmt = $pdo->prepare('INSERT INTO rooms (name, capacity) VALUES (?, ?)');
            $stmt->execute([$name, $capacity]);
            send_json(['success' => true, 'message' => 'Classroom added.']);

        case 'add_subject':
            $name = trim((string)($data['name'] ?? ''));
            $code = strtoupper(trim((string)($data['code'] ?? '')));
            $facultyId = filter_var($data['faculty_id'] ?? null, FILTER_VALIDATE_INT);
            $batch = trim((string)($data['batch'] ?? ''));
            $sessions = filter_var($data['sessions_per_week'] ?? null, FILTER_VALIDATE_INT);
            $students = filter_var($data['students'] ?? null, FILTER_VALIDATE_INT);
            if ($name === '' || $code === '' || !$facultyId || $batch === '' || !$sessions || $sessions < 1 || $sessions > 15 || !$students || $students < 1 || $students > 500) send_json(['success' => false, 'message' => 'Complete all subject fields with valid values.'], 422);
            $stmt = $pdo->prepare('INSERT INTO subjects (name, code, faculty_id, batch, sessions_per_week, students) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$name, $code, $facultyId, $batch, $sessions, $students]);
            send_json(['success' => true, 'message' => 'Subject added.']);

        case 'generate':
        case 'optimize':
            $subjects = $pdo->query('SELECT s.*, f.name AS faculty_name FROM subjects s JOIN faculty f ON f.id=s.faculty_id ORDER BY s.id')->fetchAll();
            $rooms = $pdo->query('SELECT * FROM rooms ORDER BY id')->fetchAll();
            if (!$subjects) send_json(['success' => false, 'message' => 'Add at least one subject before generating a timetable.'], 422);
            if (!$rooms) send_json(['success' => false, 'message' => 'Add at least one classroom before generating a timetable.'], 422);
            if ($action === 'generate') {
                $schedule = generate_ga($subjects, $rooms);
                $algorithm = 'Genetic Algorithm';
            } else {
                $existing = load_schedule($pdo);
                if (!$existing) send_json(['success' => false, 'message' => 'Generate a timetable with GA before running optimization.'], 422);
                $schedule = [];
                foreach ($existing as $item) {
                    $schedule[] = [
                        'subject_id' => (int)$item['subject_id'], 'subject' => $item['subject'], 'code' => $item['code'],
                        'faculty_id' => (int)$item['faculty_id'], 'faculty' => $item['faculty'], 'batch' => $item['batch'],
                        'students' => 0, 'day' => array_search($item['day'], ['Monday','Tuesday','Wednesday','Thursday','Friday'], true),
                        'period' => (int)$item['period'], 'room_id' => (int)$item['room_id'], 'room' => $item['room']
                    ];
                }
                $schedule = optimize_sa($schedule, $rooms);
                $algorithm = 'Simulated Annealing';
            }
            $summary = save_schedule($pdo, $schedule, $algorithm);
            send_json(['success' => true, 'message' => $algorithm . ' completed.', 'summary' => $summary, 'schedule' => load_schedule($pdo)]);

        case 'evaluation':
            $schedule = load_schedule($pdo);
            $normalized = [];
            foreach ($schedule as $item) {
                $normalized[] = ['day' => array_search($item['day'], ['Monday','Tuesday','Wednesday','Thursday','Friday'], true), 'period' => (int)$item['period'], 'faculty_id' => (int)$item['faculty_id'], 'batch' => $item['batch'], 'room_id' => (int)$item['room_id']];
            }
            $conflicts = get_conflicts($normalized);
            $latest = $pdo->query('SELECT * FROM schedule_runs ORDER BY id DESC LIMIT 1')->fetch();
            $quality = count($schedule) ? max(0, round(100 - ($conflicts['total'] * 100 / max(1, count($schedule) * 3)), 2)) : 0;
            send_json(['success' => true, 'data' => ['conflicts' => $conflicts, 'quality' => $quality, 'count' => count($schedule), 'latest' => $latest ?: null, 'schedule' => $schedule]]);

        default:
            send_json(['success' => false, 'message' => 'Unknown API action.'], 404);
    }
} catch (PDOException $e) {
    $message = $e->getCode() === '23000' ? 'That code or room name already exists, or the selected faculty is invalid.' : 'A database error occurred. Check your database setup.';
    send_json(['success' => false, 'message' => $message], 500);
} catch (Throwable $e) {
    send_json(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
