<?php

namespace ArK761\NetMapL2L3\Tests;

use ArK761\NetMapL2L3\Graph\Locations;
use PHPUnit\Framework\TestCase;

class LocationsTest extends TestCase
{
    public function testCleanKeepsFourLevels(): void
    {
        $out = Locations::clean([
            ['id' => 'l1', 'name' => 'Rastislavova', 'members' => ['d:5']],
            ['id' => 'l2', 'name' => 'Serverovňa DC01', 'parent' => 'l1', 'color' => '#2E8B57', 'collapsed' => 1, 'members' => ['d:19', 'm:3']],
            ['id' => 'l3', 'name' => 'Rack A3', 'parent' => 'l2'],
            ['id' => 'l4', 'name' => 'DC01', 'parent' => 'l3'],
            ['id' => 'l5', 'name' => 'Too deep', 'parent' => 'l4'],
        ]);
        $by = array_column($out, null, 'id');
        $this->assertSame('l1', $by['l2']['parent']);
        $this->assertSame('l2', $by['l3']['parent']);
        $this->assertSame('l3', $by['l4']['parent']);
        $this->assertNull($by['l5']['parent'], 'a 5th level goes to the top level');
        $this->assertSame('#2e8b57', $by['l2']['color']);
        $this->assertTrue($by['l2']['collapsed']);
        $this->assertSame(['d:19', 'm:3'], $by['l2']['members']);
    }

    public function testCleanDropsJunkCyclesAndDuplicates(): void
    {
        $out = Locations::clean([
            ['id' => 'l1', 'name' => 'A', 'parent' => 'l2', 'members' => ['d:1', 'x:9', 'd:1', '<script>']],
            ['id' => 'l2', 'name' => 'B', 'parent' => 'l1', 'members' => ['d:1', 'd:2']],
            ['id' => 'bad', 'name' => 'C'],
            ['id' => 'l3', 'name' => '   '],
            ['id' => 'l1', 'name' => 'dup'],
            'junk',
        ]);
        $this->assertCount(2, $out);
        $by = array_column($out, null, 'id');
        $this->assertTrue($by['l1']['parent'] === null || $by['l2']['parent'] === null, 'a cycle is broken');
        $this->assertSame(['d:1'], $by['l1']['members']);
        $this->assertSame(['d:2'], $by['l2']['members'], 'a device is in one location only');
    }
}
