<?php

namespace ArK761\NetMapL2L3\Tests;

use ArK761\NetMapL2L3\Support\ManualBackup;
use PHPUnit\Framework\TestCase;

class ManualBackupTest extends TestCase
{
    public function testDiffNamesWhatARestoreWouldChange(): void
    {
        $link = fn (int $id, string $port) => ['id' => $id, 'a_node' => 'd:1', 'a_port' => $port, 'b_node' => 'm:5', 'b_port' => null, 'kind' => 'link', 'updated_at' => 'x'.$id.$port];
        $node = ['id' => 5, 'name' => 'Internet', 'updated_at' => '1'];
        $old = ['nodes' => [$node], 'links' => [$link(1, 'eth1'), $link(2, 'eth2')]];
        $now = ['nodes' => [['updated_at' => '2'] + $node], 'links' => [$link(2, 'eth9'), $link(3, 'eth3')]];

        $d = ManualBackup::diff($now, $old, ['d:1' => 'FW']);
        $this->assertSame(['FW eth1 ↔ Internet'], $d['manual_links']['add']);
        $this->assertSame(['FW eth3 ↔ Internet'], $d['manual_links']['del']);
        $this->assertSame(['FW eth2 ↔ Internet'], $d['manual_links']['chg']);
        $this->assertSame([], $d['manual_nodes']['chg']);   // only the timestamp differs
        $this->assertNull(ManualBackup::decode(null));
        $this->assertNull(ManualBackup::decode('{}'));
    }
}
