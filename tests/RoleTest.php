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

    public function testViewersSeeNoL3AndOnlyDevicesOfTheMap(): void
    {
        $cache = new \ReflectionProperty(PluginSettings::class, 'cache');
        $cache->setAccessible(true);
        $cache->setValue(null, array_merge(PluginSettings::DEFAULTS, ['l3_enabled' => 1, 'editors' => '2', 'viewers' => '3', 'devices' => '10,11']));
        try {
            $this->assertTrue(PluginSettings::canSeeL3($this->user(1, true)));
            $this->assertTrue(PluginSettings::canSeeL3($this->user(2, false)));
            $this->assertSame(false, PluginSettings::canSeeL3($this->user(3, false)));   // viewer
            $this->assertSame(false, PluginSettings::canSeeL3(null));
            $this->assertTrue(PluginSettings::mayReadDevice($this->user(3, false), 10));
            $this->assertSame(false, PluginSettings::mayReadDevice($this->user(3, false), 99));
            $this->assertTrue(PluginSettings::mayReadDevice($this->user(2, false), 99));   // editor
            $this->assertSame(false, PluginSettings::mayReadDevice($this->user(4, false), 10));
        } finally {
            $cache->setValue(null, null);
        }
    }
}
