<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../src/Jwt.php';

final class JwtTest extends TestCase {
  public function testSignAndVerify(): void {
    $secret = 'test_secret';
    $payload = ['sub'=>123,'login'=>'alice','iat'=>time(),'exp'=>time()+60];
    $jwt = jwt_sign($payload, $secret);
    $this->assertIsString($jwt);

    $verified = jwt_verify($jwt, $secret);
    $this->assertNotNull($verified);
    $this->assertSame(123, $verified['sub']);
    $this->assertSame('alice', $verified['login']);
  }

  public function testExpired(): void {
    $secret = 'test_secret';
    $jwt = jwt_sign(['sub'=>1,'exp'=>time()-1], $secret);
    $this->assertNull(jwt_verify($jwt, $secret), 'Просроченный токен должен быть недействительным');
  }
}
