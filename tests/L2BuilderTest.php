<?php

namespace ArK761\NetMapL2L3\Tests;

use ArK761\NetMapL2L3\Graph\L2Builder;
use PHPUnit\Framework\TestCase;

class L2BuilderTest extends TestCase
{
    private function dev(int $id, string $name, string $type = 'network', bool $up = true): array
    {
        return ['device_id' => $id, 'name' => $name, 'type' => $type, 'os' => 'dellos', 'status' => $up];
    }

    private function link(int $from, string $fp, ?int $to, string $tp, array $extra = []): array
    {
        return $extra + [
            'local_device_id' => $from, 'local_port' => $fp, 'local_port_id' => $from * 100,
            'remote_device_id' => $to, 'remote_port' => $tp, 'remote_hostname' => $to ? "sw$to" : 'ghost',
            'protocol' => 'lldp',
        ];
    }

    public function testBothDirectionsGiveOneEdge(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1'), $this->dev(2, 'sw2')],
            [$this->link(1, 'Te1/0/1', 2, 'Te1/0/24'), $this->link(2, 'Te1/0/24', 1, 'Te1/0/1')],
            ['selected' => [1, 2]]
        );

        $this->assertCount(2, $g['nodes']);
        $this->assertCount(1, $g['edges']);
    }

    public function testTwoParallelLinksAreTwoEdges(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1'), $this->dev(2, 'sw2')],
            [$this->link(1, 'Te1/0/1', 2, 'Te1/0/1'), $this->link(1, 'Te1/0/2', 2, 'Te1/0/2')],
            ['selected' => [1, 2]]
        );

        $this->assertCount(2, $g['edges']);
    }

    public function testNeighbourOutsideSelectionIsGreyNode(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1'), $this->dev(2, 'sw2')],
            [$this->link(1, 'Te1/0/1', 2, 'Te1/0/1')],
            ['selected' => [1], 'show_unknown' => true]
        );

        $this->assertCount(2, $g['nodes']);
        $this->assertSame('outside', $g['nodes'][1]['group']);
    }

    public function testShowUnknownOffHidesOutsideAndUnknown(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1'), $this->dev(2, 'sw2')],
            [$this->link(1, 'Te1/0/1', 2, 'Te1/0/1'), $this->link(1, 'Te1/0/2', null, 'eth0')],
            ['selected' => [1], 'show_unknown' => false]
        );

        $this->assertCount(1, $g['nodes']);
        $this->assertCount(0, $g['edges']);
    }

    public function testUnknownNeighbourWithoutDeviceId(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1')],
            [$this->link(1, 'Te1/0/2', null, 'eth0')],
            ['selected' => [1]]
        );

        $this->assertSame('unknown', $g['nodes'][1]['kind']);
        $this->assertSame('u:ghost', $g['nodes'][1]['id']);
        $this->assertCount(1, $g['edges']);
    }

    public function testLinksOfDevicesOutsideSelectionAreIgnored(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1'), $this->dev(2, 'sw2'), $this->dev(3, 'sw3')],
            [$this->link(2, 'Te1/0/1', 3, 'Te1/0/1')],
            ['selected' => [1]]
        );

        $this->assertCount(1, $g['nodes']);
        $this->assertCount(0, $g['edges']);
    }

    public function testUtilizationIsTheBusierDirectionOverTheSlowerSpeed(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1'), $this->dev(2, 'sw2')],
            [$this->link(1, 'Te1/0/1', 2, 'Te1/0/1', [
                'local_speed' => 10_000_000_000, 'remote_speed' => 1_000_000_000,
                'local_in_bps' => 100_000_000.0, 'local_out_bps' => 500_000_000.0,
            ])],
            ['selected' => [1, 2]]
        );

        $this->assertSame(1_000_000_000, $g['edges'][0]['speed']);
        $this->assertSame(0.5, $g['edges'][0]['util']);
    }

    public function testUnknownSpeedGivesNullUtilization(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1'), $this->dev(2, 'sw2')],
            [$this->link(1, 'Te1/0/1', 2, 'Te1/0/1')],
            ['selected' => [1, 2]]
        );

        $this->assertNull($g['edges'][0]['util']);
    }

    public function testStatusAndKind(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'fw', 'firewall', false), $this->dev(2, 'sw2')],
            [],
            ['selected' => [1, 2]]
        );

        $this->assertSame('firewall', $g['nodes'][0]['kind']);
        $this->assertSame('down', $g['nodes'][0]['status']);
        $this->assertSame('switch', $g['nodes'][1]['kind']);
        $this->assertSame('up', $g['nodes'][1]['status']);
    }

    public function testSelfLinkIsIgnored(): void
    {
        $g = L2Builder::build([$this->dev(1, 'sw1')], [$this->link(1, 'Te1/0/1', 1, 'Te1/0/2')], ['selected' => [1]]);

        $this->assertCount(0, $g['edges']);
    }

    public function testJunkNeighbourNamesAreNotDrawn(): void
    {
        $junk = fn (string $h) => $this->link(1, 'Te1/0/9', null, 'x', ['remote_hostname' => $h]);
        $g = L2Builder::build([$this->dev(1, 'sw1')], [$junk('Not Advertised'), $junk('6c:92:cf:54:26:10')], ['selected' => [1]]);

        $this->assertCount(1, $g['nodes']);
        $this->assertCount(0, $g['edges']);
    }
}
