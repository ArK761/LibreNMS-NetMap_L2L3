<?php

namespace ArK761\NetMapL2L3\Tests;

use ArK761\NetMapL2L3\Config\Parser;
use PHPUnit\Framework\TestCase;

class ParserTest extends TestCase
{
    public function testDellOs10(): void
    {
        $cfg = "hostname DC01_AGG01\n!\ninterface port-channel10\n description \"to dc2-sw-agg-01\"\n no shutdown\n!\n"
            ."interface ethernet1/1/53\n description \"to dc2-sw-agg-01\"\n channel-group 10 mode active\n no shutdown\n!\n"
            ."interface ethernet1/1/54\n channel-group 10 mode active\n!\ninterface ethernet1/1/1\n description server1\n!\n";
        $p = Parser::parse($cfg);

        $this->assertSame(['ethernet1/1/53', 'ethernet1/1/54'], $p['lags'][10]['members']);
        $this->assertSame('to dc2-sw-agg-01', $p['lags'][10]['description']);
        $this->assertSame(['po10', 'port-channel10', 'portchannel10'], $p['lags'][10]['names']);
        $this->assertSame('server1', $p['desc']['ethernet1/1/1']);
    }

    public function testDellNSeriesWithoutIndentation(): void
    {
        $cfg = "interface Te1/0/1\ndescription \"uplink core\"\nchannel-group 1 mode active\nexit\n"
            ."interface Te1/0/2\nchannel-group 1 mode active\nexit\ninterface port-channel 1\ndescription \"uplink core\"\nexit\n"
            ."interface Gi1/0/5\ndescription pc5\nexit\n";
        $p = Parser::parse($cfg);

        $this->assertSame(['te1/0/1', 'te1/0/2'], $p['lags'][1]['members']);
        $this->assertSame('pc5', $p['desc']['gi1/0/5']);
    }

    public function testDescriptionOutsideInterfaceIsIgnored(): void
    {
        $p = Parser::parse("snmp-server location x\ndescription not a port\ninterface Gi1/0/1\ndescription ok\nexit\n");

        $this->assertSame(['gi1/0/1' => 'ok'], $p['desc']);
    }

    public function testMikrotikBondingAndComments(): void
    {
        $cfg = "# software id = X\n/interface ethernet\nset [ find default-name=sfp-sfpplus1 ] comment=\"to CoreSW_02\"\n"
            ."set [ find default-name=sfp-sfpplus2 ] comment=\"to CoreSW_02\"\n/interface bonding\n"
            ."add mode=802.3ad name=bond1 slaves=sfp-sfpplus1,\\\n    sfp-sfpplus2 comment=\"LAG core\"\n/interface bridge port\nadd bridge=bridge1 interface=bond1\n";
        $p = Parser::parse($cfg);

        $this->assertSame('routeros', $p['vendor']);
        $this->assertSame(['sfp-sfpplus1', 'sfp-sfpplus2'], $p['lags']['bond1']['members']);
        $this->assertSame('LAG core', $p['lags']['bond1']['description']);
        $this->assertSame('to CoreSW_02', $p['desc']['sfp-sfpplus1']);
    }

    public function testNormalisation(): void
    {
        $this->assertSame('port-channel10', Parser::norm('Port-channel 10'));
    }
}
