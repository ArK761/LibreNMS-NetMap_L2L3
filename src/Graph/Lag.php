<?php

namespace ArK761\NetMapL2L3\Graph;

/** Recognises port-channel (LAG) interfaces. */
class Lag
{
    /** Interface types that never carry a cable. */
    public const VIRTUAL_TYPES = ['l2vlan', 'softwareLoopback', 'propVirtual', 'tunnel', 'other'];

    public static function isLag(?string $ifType, ?string $name): bool
    {
        if ($ifType === 'ieee8023adLag') {
            return true;
        }
        // names used by Dell (Po1, port-channel1), Cisco, Juniper (ae0), Linux/MikroTik (bond0), HP (Trk1), Aruba (lag1)
        return (bool) preg_match('/^(po\d|port-?channel|ae\d|bond\d|trk\d|lag\d|link-aggregation|bridge-aggregation)/i', (string) $name);
    }

    public static function isVirtual(?string $ifType): bool
    {
        return in_array($ifType, self::VIRTUAL_TYPES, true);
    }
}
