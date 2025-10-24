<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ReactionTest extends TestCase {
  public function testLikeToggleAndDislike(): void {
    $pdo = t_pdo();

    register_user($pdo, 'eva', '123456');
    $uid = (int)$pdo->query("SELECT id FROM users WHERE login='eva'")->fetchColumn();
    $pid = create_post($pdo, $uid, 'Post', 'Body');

    // like
    $r1 = set_reaction($pdo, $pid, $uid, 'like');
    $this->assertTrue($r1['ok']);
    $this->assertSame(1, $r1['likes']);

    // повторный like снимает реакцию
    $r2 = set_reaction($pdo, $pid, $uid, 'like');
    $this->assertTrue($r2['ok']);
    $row = $pdo->query("SELECT likes, dislikes FROM posts WHERE id=$pid")->fetch();
    $this->assertSame(0, (int)$row['likes']);
    $this->assertSame(0, (int)$row['dislikes']);

    // dislike
    $r3 = set_reaction($pdo, $pid, $uid, 'dislike');
    $this->assertTrue($r3['ok']);
    $this->assertSame(1, $r3['dislikes']);
  }
}
