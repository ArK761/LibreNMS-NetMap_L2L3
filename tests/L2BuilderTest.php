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

    private function m(int $local, int $pid, string $port, int $lag, ?int $remote, string $rport): array
    {
        return $this->link($local, $port, $remote, $rport, [
            'local_port_id' => $pid, 'local_lag_id' => $lag, 'local_lag_name' => 'Po'.$lag, 'local_speed' => 10_000_000_000,
        ]);
    }

    public function testPortSelectionKeepsOnlyTickedPorts(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1'), $this->dev(2, 'sw2')],
            [$this->link(1, 'Te1/0/1', 2, 'a', ['local_port_id' => 11]), $this->link(1, 'Te1/0/2', 2, 'b', ['local_port_id' => 12])],
            ['selected' => [1, 2], 'ports' => [1 => [12]]]
        );

        $this->assertCount(1, $g['edges']);
        $this->assertSame('Te1/0/2', $g['edges'][0]['from_port']);
    }

    public function testDeviceWithoutSelectionKeepsAllPorts(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1'), $this->dev(2, 'sw2')],
            [$this->link(1, 'Te1/0/1', 2, 'a', ['local_port_id' => 11]), $this->link(1, 'Te1/0/2', 2, 'b', ['local_port_id' => 12])],
            ['selected' => [1, 2], 'ports' => [9 => [1]]]
        );

        $this->assertCount(2, $g['edges']);
    }

    public function testTickedPortChannelIsOneLink(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1'), $this->dev(2, 'sw2')],
            [$this->m(1, 11, 'Te1/0/1', 50, 2, 'Te1/0/1'), $this->m(1, 12, 'Te1/0/2', 50, 2, 'Te1/0/2')],
            ['selected' => [1, 2], 'ports' => [1 => [50]]]
        );

        $this->assertCount(1, $g['edges']);
        $this->assertSame('lag', $g['edges'][0]['kind']);
        $this->assertSame(2, $g['edges'][0]['members']);
        $this->assertSame('Po50', $g['edges'][0]['from_port']);
        $this->assertSame(20_000_000_000, $g['edges'][0]['speed']);
    }

    public function testPortChannelSeenFromBothEndsIsOneLinkWithBothNames(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1'), $this->dev(2, 'sw2')],
            [
                $this->m(1, 11, 'Te1/0/1', 50, 2, 'Te1/0/5'), $this->m(1, 12, 'Te1/0/2', 50, 2, 'Te1/0/6'),
                $this->m(2, 21, 'Te1/0/5', 60, 1, 'Te1/0/1'), $this->m(2, 22, 'Te1/0/6', 60, 1, 'Te1/0/2'),
            ],
            ['selected' => [1, 2], 'ports' => [1 => [50], 2 => [60]]]
        );

        $this->assertCount(1, $g['edges']);
        $this->assertSame('Po50', $g['edges'][0]['from_port']);
        $this->assertSame('Po60', $g['edges'][0]['to_port']);
    }

    public function testMembersOfUntickedPortChannelAreIndividualLinksWhenTicked(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1'), $this->dev(2, 'sw2')],
            [$this->m(1, 11, 'Te1/0/1', 50, 2, 'Te1/0/1'), $this->m(1, 12, 'Te1/0/2', 50, 2, 'Te1/0/2')],
            ['selected' => [1, 2], 'ports' => [1 => [11]]]
        );

        $this->assertCount(1, $g['edges']);
        $this->assertSame('link', $g['edges'][0]['kind']);
    }

    public function testStubPortGetsQuestionMarkNode(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1')],
            [],
            ['selected' => [1], 'stub_ports' => [['device_id' => 1, 'port_id' => 99, 'name' => 'Te1/0/9']]]
        );

        $this->assertCount(2, $g['nodes']);
        $this->assertSame('stub', $g['nodes'][1]['kind']);
        $this->assertCount(1, $g['edges']);
        $this->assertSame('stub', $g['edges'][0]['kind']);
    }

    public function testPortChannelIsCollapsedEvenWithoutAPortSelection(): void
    {
        $g = L2Builder::build(
            [$this->dev(1, 'sw1'), $this->dev(2, 'sw2')],
            [$this->m(1, 11, 'Te1/0/1', 50, 2, 'Te1/0/1'), $this->m(1, 12, 'Te1/0/2', 50, 2, 'Te1/0/2'), $this->link(1, 'Te1/0/9', 2, 'Te1/0/9', ['local_port_id' => 19])],
            ['selected' => [1, 2]]
        );

        $this->assertCount(2, $g['edges']);
        $kinds = array_column($g['edges'], 'kind');
        sort($kinds);
        $this->assertSame(['lag', 'link'], $kinds);
    }

    public function testPartiallyReportedPortChannelIsOneEdgeNotTwo(): void
    {
        // sw1 reports both member cables, sw2 only one (and sw2's other member is not seen at all)
        $rows = [
            $this->m(1, 11, 'eth53', 5, 2, 'eth53'), $this->m(1, 12, 'eth54', 5, 2, 'eth54'),
            $this->m(2, 21, 'eth53', 5, 1, 'eth53'),
            $this->m(2, 22, 'eth54', 5, null, 'eth54'),
        ];
        // sw2 eth54 row has no remote device -> must not create a second edge between sw1 and sw2
        $rows[3]['remote_device_id'] = 1;
        $rows[3]['remote_port'] = 'eth54';
        $g = L2Builder::build([$this->dev(1, 'sw1'), $this->dev(2, 'sw2')], $rows, ['selected' => [1, 2]]);

        $this->assertCount(1, $g['edges']);
        $this->assertSame('lag', $g['edges'][0]['kind']);
        $this->assertSame(2, $g['edges'][0]['members']);
    }

    public function testRemoteEndOfPortChannelIsNamedAfterItsPortChannel(): void
    {
        $rows = [$this->m(1, 11, 'eth53', 5, 2, 'eth53'), $this->m(2, 21, 'eth53', 7, 1, 'eth53')];
        $g = L2Builder::build([$this->dev(1, 'sw1'), $this->dev(2, 'sw2')], $rows, ['selected' => [1, 2]]);

        $this->assertCount(1, $g['edges']);
        $this->assertSame(true, in_array($g['edges'][0]['from_port'].'/'.$g['edges'][0]['to_port'], ['Po5/Po7', 'Po7/Po5'], true));
    }

    public function testPortChannelSpeedIsMembersTimesMemberSpeedEvenIfOneEndReportsLess(): void
    {
        $a1 = $this->m(1, 11, 'e53', 5, 2, 'e53'); $a1['local_speed'] = 100_000_000_000;
        $a2 = $this->m(1, 12, 'e54', 5, 2, 'e54'); $a2['local_speed'] = 100_000_000_000;
        $b1 = $this->m(2, 21, 'e53', 5, 1, 'e53'); $b1['local_speed'] = 100_000_000_000;
        $a1['remote_speed'] = 100_000_000_000; $a2['remote_speed'] = 0;
        $g = L2Builder::build([$this->dev(1, 'sw1'), $this->dev(2, 'sw2')], [$a1, $a2, $b1], ['selected' => [1, 2]]);

        $this->assertCount(1, $g['edges']);
        $this->assertSame(200_000_000_000, (int) $g['edges'][0]['speed']);
    }

    public function testStatsExplainWhatWasNotDrawn(): void
    {
        $junk = $this->link(1, 'Te1/0/9', null, 'x', ['remote_hostname' => 'Not Advertised', 'local_port_id' => 19]);
        $outside = $this->link(1, 'Te1/0/8', 2, 'y', ['local_port_id' => 18]);
        $g = L2Builder::build([$this->dev(1, 'sw1'), $this->dev(2, 'sw2')], [$junk, $outside], ['selected' => [1], 'show_unknown' => false]);

        $this->assertSame(2, $g['stats']['rows']);
        $this->assertSame(1, $g['stats']['junk']);
        $this->assertSame(1, $g['stats']['outside_hidden']);
    }

    public function testLagEdgeKeepsItsSource(): void
    {
        $r1 = $this->m(1, 11, 'Te1/0/1', 50, 2, 'Te1/0/1') + ['local_lag_src' => 'config'];
        $r2 = $this->m(1, 12, 'Te1/0/2', 50, 2, 'Te1/0/2') + ['local_lag_src' => 'config'];
        $g = L2Builder::build([$this->dev(1, 'sw1'), $this->dev(2, 'sw2')], [$r1, $r2], ['selected' => [1, 2]]);

        $this->assertSame('config', $g['edges'][0]['lag_src']);
    }
}
