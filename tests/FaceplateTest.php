<?php

namespace ArK761\NetMapL2L3\Tests;

use ArK761\NetMapL2L3\Graph\Faceplate;
use PHPUnit\Framework\TestCase;

class FaceplateTest extends TestCase
{
    public function testPortsAreSortedNaturallyAndLagsDropped(): void
    {
        $p = Faceplate::compact([
            ['name' => 'ethernet1/1/10', 'speed' => 10_000_000_000, 'up' => true, 'type' => 'ethernetCsmacd'],
            ['name' => 'ethernet1/1/2', 'speed' => 1_000_000_000, 'up' => false, 'type' => 'ethernetCsmacd'],
            ['name' => 'port-channel5', 'speed' => 100_000_000_000, 'up' => true, 'type' => 'ieee8023adLag'],
            ['name' => 'Vlan10', 'speed' => 0, 'up' => true, 'type' => 'l2vlan'],
        ]);

        $this->assertSame(['ethernet1/1/2', 'ethernet1/1/10'], array_column($p, 0));
        $this->assertSame([1, 10], array_column($p, 1));
        $this->assertSame([0, 1], array_column($p, 2));
    }

    public function testSpeedClassesAndUnknownSpeedFollowsNeighbour(): void
    {
        $p = Faceplate::compact([
            ['name' => 'e1', 'speed' => 100_000_000_000, 'up' => true, 'type' => 'ethernetCsmacd'],
            ['name' => 'e2', 'speed' => 0, 'up' => false, 'type' => 'ethernetCsmacd'],
        ]);

        $this->assertSame([40, 40], array_column($p, 1));
    }
}
