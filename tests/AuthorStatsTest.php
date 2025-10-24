<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;

final class AuthorStatsTest extends TestCase {
  public function testAuthorStatsTotals(): void {
    $pdo = t_pdo();
    register_user($pdo, 'stats', 'p@ss');
    $uid = (int)$pdo->query("SELECT id FROM users WHERE login='stats'")->fetchColumn();

    $a = create_post($pdo, $uid, 'A', 'a');           // 1
    $b = create_post($pdo, $uid, 'B', 'b');           // 2
    $pdo->exec("UPDATE posts SET views=5, likes=2, dislikes=1 WHERE id=$a");
    $pdo->exec("UPDATE posts SET views=3, likes=1, dislikes=0 WHERE id=$b");

    $stats = author_stats($pdo, $uid);
    $this->assertSame(2, (int)$stats['totals']['posts']);
    $this->assertSame(8, (int)$stats['totals']['views']);
    $this->assertSame(3, (int)$stats['totals']['likes']);
    $this->assertSame(1, (int)$stats['totals']['dislikes']);
    $this->assertCount(2, $stats['top']);
  }
}
