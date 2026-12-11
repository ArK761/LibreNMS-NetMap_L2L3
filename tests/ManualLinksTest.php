<?php

namespace ArK761\NetMapL2L3\Tests;

use ArK761\NetMapL2L3\Graph\ManualLinks;
use PHPUnit\Framework\TestCase;

class ManualLinksTest extends TestCase
{
    private function auto(string $from, string $fp, string $to, string $tp, string $kind = 'link'): array
    {
        return ['id' => 'e:'.md5($from.$fp.$to.$tp), 'from' => $from, 'to' => $to, 'from_port' => $fp, 'to_port' => $tp, 'source' => 'auto', 'kind' => $kind];
    }

    private function manual(array $m): array
    {
        return $m + ['id' => 1, 'a_port' => null, 'b_port' => null, 'a_ports' => [], 'b_ports' => [], 'kind' => 'link', 'speed' => null, 'label' => null, 'note' => null];
    }

    public function testManualPortChannelReplacesAutomaticOneAndItsMemberLinks(): void
    {
        $edges = [
            $this->auto('d:1', 'port-channel5', 'd:2', 'port-channel5', 'lag'),
            $this->auto('d:1', 'ethernet1/1/53', 'd:2', 'ethernet1/1/53'),
            $this->auto('d:1', 'ethernet1/1/10', 'd:3', 'ethernet1/1/10'),
        ];
        $out = ManualLinks::apply($edges, ['d:1' => true, 'd:2' => true, 'd:3' => true], [$this->manual([
            'id' => 7, 'a_node' => 'd:1', 'b_node' => 'd:2', 'kind' => 'lag', 'label' => 'Po5', 'speed' => 200_000_000_000,
            'a_ports' => ['ethernet1/1/53', 'ethernet1/1/54'], 'b_ports' => ['ethernet1/1/53', 'ethernet1/1/54'],
        ])]);

        $this->assertSame(2, count($out));
        $this->assertSame('ethernet1/1/10', $out[0]['from_port']);
        $this->assertSame('e:m7', $out[1]['id']);
        $this->assertSame(2, $out[1]['members']);
        $this->assertSame(200_000_000_000, $out[1]['speed']);
    }

    public function testManualLinkReplacesTheSameCableSeenInEitherDirection(): void
    {
        $edges = [$this->auto('d:2', 'ethernet1/1/49', 'd:1', 'ethernet1/1/50')];
        $out = ManualLinks::apply($edges, ['d:1' => true, 'd:2' => true], [$this->manual([
            'a_node' => 'd:1', 'b_node' => 'd:2', 'a_port' => 'e1/1/50', 'b_port' => 'ethernet1/1/49', 'speed' => 10_000_000_000,
        ])]);

        $this->assertSame(1, count($out));
        $this->assertSame('manual', $out[0]['source']);
    }

    public function testLinkToADeviceNotOnTheMapIsSkipped(): void
    {
        $out = ManualLinks::apply([], ['d:1' => true], [$this->manual(['a_node' => 'd:1', 'b_node' => 'd:9', 'a_port' => 'x', 'b_port' => 'y'])]);
        $this->assertSame(0, count($out));
    }

    public function testCleanRejectsBadInputAndKeepsGoodInput(): void
    {
        $this->assertSame('nodes', ManualLinks::clean(['a_node' => 'd:1', 'b_node' => 'd:1', 'a_port' => 'a', 'b_port' => 'b']));
        $this->assertSame('nodes', ManualLinks::clean(['a_node' => 'x; drop', 'b_node' => 'd:1']));
        $this->assertSame(null, ManualLinks::clean(['a_node' => 'd:1', 'b_node' => 'd:2', 'a_port' => 'a'])['b_port']);   // a port is optional
        $this->assertSame('lag', ManualLinks::clean(['a_node' => 'd:1', 'b_node' => 'd:2', 'kind' => 'lag', 'label' => 'Po5']));

        $row = ManualLinks::clean(['a_node' => 'd:1', 'b_node' => 'd:2', 'kind' => 'lag', 'label' => ' Po5 ',
            'a_ports' => 'ethernet1/1/53, ethernet1/1/54 ethernet1/1/53', 'b_ports' => ['ethernet1/1/53'], 'speed' => '200000000000']);
        $this->assertSame('Po5', $row['label']);
        $this->assertSame('["ethernet1\/1\/53","ethernet1\/1\/54"]', $row['a_ports']);
        $this->assertSame(200000000000, $row['speed']);
    }

    public function testOwnObjectNeedsNoPort(): void
    {
        $row = ManualLinks::clean(['a_node' => 'm:5', 'b_node' => 'd:1', 'kind' => 'link', 'a_port' => '', 'b_port' => 'ethernet1/1/1']);
        $this->assertSame('m:5', $row['a_node']);
        $this->assertSame(null, $row['a_port']);
        $this->assertSame(null, ManualLinks::clean(['a_node' => 'm:5', 'b_node' => 'd:1', 'kind' => 'link', 'a_port' => '', 'b_port' => ''])['b_port']);
        $this->assertSame('m:6', ManualLinks::clean(['a_node' => 'm:5', 'b_node' => 'm:6', 'kind' => 'link'])['b_node']);   // cloud <-> internet

        $this->assertSame('name', ManualLinks::cleanNode(['name' => ' ']));
        $n = ManualLinks::cleanNode(['name' => 'Internet O2', 'kind' => 'cloud', 'ip' => 'bad', 'note' => '']);
        $this->assertSame('cloud', $n['kind']);
        $this->assertSame(null, $n['ip']);
        $this->assertSame('other', ManualLinks::cleanNode(['name' => 'x', 'kind' => '<script>'])['kind']);
        $big = ManualLinks::cleanNode(['name' => 'x', 'kind' => 'cloud', 'width' => '5000', 'height' => 120, 'color' => '#FF8800']);
        $this->assertSame([1000, 120, '#ff8800'], [$big['width'], $big['height'], $big['color']]);
        $this->assertSame(null, ManualLinks::cleanNode(['name' => 'x', 'color' => 'red;'])['color']);
        $this->assertSame('m:7', ManualLinks::nodeFromRow(['id' => 7, 'name' => 'x', 'kind' => 'cloud', 'ip' => null, 'note' => null])['id']);
    }
}
