<?php

namespace ArK761\NetMapL2L3\Tests;

use ArK761\NetMapL2L3\Support\PluginSettings;
use PHPUnit\Framework\TestCase;

class RoleTest extends TestCase
{
    private function user(int $id, bool $admin): object
    {
        return new class($id, $admin)
        {
            public function __construct(public int $user_id, private bool $admin)
            {
            }

            public function can(string $ability): bool
            {
                return $ability === 'admin' && $this->admin;
            }
        };
    }

    public function testAdminEditsAndStrangersHaveNoAccess(): void
    {
        $this->assertSame('edit', PluginSettings::role($this->user(1, true)));
        $this->assertTrue(PluginSettings::canEdit($this->user(1, true)));
        $this->assertNull(PluginSettings::role($this->user(2, false)));   // on no list: no access
        $this->assertNull(PluginSettings::role(null));
        $this->assertSame(false, PluginSettings::canEdit($this->user(2, false)));
    }
}
