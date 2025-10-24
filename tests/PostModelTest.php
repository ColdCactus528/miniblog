<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PostModelTest extends TestCase {
  public function testCreateAndList(): void {
    $pdo = t_pdo();

    register_user($pdo, 'bob', 'pass123');
    $uid = (int)$pdo->query("SELECT id FROM users WHERE login='bob'")->fetchColumn();

    $pid = create_post($pdo, $uid, 'Hello', 'World');
    $this->assertGreaterThan(0, $pid);

    $list = list_posts($pdo, 1, 10);
    $this->assertSame(1, $list['total']);
    $this->assertSame('Hello', $list['rows'][0]['title']);
  }
}
