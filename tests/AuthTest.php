<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase {
  public function testRegisterAndLogin(): void {
    $pdo = t_pdo();

    $r = register_user($pdo, 'alice', 'secret123');
    $this->assertTrue($r['ok'], 'Регистрация должна пройти');

    $r2 = register_user($pdo, 'alice', 'secret123');
    $this->assertFalse($r2['ok'], 'Повторная регистрация должна падать');

    $l = login_user($pdo, 'alice', 'secret123');
    $this->assertTrue($l['ok'], 'Логин с правильным паролем должен пройти');

    $l2 = login_user($pdo, 'alice', 'wrong');
    $this->assertFalse($l2['ok'], 'Логин с неверным паролем должен падать');
  }
}
