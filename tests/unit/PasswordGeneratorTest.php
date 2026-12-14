<?php

use App\Libraries\PasswordGenerator;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PasswordGeneratorTest extends CIUnitTestCase
{
    public function testFormatIsFourGroupsOfFive(): void
    {
        $password = PasswordGenerator::generate();

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{5}(-[A-Za-z0-9]{5}){3}$/', $password);
    }

    public function testExcludesLookAlikeCharacters(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $this->assertDoesNotMatchRegularExpression('/[0O1lI]/', PasswordGenerator::generate());
        }
    }

    public function testEveryPasswordIsUnique(): void
    {
        $passwords = [];
        for ($i = 0; $i < 500; $i++) {
            $passwords[] = PasswordGenerator::generate();
        }

        $this->assertCount(500, array_unique($passwords));
    }

    public function testHashVerifiesWithBcrypt(): void
    {
        $password = PasswordGenerator::generate();
        $hash     = PasswordGenerator::hash($password);

        $this->assertStringStartsWith('$2y$12$', $hash);
        $this->assertTrue(password_verify($password, $hash));
        $this->assertFalse(password_verify('password', $hash));
    }
}
