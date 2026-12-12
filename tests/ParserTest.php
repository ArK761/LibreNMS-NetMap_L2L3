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

    public function testDellVltDiscoveryInterfaceBuildsPortChannel1000(): void
    {
        $cfg = "vlt-domain 1\n backup destination 172.20.254.8\n discovery-interface ethernet1/1/49-1/1/52\n peer-routing\n vlt-mac 10:10:00:00:99:99\n!\ninterface ethernet1/1/1\n no shutdown\n!\n";
        $p = Parser::parse($cfg);
        $this->assertSame(['ethernet1/1/49', 'ethernet1/1/50', 'ethernet1/1/51', 'ethernet1/1/52'], $p['lags'][1000]['members']);
        $this->assertSame(['po1000', 'port-channel1000', 'portchannel1000'], $p['lags'][1000]['names']);
        $q = Parser::parse("vlt-domain 1\n discovery-interface ethernet 1/1/49,ethernet1/1/51\n!\n");
        $this->assertSame(['ethernet1/1/49', 'ethernet1/1/51'], $q['lags'][1000]['members']);
    }

    public function testPfsenseLaggsFromConfigXml(): void
    {
        $cfg = "<pfsense>\n\t<laggs>\n\t\t<lagg>\n\t\t\t<members>ix0,ix1</members>\n\t\t\t<descr></descr>\n\t\t\t<laggif>lagg0</laggif>\n\t\t\t<proto>lacp</proto>\n\t\t</lagg>\n\t</laggs>\n</pfsense>";
        $p = Parser::parse($cfg);
        $this->assertSame(['ix0', 'ix1'], $p['lags']['lagg0']['members']);
        $this->assertSame(['lagg0'], $p['lags']['lagg0']['names']);
    }

    public function testPfsenseWanInterface(): void
    {
        $cfg = "<pfsense><interfaces><wan><enable></enable><if>igb0</if><descr>WAN_SANET</descr></wan><lan><if>igb1</if></lan></interfaces></pfsense>";
        $this->assertSame(['igb0'], Parser::parse($cfg)['wan']);
        $this->assertSame(['igb0.100'], Parser::parse(str_replace('igb0<', 'igb0.100<', $cfg))['wan']);
    }
}
