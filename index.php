<?php
declare(strict_types=1);

session_start();

function load_env(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $trimmed, 2);
        $key = trim($key);
        $value = trim($value);
        $value = trim($value, "\"'");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

function env(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }
    return (string) $value;
}

load_env(__DIR__ . DIRECTORY_SEPARATOR . '.env');

function base_path(): string
{
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return $scriptDir === '/' ? '' : rtrim($scriptDir, '/');
}

function url_for(string $path): string
{
    $path = '/' . ltrim($path, '/');
    return base_path() . $path;
}

function redirect_to(string $path): void
{
    header('Location: ' . url_for($path));
    exit;
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function now_utc_sql(): string
{
    return gmdate('Y-m-d H:i:s');
}

function to_iso_utc(string $sqlDateTime): string
{
    return gmdate('c', strtotime($sqlDateTime . ' UTC'));
}

function password_from_full_name(string $fullName): string
{
    $trimmed = trim($fullName);
    if ($trimmed === '') {
        return 'User123';
    }
    $parts = preg_split('/\s+/', $trimmed) ?: [];
    $firstName = $parts[0] ?? 'User';
    $firstName = preg_replace('/[^A-Za-z]/', '', $firstName) ?: 'User';
    return $firstName . '123';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = env('DB_HOST', '127.0.0.1');
    $port = env('DB_PORT', '3306');
    $database = env('DB_NAME', 'psychometric_mvp');
    $user = env('DB_USER', 'root');
    $password = env('DB_PASSWORD', '');

    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
    $pdo = new PDO(
        $dsn,
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    return $pdo;
}

function query_all(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function query_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

function execute_sql(string $sql, array $params = []): bool
{
    $stmt = db()->prepare($sql);
    return $stmt->execute($params);
}

function ensure_schema_and_seed(): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }

    db()->exec(
        <<<SQL
        CREATE TABLE IF NOT EXISTS users (
            user_id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(120) NOT NULL,
            email VARCHAR(180) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'candidate',
            is_authorised TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        SQL
    );

    db()->exec(
        <<<SQL
        CREATE TABLE IF NOT EXISTS tests (
            test_id INT AUTO_INCREMENT PRIMARY KEY,
            test_name VARCHAR(160) NOT NULL,
            description TEXT NULL,
            duration_minutes INT NOT NULL,
            auto_scored TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        SQL
    );

    db()->exec(
        <<<SQL
        CREATE TABLE IF NOT EXISTS questions (
            question_id INT AUTO_INCREMENT PRIMARY KEY,
            test_id INT NOT NULL,
            question_text TEXT NOT NULL,
            option_a TEXT NOT NULL,
            option_b TEXT NOT NULL,
            option_c TEXT NOT NULL,
            option_d TEXT NOT NULL,
            correct_answer VARCHAR(1) NULL,
            question_order INT NOT NULL,
            CONSTRAINT fk_questions_test FOREIGN KEY (test_id) REFERENCES tests(test_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        SQL
    );

    db()->exec(
        <<<SQL
        CREATE TABLE IF NOT EXISTS test_attempts (
            attempt_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            test_id INT NOT NULL,
            score_json TEXT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'in_progress',
            started_at DATETIME NOT NULL,
            submitted_at DATETIME NULL,
            expires_at DATETIME NOT NULL,
            CONSTRAINT fk_attempts_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
            CONSTRAINT fk_attempts_test FOREIGN KEY (test_id) REFERENCES tests(test_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        SQL
    );

    db()->exec(
        <<<SQL
        CREATE TABLE IF NOT EXISTS responses (
            response_id INT AUTO_INCREMENT PRIMARY KEY,
            attempt_id INT NOT NULL,
            question_id INT NOT NULL,
            selected_answer VARCHAR(1) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            UNIQUE KEY uq_attempt_question (attempt_id, question_id),
            CONSTRAINT fk_response_attempt FOREIGN KEY (attempt_id) REFERENCES test_attempts(attempt_id) ON DELETE CASCADE,
            CONSTRAINT fk_response_question FOREIGN KEY (question_id) REFERENCES questions(question_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        SQL
    );

    $testsCount = (int) (query_one('SELECT COUNT(*) AS total FROM tests')['total'] ?? 0);
    if ($testsCount === 0) {
        $testsSeed = [
            ['name' => 'Verbal Reasoning Test', 'duration' => 10, 'auto_scored' => 1],
            ['name' => 'Numerical Reasoning Test', 'duration' => 15, 'auto_scored' => 1],
            ['name' => 'Pattern Recognition and Reasoning Test', 'duration' => 10, 'auto_scored' => 1],
            ['name' => 'Numerical Computation Test', 'duration' => 15, 'auto_scored' => 1],
            ['name' => 'Basic Checking Test', 'duration' => 10, 'auto_scored' => 1],
            ['name' => 'Clerical Checking Test', 'duration' => 10, 'auto_scored' => 1],
            ['name' => 'Industry Personality Test', 'duration' => 15, 'auto_scored' => 0],
            ['name' => 'Biodata Exercise', 'duration' => 15, 'auto_scored' => 0],
        ];

        $questionSets = [
            'Verbal Reasoning Test' => [
                ["Choose the closest meaning to 'abundant'.", ['Scarce', 'Plentiful', 'Distant', 'Hidden'], 'B'],
                ['If all authors are readers and some readers are editors, which is true?', ['All editors are authors', 'Some authors are editors', 'Some readers may be editors', 'No authors are readers'], 'C'],
                ['Complete the analogy: Book is to Reading as Fork is to?', ['Cooking', 'Eating', 'Cutting', 'Serving'], 'B'],
            ],
            'Numerical Reasoning Test' => [
                ['What is 15% of 240?', ['24', '36', '30', '42'], 'B'],
                ['If revenue rises from 80 to 100, what is the percentage increase?', ['20%', '25%', '30%', '40%'], 'B'],
                ['A train travels 180 km in 3 hours. Average speed?', ['50 km/h', '55 km/h', '60 km/h', '65 km/h'], 'C'],
            ],
            'Pattern Recognition and Reasoning Test' => [
                ['What comes next: 2, 4, 8, 16, ?', ['18', '24', '30', '32'], 'D'],
                ['Find the odd one out: Triangle, Square, Circle, Cube', ['Triangle', 'Square', 'Circle', 'Cube'], 'D'],
                ['Sequence: A1, C3, E5, ?', ['F6', 'G7', 'H8', 'I9'], 'B'],
            ],
            'Numerical Computation Test' => [
                ['Solve: 48 ÷ 6 + 7', ['15', '14', '13', '12'], 'A'],
                ['Solve: 9 × (4 + 2)', ['45', '54', '48', '36'], 'B'],
                ['Solve: 125 - 38', ['87', '86', '97', '77'], 'A'],
            ],
            'Basic Checking Test' => [
                ['Which code matches exactly: AX19B?', ['AX19B', 'AXI9B', 'AX19D', 'AX91B'], 'A'],
                ['Find matching pair: 773-KL', ['773-KL', '733-KL', '773-LK', '773-KI'], 'A'],
                ['Which value is identical to: 50421?', ['50412', '54021', '50421', '50241'], 'C'],
            ],
            'Clerical Checking Test' => [
                ['Spot the exact match: PR-4482-Z', ['PR-4482-Z', 'PR-4482-2', 'PR-4842-Z', 'RP-4482-Z'], 'A'],
                ['Find duplicate entry: A907', ['A970', 'A907', 'A097', 'A709'], 'B'],
                ['Which is correctly sorted alphabetically?', ['Beta, Alpha, Delta', 'Alpha, Beta, Delta', 'Delta, Alpha, Beta', 'Beta, Delta, Alpha'], 'B'],
            ],
            'Industry Personality Test' => [
                ['I enjoy working in structured environments.', ['Strongly Disagree', 'Disagree', 'Agree', 'Strongly Agree'], null],
                ['I prefer teamwork over individual work.', ['Strongly Disagree', 'Disagree', 'Agree', 'Strongly Agree'], null],
                ['I stay calm under pressure.', ['Strongly Disagree', 'Disagree', 'Agree', 'Strongly Agree'], null],
            ],
            'Biodata Exercise' => [
                ['How often do you meet deadlines?', ['Rarely', 'Sometimes', 'Usually', 'Always'], null],
                ['How many years of relevant experience do you have?', ['0-1', '2-3', '4-5', '6+'], null],
                ['How comfortable are you with learning new systems?', ['Low', 'Moderate', 'High', 'Very High'], null],
            ],
        ];

        $insertTest = db()->prepare(
            'INSERT INTO tests (test_name, description, duration_minutes, auto_scored) VALUES (?, ?, ?, ?)'
        );
        $insertQuestion = db()->prepare(
            'INSERT INTO questions (test_id, question_text, option_a, option_b, option_c, option_d, correct_answer, question_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($testsSeed as $test) {
            $insertTest->execute([
                $test['name'],
                $test['name'] . ' helps evaluate capability in this domain.',
                $test['duration'],
                $test['auto_scored'],
            ]);
            $testId = (int) db()->lastInsertId();

            foreach ($questionSets[$test['name']] as $index => $q) {
                $insertQuestion->execute([
                    $testId,
                    $q[0],
                    $q[1][0],
                    $q[1][1],
                    $q[1][2],
                    $q[1][3],
                    $q[2],
                    $index + 1,
                ]);
            }
        }
    }

    $usersCount = (int) (query_one('SELECT COUNT(*) AS total FROM users')['total'] ?? 0);
    if ($usersCount === 0) {
        execute_sql(
            'INSERT INTO users (full_name, email, password_hash, role, is_authorised) VALUES (?, ?, ?, ?, ?)',
            ['System Administrator', 'admin@psychometric.local', password_hash(password_from_full_name('System Administrator'), PASSWORD_DEFAULT), 'admin', 1]
        );
        execute_sql(
            'INSERT INTO users (full_name, email, password_hash, role, is_authorised) VALUES (?, ?, ?, ?, ?)',
            ['Demo Candidate', 'candidate@psychometric.local', password_hash(password_from_full_name('Demo Candidate'), PASSWORD_DEFAULT), 'candidate', 1]
        );
    }

    // Enforce password rule: FirstName123 for all users.
    $allUsers = query_all('SELECT user_id, full_name FROM users');
    $updatePassword = db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
    foreach ($allUsers as $user) {
        $plain = password_from_full_name((string) $user['full_name']);
        $updatePassword->execute([password_hash($plain, PASSWORD_DEFAULT), (int) $user['user_id']]);
    }

    // Enforce only 10 or 15 minute durations for all existing tests.
    $durationMap = [
        'Verbal Reasoning Test' => 10,
        'Numerical Reasoning Test' => 15,
        'Pattern Recognition and Reasoning Test' => 10,
        'Numerical Computation Test' => 15,
        'Basic Checking Test' => 10,
        'Clerical Checking Test' => 10,
        'Industry Personality Test' => 15,
        'Biodata Exercise' => 15,
    ];
    $updateDuration = db()->prepare('UPDATE tests SET duration_minutes = ? WHERE test_name = ?');
    foreach ($durationMap as $testName => $duration) {
        $updateDuration->execute([$duration, $testName]);
    }

    $initialized = true;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function require_auth(): void
{
    if (!is_logged_in()) {
        redirect_to('/login');
    }
}

function require_admin(): void
{
    require_auth();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        render('forbidden', ['title' => 'Forbidden'], 403);
        exit;
    }
}

function require_candidate(): void
{
    require_auth();
    if (($_SESSION['role'] ?? '') === 'admin') {
        redirect_to('/admin');
    }
}

function get_attempt_answers_map(int $attemptId): array
{
    $rows = query_all('SELECT question_id, selected_answer FROM responses WHERE attempt_id = ?', [$attemptId]);
    $map = [];
    foreach ($rows as $row) {
        $map[(string) $row['question_id']] = $row['selected_answer'];
    }
    return $map;
}

function calculate_score(array $test, array $questions, array $answers): ?array
{
    if ((int) $test['auto_scored'] !== 1) {
        return null;
    }

    $total = count($questions);
    $correct = 0;
    foreach ($questions as $q) {
        $selected = $answers[(string) $q['question_id']] ?? null;
        if ($selected !== null && $q['correct_answer'] !== null && $selected === $q['correct_answer']) {
            $correct++;
        }
    }

    $percentage = $total > 0 ? (int) round(($correct / $total) * 100) : 0;
    return ['correct' => $correct, 'total' => $total, 'percentage' => $percentage];
}

function complete_attempt(int $attemptId, array $test, array $questions): void
{
    $answers = get_attempt_answers_map($attemptId);
    $score = calculate_score($test, $questions, $answers);
    execute_sql(
        'UPDATE test_attempts SET status = ?, submitted_at = ?, score_json = ? WHERE attempt_id = ?',
        ['completed', now_utc_sql(), $score ? json_encode($score) : null, $attemptId]
    );
}

function parse_score(?string $json): ?array
{
    if ($json === null || $json === '') {
        return null;
    }
    $value = json_decode($json, true);
    return is_array($value) ? $value : null;
}

function average_percentage_from_rows(array $rows): ?float
{
    $sum = 0.0;
    $count = 0;
    foreach ($rows as $row) {
        if (empty($row['score']) || !isset($row['score']['percentage'])) {
            continue;
        }
        $sum += (float) $row['score']['percentage'];
        $count++;
    }

    if ($count === 0) {
        return null;
    }

    return round($sum / $count, 1);
}

function get_candidate_user(int $userId): ?array
{
    return query_one(
        "SELECT user_id, full_name, email, role FROM users WHERE user_id = ? AND role <> 'admin'",
        [$userId]
    );
}

function get_latest_attempts_by_test(int $userId): array
{
    $attempts = query_all(
        'SELECT * FROM test_attempts WHERE user_id = ? ORDER BY started_at DESC, attempt_id DESC',
        [$userId]
    );

    $latestByTest = [];
    foreach ($attempts as $attempt) {
        $testId = (int) $attempt['test_id'];
        if (!isset($latestByTest[$testId])) {
            $latestByTest[$testId] = $attempt;
        }
    }

    return $latestByTest;
}

function is_qualitative_test_name(string $testName): bool
{
    return in_array($testName, ['Industry Personality Test', 'Biodata Exercise'], true);
}

function option_text_from_answer_key(array $answerRow, string $selectedKey): string
{
    if ($selectedKey === 'A') {
        return (string) ($answerRow['option_a'] ?? 'No answer');
    }
    if ($selectedKey === 'B') {
        return (string) ($answerRow['option_b'] ?? 'No answer');
    }
    if ($selectedKey === 'C') {
        return (string) ($answerRow['option_c'] ?? 'No answer');
    }
    if ($selectedKey === 'D') {
        return (string) ($answerRow['option_d'] ?? 'No answer');
    }
    return 'No answer';
}

function get_attempt_answer_details(int $attemptId): array
{
    $answerRows = query_all(
        <<<SQL
        SELECT
          q.question_text,
          q.option_a,
          q.option_b,
          q.option_c,
          q.option_d,
          r.selected_answer,
          q.question_order
        FROM responses r
        INNER JOIN questions q ON q.question_id = r.question_id
        WHERE r.attempt_id = ?
        ORDER BY q.question_order ASC
        SQL,
        [$attemptId]
    );

    $answers = [];
    foreach ($answerRows as $answerRow) {
        $selectedKey = strtoupper((string) ($answerRow['selected_answer'] ?? ''));
        $answers[] = [
            'question_order' => (int) $answerRow['question_order'],
            'question_text' => (string) $answerRow['question_text'],
            'selected_answer' => $selectedKey ?: '-',
            'selected_text' => option_text_from_answer_key($answerRow, $selectedKey),
        ];
    }

    return $answers;
}

function render(string $view, array $data = [], int $statusCode = 200): void
{
    http_response_code($statusCode);
    $title = $data['title'] ?? 'Psychometric Test System';
    $contentView = __DIR__ . '/views/' . $view . '.php';
    if (!is_file($contentView)) {
        http_response_code(500);
        echo 'View not found: ' . h($view);
        return;
    }
    extract($data, EXTR_SKIP);
    require __DIR__ . '/views/layout.php';
}

function request_path(): string
{
    $rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = base_path();
    if ($base !== '' && str_starts_with($rawPath, $base)) {
        $rawPath = substr($rawPath, strlen($base));
    }
    if ($rawPath === '') {
        $rawPath = '/';
    }
    return $rawPath;
}

ensure_schema_and_seed();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = request_path();

if ($path === '/') {
    if (!is_logged_in()) {
        redirect_to('/login');
    }
    if (($_SESSION['role'] ?? '') === 'admin') {
        redirect_to('/admin');
    }
    redirect_to('/dashboard');
}

if ($path === '/login' && $method === 'GET') {
    if (is_logged_in()) {
        redirect_to('/');
    }
    render('login', ['title' => 'Login', 'error' => null, 'email' => '']);
    exit;
}

if ($path === '/login' && $method === 'POST') {
    if (is_logged_in()) {
        redirect_to('/');
    }

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $user = query_one('SELECT * FROM users WHERE email = ?', [$email]);

    if (!$user || (int) $user['is_authorised'] !== 1) {
        render('login', ['title' => 'Login', 'error' => 'Access denied. Your account is not authorised.', 'email' => $email], 401);
        exit;
    }

    if (!password_verify($password, $user['password_hash'])) {
        render('login', ['title' => 'Login', 'error' => 'Invalid email or password.', 'email' => $email], 401);
        exit;
    }

    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    redirect_to($user['role'] === 'admin' ? '/admin' : '/dashboard');
}

if ($path === '/logout' && $method === 'POST') {
    $_SESSION = [];
    session_destroy();
    session_start();
    redirect_to('/login');
}

if ($path === '/dashboard' && $method === 'GET') {
    require_candidate();

    $tests = query_all('SELECT * FROM tests ORDER BY test_id ASC');
    $attempts = query_all(
        'SELECT * FROM test_attempts WHERE user_id = ? ORDER BY started_at DESC',
        [(int) $_SESSION['user_id']]
    );

    $statusMap = [];
    foreach ($attempts as $attempt) {
        $testId = (int) $attempt['test_id'];
        if (!isset($statusMap[$testId])) {
            $statusMap[$testId] = $attempt;
        }
    }

    $testCards = [];
    foreach ($tests as $test) {
        $attempt = $statusMap[(int) $test['test_id']] ?? null;
        $status = 'Not Started';
        if ($attempt !== null) {
            $status = $attempt['status'] === 'completed' ? 'Completed' : 'In Progress';
        }

        $testCards[] = [
            'id' => (int) $test['test_id'],
            'name' => $test['test_name'],
            'description' => $test['description'],
            'duration_minutes' => (int) $test['duration_minutes'],
            'status' => $status,
        ];
    }

    render('dashboard', ['title' => 'Dashboard', 'tests' => $testCards]);
    exit;
}

if (preg_match('#^/tests/(\d+)/instructions$#', $path, $m) && $method === 'GET') {
    require_candidate();
    $testId = (int) $m[1];

    $test = query_one('SELECT * FROM tests WHERE test_id = ?', [$testId]);
    if (!$test) {
        render('404', ['title' => 'Page Not Found'], 404);
        exit;
    }
    $questionCount = (int) (query_one('SELECT COUNT(*) AS total FROM questions WHERE test_id = ?', [$testId])['total'] ?? 0);
    $latestAttempt = query_one(
        'SELECT * FROM test_attempts WHERE user_id = ? AND test_id = ? ORDER BY started_at DESC, attempt_id DESC LIMIT 1',
        [(int) $_SESSION['user_id'], $testId]
    );
    $attemptStatus = $latestAttempt['status'] ?? 'not_started';
    $isLocked = $attemptStatus === 'completed';
    $resumeAttemptId = $attemptStatus === 'in_progress' ? (int) $latestAttempt['attempt_id'] : null;

    render('instructions', [
        'title' => $test['test_name'] . ' Instructions',
        'test' => $test,
        'question_count' => $questionCount,
        'attempt_status' => $attemptStatus,
        'is_locked' => $isLocked,
        'resume_attempt_id' => $resumeAttemptId,
    ]);
    exit;
}

if (preg_match('#^/tests/(\d+)/start$#', $path, $m) && $method === 'POST') {
    require_candidate();
    $testId = (int) $m[1];
    $test = query_one('SELECT * FROM tests WHERE test_id = ?', [$testId]);
    if (!$test) {
        render('404', ['title' => 'Page Not Found'], 404);
        exit;
    }

    $latestAttempt = query_one(
        'SELECT * FROM test_attempts WHERE user_id = ? AND test_id = ? ORDER BY started_at DESC, attempt_id DESC LIMIT 1',
        [(int) $_SESSION['user_id'], $testId]
    );

    if ($latestAttempt && $latestAttempt['status'] === 'completed') {
        redirect_to('/tests/' . $testId . '/instructions?locked=1');
    }

    if ($latestAttempt && $latestAttempt['status'] === 'in_progress') {
        redirect_to('/attempts/' . (int) $latestAttempt['attempt_id'] . '/question/1');
    }

    $nowTs = time();
    $startedAt = gmdate('Y-m-d H:i:s', $nowTs);
    $expiresAt = gmdate('Y-m-d H:i:s', $nowTs + ((int) $test['duration_minutes'] * 60));
    execute_sql(
        'INSERT INTO test_attempts (user_id, test_id, status, started_at, expires_at) VALUES (?, ?, ?, ?, ?)',
        [(int) $_SESSION['user_id'], $testId, 'in_progress', $startedAt, $expiresAt]
    );

    $attemptId = (int) db()->lastInsertId();
    redirect_to('/attempts/' . $attemptId . '/question/1');
}

if (preg_match('#^/attempts/(\d+)/question/(\d+)$#', $path, $m) && $method === 'GET') {
    require_candidate();
    $attemptId = (int) $m[1];
    $position = (int) $m[2];

    $attempt = query_one('SELECT * FROM test_attempts WHERE attempt_id = ?', [$attemptId]);
    if (!$attempt || (int) $attempt['user_id'] !== (int) $_SESSION['user_id']) {
        render('404', ['title' => 'Page Not Found'], 404);
        exit;
    }

    if ($attempt['status'] === 'completed') {
        redirect_to('/attempts/' . $attemptId . '/confirmation');
    }

    $test = query_one('SELECT * FROM tests WHERE test_id = ?', [(int) $attempt['test_id']]);
    if (!$test) {
        render('404', ['title' => 'Page Not Found'], 404);
        exit;
    }
    $questions = query_all('SELECT * FROM questions WHERE test_id = ? ORDER BY question_order ASC', [(int) $test['test_id']]);

    if ($position < 1 || $position > count($questions)) {
        redirect_to('/attempts/' . $attemptId . '/question/1');
    }

    if (strtotime($attempt['expires_at'] . ' UTC') <= time()) {
        complete_attempt($attemptId, $test, $questions);
        redirect_to('/attempts/' . $attemptId . '/confirmation');
    }

    $question = $questions[$position - 1];
    $answersMap = get_attempt_answers_map($attemptId);
    $selectedAnswer = $answersMap[(string) $question['question_id']] ?? '';

    render('test_question', [
        'title' => $test['test_name'],
        'test' => $test,
        'attempt' => $attempt,
        'question' => $question,
        'position' => $position,
        'total_questions' => count($questions),
        'selected_answer' => $selectedAnswer,
        'expires_at' => to_iso_utc($attempt['expires_at']),
    ]);
    exit;
}

if (preg_match('#^/attempts/(\d+)/navigate$#', $path, $m) && $method === 'POST') {
    require_candidate();
    $attemptId = (int) $m[1];
    $attempt = query_one('SELECT * FROM test_attempts WHERE attempt_id = ?', [$attemptId]);
    if (!$attempt || (int) $attempt['user_id'] !== (int) $_SESSION['user_id'] || $attempt['status'] !== 'in_progress') {
        render('404', ['title' => 'Page Not Found'], 404);
        exit;
    }

    $position = (int) ($_POST['position'] ?? 1);
    $answer = strtoupper(trim((string) ($_POST['answer'] ?? '')));
    $action = trim((string) ($_POST['action'] ?? 'next'));

    $test = query_one('SELECT * FROM tests WHERE test_id = ?', [(int) $attempt['test_id']]);
    if (!$test) {
        render('404', ['title' => 'Page Not Found'], 404);
        exit;
    }
    $questions = query_all('SELECT * FROM questions WHERE test_id = ? ORDER BY question_order ASC', [(int) $test['test_id']]);
    $totalQuestions = count($questions);
    $question = ($position >= 1 && $position <= $totalQuestions) ? $questions[$position - 1] : null;

    if ($question !== null && in_array($answer, ['A', 'B', 'C', 'D'], true)) {
        $existing = query_one(
            'SELECT response_id FROM responses WHERE attempt_id = ? AND question_id = ?',
            [$attemptId, (int) $question['question_id']]
        );
        if ($existing) {
            execute_sql(
                'UPDATE responses SET selected_answer = ?, updated_at = ? WHERE response_id = ?',
                [$answer, now_utc_sql(), (int) $existing['response_id']]
            );
        } else {
            execute_sql(
                'INSERT INTO responses (attempt_id, question_id, selected_answer) VALUES (?, ?, ?)',
                [$attemptId, (int) $question['question_id'], $answer]
            );
        }
    }

    if ($action === 'previous') {
        $targetPosition = max(1, $position - 1);
        redirect_to('/attempts/' . $attemptId . '/question/' . $targetPosition);
    }

    if ($action === 'next') {
        $targetPosition = min($totalQuestions, $position + 1);
        redirect_to('/attempts/' . $attemptId . '/question/' . $targetPosition);
    }

    complete_attempt($attemptId, $test, $questions);
    redirect_to('/attempts/' . $attemptId . '/confirmation');
}

if (preg_match('#^/attempts/(\d+)/auto-submit$#', $path, $m) && $method === 'POST') {
    require_candidate();
    $attemptId = (int) $m[1];
    $attempt = query_one('SELECT * FROM test_attempts WHERE attempt_id = ?', [$attemptId]);
    if (!$attempt || (int) $attempt['user_id'] !== (int) $_SESSION['user_id'] || $attempt['status'] !== 'in_progress') {
        redirect_to('/dashboard');
    }

    $test = query_one('SELECT * FROM tests WHERE test_id = ?', [(int) $attempt['test_id']]);
    if (!$test) {
        render('404', ['title' => 'Page Not Found'], 404);
        exit;
    }
    $questions = query_all('SELECT * FROM questions WHERE test_id = ? ORDER BY question_order ASC', [(int) $test['test_id']]);
    complete_attempt($attemptId, $test, $questions);
    redirect_to('/attempts/' . $attemptId . '/confirmation');
}

if (preg_match('#^/attempts/(\d+)/confirmation$#', $path, $m) && $method === 'GET') {
    require_candidate();
    $attemptId = (int) $m[1];
    $attempt = query_one('SELECT * FROM test_attempts WHERE attempt_id = ?', [$attemptId]);
    if (!$attempt || (int) $attempt['user_id'] !== (int) $_SESSION['user_id']) {
        render('404', ['title' => 'Page Not Found'], 404);
        exit;
    }

    $test = query_one('SELECT * FROM tests WHERE test_id = ?', [(int) $attempt['test_id']]);
    if (!$test) {
        render('404', ['title' => 'Page Not Found'], 404);
        exit;
    }

    $attempt['score'] = parse_score($attempt['score_json']);
    render('confirmation', ['title' => 'Submission Confirmation', 'attempt' => $attempt, 'test' => $test]);
    exit;
}

if ($path === '/my-results' && $method === 'GET') {
    require_candidate();
    $tests = query_all('SELECT test_id, test_name FROM tests ORDER BY test_id ASC');
    $latestByTest = get_latest_attempts_by_test((int) $_SESSION['user_id']);

    $rows = [];
    foreach ($tests as $test) {
        $testId = (int) $test['test_id'];
        $attempt = $latestByTest[$testId] ?? null;

        $row = [
            'test_name' => $test['test_name'],
            'status' => $attempt['status'] ?? 'not_started',
            'score' => $attempt ? parse_score($attempt['score_json'] ?? null) : null,
        ];

        $rows[] = $row;
    }

    render('my_results', ['title' => 'My Results', 'rows' => $rows]);
    exit;
}

if ($path === '/admin' && $method === 'GET') {
    require_admin();
    $usersCount = (int) (query_one("SELECT COUNT(*) AS total FROM users WHERE role <> 'admin'")['total'] ?? 0);
    $testsCount = (int) (query_one('SELECT COUNT(*) AS total FROM tests')['total'] ?? 0);
    $submissionsCount = 0;
    if ($testsCount > 0) {
        $submissionsCount = (int) (query_one(
            <<<SQL
            SELECT COUNT(*) AS total
            FROM (
              SELECT ta.user_id
              FROM test_attempts ta
              INNER JOIN users u ON u.user_id = ta.user_id
              WHERE ta.status = 'completed'
                AND u.role <> 'admin'
              GROUP BY ta.user_id
              HAVING COUNT(DISTINCT ta.test_id) = ?
            ) completed_users
            SQL,
            [$testsCount]
        )['total'] ?? 0);
    }
    $inProgressCount = (int) (query_one("SELECT COUNT(*) AS total FROM test_attempts WHERE status = 'in_progress'")['total'] ?? 0);

    render('admin/dashboard', [
        'title' => 'Admin Dashboard',
        'stats' => [
            'users' => $usersCount,
            'tests' => $testsCount,
            'submissions' => $submissionsCount,
            'in_progress' => $inProgressCount,
        ],
    ]);
    exit;
}

if ($path === '/admin/users' && $method === 'GET') {
    require_admin();
    $search = strtolower(trim((string) ($_GET['search'] ?? '')));
    if ($search !== '') {
        $like = '%' . $search . '%';
        $users = query_all(
            'SELECT * FROM users WHERE LOWER(email) LIKE ? OR LOWER(full_name) LIKE ? ORDER BY email ASC',
            [$like, $like]
        );
    } else {
        $users = query_all('SELECT * FROM users ORDER BY email ASC');
    }

    render('admin/users', [
        'title' => 'Manage Users',
        'users' => $users,
        'search' => $search,
        'error' => null,
        'query' => $_GET,
    ]);
    exit;
}

if ($path === '/admin/users' && $method === 'POST') {
    require_admin();

    $firstName = trim((string) ($_POST['firstName'] ?? ''));
    $surname = trim((string) ($_POST['surname'] ?? ''));
    $fullName = trim($firstName . ' ' . $surname);
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));

    if ($firstName === '' || $surname === '' || $email === '') {
        $users = query_all('SELECT * FROM users ORDER BY email ASC');
        render('admin/users', [
            'title' => 'Manage Users',
            'users' => $users,
            'search' => '',
            'query' => [],
            'error' => 'Name, surname, and email are required.',
        ], 400);
        exit;
    }

    $existingUser = query_one('SELECT user_id FROM users WHERE email = ?', [$email]);
    if ($existingUser) {
        $users = query_all('SELECT * FROM users ORDER BY email ASC');
        render('admin/users', [
            'title' => 'Manage Users',
            'users' => $users,
            'search' => '',
            'query' => [],
            'error' => 'A user with this email already exists.',
        ], 400);
        exit;
    }

    execute_sql(
        'INSERT INTO users (full_name, email, password_hash, role, is_authorised) VALUES (?, ?, ?, ?, ?)',
        [$fullName, $email, password_hash(password_from_full_name($fullName), PASSWORD_DEFAULT), 'candidate', 1]
    );
    redirect_to('/admin/users?success=1');
}

if (preg_match('#^/admin/users/(\d+)/remove$#', $path, $m) && $method === 'POST') {
    require_admin();
    $userId = (int) $m[1];
    $user = query_one('SELECT * FROM users WHERE user_id = ?', [$userId]);
    if (!$user) {
        redirect_to('/admin/users?error=User+not+found');
    }
    if (($user['role'] ?? '') === 'admin') {
        redirect_to('/admin/users?error=Admin+users+cannot+be+removed');
    }

    execute_sql('DELETE FROM users WHERE user_id = ?', [$userId]);
    redirect_to('/admin/users?removed=1');
}

if ($path === '/admin/results' && $method === 'GET') {
    require_admin();
    $search = strtolower(trim((string) ($_GET['search'] ?? '')));

    if ($search !== '') {
        $like = '%' . $search . '%';
        $rows = query_all(
            <<<SQL
            SELECT
              u.user_id,
              u.full_name,
              u.email,
              COUNT(ta.attempt_id) AS attempts_count,
              MAX(ta.submitted_at) AS last_submitted_at
            FROM users u
            LEFT JOIN test_attempts ta ON ta.user_id = u.user_id
            WHERE u.role <> 'admin'
              AND (LOWER(u.email) LIKE ? OR LOWER(u.full_name) LIKE ?)
            GROUP BY u.user_id, u.full_name, u.email
            ORDER BY u.full_name ASC
            SQL,
            [$like, $like]
        );
    } else {
        $rows = query_all(
            <<<SQL
            SELECT
              u.user_id,
              u.full_name,
              u.email,
              COUNT(ta.attempt_id) AS attempts_count,
              MAX(ta.submitted_at) AS last_submitted_at
            FROM users u
            LEFT JOIN test_attempts ta ON ta.user_id = u.user_id
            WHERE u.role <> 'admin'
            GROUP BY u.user_id, u.full_name, u.email
            ORDER BY u.full_name ASC
            SQL
        );
    }

    foreach ($rows as &$row) {
        $latestByTest = get_latest_attempts_by_test((int) $row['user_id']);
        $scoreRows = [];
        foreach ($latestByTest as $attempt) {
            $scoreRows[] = ['score' => parse_score($attempt['score_json'] ?? null)];
        }
        $row['average_percentage'] = average_percentage_from_rows($scoreRows);
    }
    unset($row);

    render('admin/results', ['title' => 'Results', 'rows' => $rows, 'search' => $search]);
    exit;
}

if (preg_match('#^/admin/results/(\d+)$#', $path, $m) && $method === 'GET') {
    require_admin();
    $candidateId = (int) $m[1];

    $candidate = get_candidate_user($candidateId);
    if (!$candidate) {
        render('404', ['title' => 'Page Not Found'], 404);
        exit;
    }

    $tests = query_all('SELECT test_id, test_name FROM tests ORDER BY test_id ASC');
    $latestByTest = get_latest_attempts_by_test($candidateId);
    $rows = [];
    foreach ($tests as $test) {
        $testId = (int) $test['test_id'];
        $attempt = $latestByTest[$testId] ?? null;
        $row = [
            'test_id' => $testId,
            'test_name' => $test['test_name'],
            'status' => $attempt['status'] ?? 'not_started',
            'score' => $attempt ? parse_score($attempt['score_json'] ?? null) : null,
            'submitted_at' => $attempt['submitted_at'] ?? null,
            'attempt_id' => $attempt ? (int) $attempt['attempt_id'] : null,
            'answer_url' => is_qualitative_test_name((string) $test['test_name'])
                ? '/admin/results/' . $candidateId . '/test/' . $testId . '/answers'
                : null,
        ];
        $rows[] = $row;
    }

    $averagePercentage = average_percentage_from_rows($rows);

    render('admin/candidate_results', [
        'title' => 'Candidate Results',
        'candidate' => $candidate,
        'rows' => $rows,
        'average_percentage' => $averagePercentage,
    ]);
    exit;
}

if (preg_match('#^/admin/results/(\d+)/test/(\d+)/answers$#', $path, $m) && $method === 'GET') {
    require_admin();
    $candidateId = (int) $m[1];
    $testId = (int) $m[2];

    $candidate = get_candidate_user($candidateId);
    if (!$candidate) {
        render('404', ['title' => 'Page Not Found'], 404);
        exit;
    }

    $test = query_one('SELECT test_id, test_name FROM tests WHERE test_id = ?', [$testId]);
    if (!$test || !is_qualitative_test_name((string) $test['test_name'])) {
        render('404', ['title' => 'Page Not Found'], 404);
        exit;
    }

    $attempt = query_one(
        'SELECT * FROM test_attempts WHERE user_id = ? AND test_id = ? ORDER BY started_at DESC, attempt_id DESC LIMIT 1',
        [$candidateId, $testId]
    );

    $answers = $attempt ? get_attempt_answer_details((int) $attempt['attempt_id']) : [];

    render('admin/qualitative_answers', [
        'title' => $test['test_name'] . ' Answers',
        'candidate' => $candidate,
        'test' => $test,
        'answers' => $answers,
        'back_url' => '/admin/results/' . $candidateId,
    ]);
    exit;
}

render('404', ['title' => 'Page Not Found'], 404);
