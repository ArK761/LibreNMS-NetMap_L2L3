<?php

namespace ArK761\NetMapL2L3\Tests;

use ArK761\NetMapL2L3\Config\LagMapper;
use ArK761\NetMapL2L3\Config\Parser;
use PHPUnit\Framework\TestCase;

class LagMapperTest extends TestCase
{
    private function port(int $id, string $name): object
    {
        return (object) ['port_id' => $id, 'ifName' => $name, 'ifDescr' => $name];
    }

    public function testConfigLagIsMatchedToLibreNmsPorts(): void
    {
        $parsed = Parser::parse("interface ethernet1/1/53\n channel-group 10 mode active\n!\ninterface ethernet1/1/54\n channel-group 10 mode active\n description x\n!\ninterface port-channel10\n!\n");
        $m = LagMapper::map($parsed, [$this->port(1, 'ethernet1/1/53'), $this->port(2, 'ethernet1/1/54'), $this->port(9, 'port-channel10')]);

        $this->assertSame([9], $m['lag_ids']);
        $this->assertSame([9, 'port-channel10'], $m['members'][1]);
        $this->assertSame([9, 'port-channel10'], $m['members'][2]);
        $this->assertSame('x', $m['desc'][2]);
    }

    public function testNSeriesPoName(): void
    {
        $parsed = Parser::parse("interface Te1/0/1\nchannel-group 3 mode active\nexit\n");
        $m = LagMapper::map($parsed, [$this->port(1, 'Te1/0/1'), $this->port(7, 'Po3')]);

        $this->assertSame([7, 'Po3'], $m['members'][1]);
    }

    public function testLagMissingInLibreNmsIsSkipped(): void
    {
        $parsed = Parser::parse("interface Te1/0/1\nchannel-group 3 mode active\nexit\n");
        $m = LagMapper::map($parsed, [$this->port(1, 'Te1/0/1')]);

        $this->assertSame([], $m['members']);
    }
}
