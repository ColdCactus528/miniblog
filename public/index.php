<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function render(string $view, array $vars = []): void {
    global $pdo;
    extract($vars);
    $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
    include __DIR__ . '/../views/' . $view . '.php';
}

function flash(string $msg): void { $_SESSION['flash'] = $msg; }

function json_out($data, int $code=200): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Authorization, Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function json_in(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}
function bearer_token(): ?string {
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['Authorization'] ?? '';
    if (preg_match('~^Bearer\\s+(.*)$~i', $h, $m)) return trim($m[1]);
    return null;
}

/* ======================= API (JWT) ======================= */

if ($method === 'OPTIONS' && str_starts_with($uri, '/api/')) {
    json_out(['ok'=>true]); 
}

if ($uri === '/api/login' && $method === 'POST') {
    $body = json_in();
    $st = $pdo->prepare('SELECT id, login, password_hash, created_at FROM users WHERE login = ?');
    $st->execute([(string)($body['login'] ?? '')]);
    $u = $st->fetch();

    if (!$u || !password_verify((string)($body['password'] ?? ''), $u['password_hash'])) {
        json_out(['ok'=>false,'error'=>'bad_credentials'], 401);
    }

    global $config;
    $token = jwt_sign([
        'sub'   => (int)$u['id'],
        'login' => $u['login'],
        'iat'   => time(),
        'exp'   => time() + 3600, // 1 час
    ], $config['app']['secret_key']);

    json_out([
        'ok'=>true,
        'token'=>$token,
        'user'=>['id'=>(int)$u['id'],'login'=>$u['login'],'created_at'=>$u['created_at']]
    ]);
}

function require_jwt_user(PDO $pdo): array {
    global $config;
    $tok = bearer_token();
    if (!$tok) json_out(['ok'=>false,'error'=>'no_token'], 401);
    $p = jwt_verify($tok, $config['app']['secret_key']);
    if (!$p || empty($p['sub'])) json_out(['ok'=>false,'error'=>'invalid_token'], 401);

    $st = $pdo->prepare('SELECT id, login, created_at FROM users WHERE id = ?');
    $st->execute([(int)$p['sub']]);
    $u = $st->fetch();
    if (!$u) json_out(['ok'=>false,'error'=>'user_not_found'], 401);
    return $u;
}

if ($uri === '/api/me' && $method === 'GET') {
    $user  = require_jwt_user($pdo);
    $stats = author_stats($pdo, (int)$user['id']);
    json_out(['ok'=>true,'user'=>$user,'stats'=>$stats]);
}

if ($uri === '/api/posts' && $method === 'GET') {
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $posts = list_posts($pdo, $page, 10);
    json_out(['ok'=>true,'posts'=>$posts]);
}

/* ======================= ROUTES (HTML) ======================= */

// Главная: список постов
if ($uri === '/' && $method === 'GET') {
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $posts = list_posts($pdo, $page, 10);
    render('posts_index', compact('posts'));
    exit;
}

/* ----- Аутентификация (HTML-формы) ----- */

if ($uri === '/login') {
    if ($method === 'GET') { render('auth_login'); exit; }
    if ($method === 'POST') {
        check_csrf();
        $res = login_user($pdo, (string)param('login'), (string)param('password'));
        if ($res['ok']) { flash('С возвращением!'); redirect('/'); }
        $flash = $res['error'] ?? 'Ошибка';
        render('auth_login', compact('flash')); exit;
    }
}

if ($uri === '/register') {
    if ($method === 'GET') { render('auth_register'); exit; }
    if ($method === 'POST') {
        check_csrf();
        $res = register_user($pdo, (string)param('login'), (string)param('password'));
        if ($res['ok']) { flash('Учетка создана, можно войти'); redirect('/login'); }
        $flash = $res['error'] ?? 'Ошибка';
        render('auth_register', compact('flash')); exit;
    }
}

if ($uri === '/logout' && $method === 'POST') {
    check_csrf(); logout_user(); redirect('/');
}

/* ----- Посты ----- */

if ($uri === '/posts/create') {
    require_auth_or_redirect();
    if ($method === 'GET') {
        $isEdit = false; $post = [];
        render('post_form', compact('isEdit','post')); exit;
    }
    if ($method === 'POST') {
        check_csrf();
        $title   = trim((string)param('title'));
        $content = trim((string)param('content'));
        if ($title === '' || $content === '') {
            $flash='Заполните поля'; $isEdit=false; $post=compact('title','content');
            render('post_form', compact('isEdit','post','flash')); exit;
        }
        $id = create_post($pdo, current_user_id(), $title, $content);
        flash('Пост создан'); redirect('/posts/' . $id);
    }
}

if (preg_match('~^/posts/(\d+)$~', $uri, $m)) {
    $postId = (int)$m[1];
    $post = get_post($pdo, $postId);
    if (!$post) { http_response_code(404); echo 'Not found'; exit; }
    increment_view($pdo, $postId);
    $comments = list_comments($pdo, $postId);
    render('post_view', compact('post','comments')); exit;
}

if (preg_match('~^/posts/(\d+)/edit$~', $uri, $m)) {
    require_auth_or_redirect();
    $postId = (int)$m[1];
    $post = get_post($pdo, $postId);
    if (!$post) { http_response_code(404); echo 'Not found'; exit; }
    ensure_owner_or_403((int)$post['user_id']);

    if ($method === 'GET') {
        $isEdit = true;
        render('post_form', compact('isEdit','post')); exit;
    }
    if ($method === 'POST') {
        check_csrf();
        $title   = trim((string)param('title'));
        $content = trim((string)param('content'));
        if ($title === '' || $content === '') {
            $flash='Заполните поля'; $isEdit=true;
            render('post_form', compact('isEdit','post','flash')); exit;
        }
        update_post($pdo, $postId, $title, $content);
        flash('Сохранено'); redirect('/posts/' . $postId);
    }
}

if (preg_match('~^/posts/(\d+)/delete$~', $uri, $m) && $method === 'POST') {
    check_csrf(); require_auth_or_redirect();
    $postId = (int)$m[1];
    $post = get_post($pdo, $postId);
    if ($post) { ensure_owner_or_403((int)$post['user_id']); delete_post($pdo, $postId); flash('Удалено'); }
    redirect('/');
}

if (preg_match('~^/posts/(\d+)/comment$~', $uri, $m) && $method === 'POST') {
    check_csrf(); require_auth_or_redirect();
    $postId = (int)$m[1];
    $text = trim((string)param('text'));
    if ($text !== '') add_comment($pdo, $postId, current_user_id(), $text);
    redirect('/posts/' . $postId);
}

if (preg_match('~^/posts/(\d+)/react$~', $uri, $m) && $method === 'POST') {
    check_csrf(); require_auth_or_redirect();
    $postId = (int)$m[1];
    $reaction = (string)param('reaction');
    $res = set_reaction($pdo, $postId, current_user_id(), $reaction);
    if (!$res['ok']) flash('Ошибка реакции: ' . ($res['error'] ?? ''));
    redirect('/posts/' . $postId);
}

if ($uri === '/analytics' && $method === 'GET') {
    require_auth_or_redirect();
    $stats = author_stats($pdo, current_user_id());
    render('analytics', compact('stats')); exit;
}

http_response_code(404); echo 'Not Found';
