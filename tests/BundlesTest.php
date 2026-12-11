<?php

namespace ArK761\NetMapL2L3\Tests;

use ArK761\NetMapL2L3\Graph\Bundles;
use PHPUnit\Framework\TestCase;

class BundlesTest extends TestCase
{
    public function testCleanKeepsAValidBundle(): void
    {
        $out = Bundles::clean([[
            'id' => 'b1', 'name' => '  Po5  ', 'a' => ['d:1', 'd:2'], 'b' => ['d:3', 'd:4'],
            'members' => ['e:abc', 'e:m7', 'e:abc'], 'color' => '#7A5CC7', 'open' => 1,
        ]]);
        $this->assertCount(1, $out);
        $this->assertSame('Po5', $out[0]['name']);
        $this->assertSame(['e:abc', 'e:m7'], $out[0]['members']);
        $this->assertSame('#7a5cc7', $out[0]['color']);
        $this->assertTrue($out[0]['open']);
    }

    public function testCleanDropsJunk(): void
    {
        $out = Bundles::clean([
            ['id' => 'b1', 'a' => ['d:1'], 'b' => ['d:1']],            // the same device on both sides
            ['id' => 'x', 'a' => ['d:1'], 'b' => ['d:2']],             // bad id
            ['id' => 'b2', 'a' => [], 'b' => ['d:2']],                 // empty side
            ['id' => 'b3', 'a' => ['d:1'], 'b' => ['d:2'], 'members' => ['e:1', '<x>']],
            ['id' => 'b4', 'a' => ['d:1'], 'b' => ['d:2'], 'members' => ['e:1', 'e:2']],   // e:1 is already in b3
            'junk',
        ]);
        $this->assertCount(2, $out);
        $this->assertSame(['e:1'], $out[0]['members']);
        $this->assertSame(['e:2'], $out[1]['members']);
    }
}
