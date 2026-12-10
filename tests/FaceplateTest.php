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

    public function testPanelFromDellOs10ConfigKeepsEveryPortAndUplinkClass(): void
    {
        $cfg = "interface mgmt1/1/1\n no shutdown\n!\ninterface vlan1\n no shutdown\n!\n";
        for ($i = 1; $i <= 54; $i++) {
            $cfg .= "interface ethernet1/1/$i\n".($i % 2 ? " no shutdown\n" : " shutdown\n")." switchport mode trunk\n!\n";
        }
        $cfg .= "interface ethernet1/1/35:1\n no shutdown\n!\ninterface port-channel5\n no shutdown\n!\n";
        $parsed = \ArK761\NetMapL2L3\Config\Parser::parse($cfg);
        $panel = Faceplate::fromConfig($parsed['ports'], 's5248Fon');

        $this->assertSame(54, count($panel));
        $this->assertSame('ethernet1/1/1', $panel[0][0]);
        $this->assertSame('ethernet1/1/54', $panel[53][0]);
        $this->assertSame(10, $panel[0][1]);
        $this->assertSame(10, $panel[47][1]);
        $this->assertSame(40, $panel[48][1]);
        $this->assertSame(1, $panel[0][2]);
        $this->assertSame(0, $panel[1][2]);
    }

    public function testMikrotikPortsComeFromTheModelName(): void
    {
        $p = Faceplate::fromMikrotikModel('CRS354-48G-4S+2Q+', ['ether5' => false]);
        $this->assertSame(54, count($p));
        $this->assertSame('ether1', $p[0][0]);
        $this->assertSame(1, $p[0][1]);
        $this->assertSame(0, $p[4][2]);
        $this->assertSame('sfp-sfpplus1', $p[48][0]);
        $this->assertSame(10, $p[48][1]);
        $this->assertSame(40, $p[53][1]);

        $this->assertSame(26, count(Faceplate::fromMikrotikModel('RouterOS CRS326-24S+2Q+')));
        $this->assertSame(15, count(Faceplate::fromMikrotikModel('CCR2004-1G-12S+2XS')));
        $this->assertSame([], Faceplate::fromMikrotikModel('s5248Fon'));

        $crs312 = Faceplate::fromMikrotikModel('CRS312-4C+8XG 7.24.2 (stable)');   // 4 combo SFP+ + 8 x 10G copper
        $this->assertSame(12, count($crs312));
        $this->assertSame('combo1', $crs312[0][0]);
        $this->assertSame('ether1', $crs312[4][0]);
        $this->assertSame(10, $crs312[4][1]);
    }

    public function testDellModelRuleDoesNotMatchMikrotik(): void
    {
        $p = Faceplate::fromConfig(['sfp-sfpplus1' => true, 'sfp-sfpplus2' => true], 'CRS354-48G-4S+2Q+');
        $this->assertSame([10, 10], array_column($p, 1));
    }

    public function testOnlyPortsThatAreUpInLibrenmsAreLit(): void
    {
        $panel = [['ethernet1/1/1', 10, 1], ['ethernet1/1/2', 10, 1], ['ethernet1/1/35', 10, 0]];
        $p = Faceplate::withOperStatus($panel, ['ethernet1/1/1' => true, 'ethernet1/1/2' => false, 'ethernet1/1/35:1' => true]);
        $this->assertSame([1, 0, 1], array_column($p, 2));
    }
}
