<?php // src/PostModel.php
declare(strict_types=1);

function list_posts(PDO $pdo, int $page = 1, int $perPage = 10): array {
    $offset = ($page - 1) * $perPage;
    $st = $pdo->prepare(
        'SELECT p.*, u.login AS author
         FROM posts p
         JOIN users u ON u.id = p.user_id
         ORDER BY p.created_at DESC
         LIMIT ? OFFSET ?'
    );
    $st->bindValue(1, $perPage, PDO::PARAM_INT);
    $st->bindValue(2, $offset, PDO::PARAM_INT);
    $st->execute();
    $rows = $st->fetchAll();

    $count = (int)$pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
    return ['rows' => $rows, 'total' => $count];
}

function get_post(PDO $pdo, int $id): ?array {
    $st = $pdo->prepare(
        'SELECT p.*, u.login AS author
         FROM posts p
         JOIN users u ON u.id = p.user_id
         WHERE p.id = ?'
    );
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function create_post(PDO $pdo, int $userId, string $title, string $content): int {
    $st = $pdo->prepare('INSERT INTO posts(user_id, title, content) VALUES (?, ?, ?)');
    $st->execute([$userId, $title, $content]);
    return (int)$pdo->lastInsertId();
}

function update_post(PDO $pdo, int $id, string $title, string $content): void {
    $st = $pdo->prepare('UPDATE posts SET title = ?, content = ? WHERE id = ?');
    $st->execute([$title, $content, $id]);
}

function delete_post(PDO $pdo, int $id): void {
    $st = $pdo->prepare('DELETE FROM posts WHERE id = ?');
    $st->execute([$id]);
}

function list_comments(PDO $pdo, int $postId): array {
    $st = $pdo->prepare(
        'SELECT c.*, u.login AS author
         FROM comments c
         JOIN users u ON u.id = c.user_id
         WHERE c.post_id = ?
         ORDER BY c.created_at ASC'
    );
    $st->execute([$postId]);
    return $st->fetchAll();
}

function add_comment(PDO $pdo, int $postId, int $userId, string $text): void {
    $st = $pdo->prepare('INSERT INTO comments(post_id, user_id, text) VALUES (?, ?, ?)');
    $st->execute([$postId, $userId, $text]);
}

function increment_view(PDO $pdo, int $postId): void {
    $_SESSION['viewed'] = $_SESSION['viewed'] ?? [];
    if (!in_array($postId, $_SESSION['viewed'], true)) {
        $st = $pdo->prepare('UPDATE posts SET views = views + 1 WHERE id = ?');
        $st->execute([$postId]);
        $_SESSION['viewed'][] = $postId;
    }
}

function set_reaction(PDO $pdo, int $postId, int $userId, string $reaction): array {
    if (!in_array($reaction, ['like', 'dislike'], true)) {
        return ['ok' => false, 'error' => 'Bad reaction'];
    }

    $pdo->beginTransaction();
    try {
        // читаем/блокируем текущую реакцию пользователя
        $st = $pdo->prepare('SELECT id, reaction FROM post_reactions WHERE post_id = ? AND user_id = ? FOR UPDATE');
        $st->execute([$postId, $userId]);
        $row = $st->fetch();

        if ($row) {
            if ($row['reaction'] === $reaction) {
                // повторный клик — убрать реакцию
                $st = $pdo->prepare('DELETE FROM post_reactions WHERE id = ?');
                $st->execute([$row['id']]);
            } else {
                // сменить реакцию
                $st = $pdo->prepare('UPDATE post_reactions SET reaction = ? WHERE id = ?');
                $st->execute([$reaction, $row['id']]);
            }
        } else {
            // новая реакция
            $st = $pdo->prepare('INSERT INTO post_reactions(post_id, user_id, reaction) VALUES (?, ?, ?)');
            $st->execute([$postId, $userId, $reaction]);
        }

        // пересчёт агрегатов в posts
        $st = $pdo->prepare(
            'SELECT
                SUM(reaction = "like")    AS likes,
                SUM(reaction = "dislike") AS dislikes
             FROM post_reactions
             WHERE post_id = ?'
        );
        $st->execute([$postId]);
        $agg = $st->fetch() ?: ['likes' => 0, 'dislikes' => 0];

        $st = $pdo->prepare('UPDATE posts SET likes = ?, dislikes = ? WHERE id = ?');
        $st->execute([(int)($agg['likes'] ?? 0), (int)($agg['dislikes'] ?? 0), $postId]);

        $pdo->commit();
        return ['ok' => true, 'likes' => (int)($agg['likes'] ?? 0), 'dislikes' => (int)($agg['dislikes'] ?? 0)];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

function author_stats(PDO $pdo, int $userId): array {
    $st = $pdo->prepare(
        'SELECT COUNT(*) AS posts,
                COALESCE(SUM(views),0)    AS views,
                COALESCE(SUM(likes),0)    AS likes,
                COALESCE(SUM(dislikes),0) AS dislikes
         FROM posts
         WHERE user_id = ?'
    );
    $st->execute([$userId]);
    $totals = $st->fetch() ?: ['posts'=>0,'views'=>0,'likes'=>0,'dislikes'=>0];

    $st = $pdo->prepare(
        'SELECT id, title, views, likes, dislikes
         FROM posts
         WHERE user_id = ?
         ORDER BY views DESC, likes DESC
         LIMIT 10'
    );
    $st->execute([$userId]);
    $top = $st->fetchAll();

    return ['totals' => $totals, 'top' => $top];
}
