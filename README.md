# NetMapL2L3

Plugin for [LibreNMS](https://www.librenms.org/): dynamic **L2 map** (switches and firewalls) and
**L3 map** (IPv4 subnets and routers), only for devices selected in the plugin settings.

> Status: work in progress. Phase 1 = plugin skeleton (menu, settings, own database, web updates).

## Planned scope
- L2: links from Oxidized configs (Dell, MikroTik, ...) + LLDP/CDP (`links`), trunk/access, VLANs, port utilisation. No STP.
- L3: IPv4 only (`ipv4_addresses`, `ipv4_networks`), point-to-point /30 and /31 as a direct link. No OSPF, BGP, IPv6, VRF.
- Manual nodes, links and subnets for devices without config (e.g. Kerio firewall).
- Dynamic map, saved layout per user, export PNG / SVG / PDF (large formats) / JSON / draw.io.

## Installation (first time, on the LibreNMS server)
The package is not on Packagist, so Composer has to be told where it is. Put the repository into the **global**
Composer config of the `librenms` user (NOT into `composer.json`: LibreNMS resets that file every night and a missing
repository makes the nightly plugin reinstall fail for ALL plugins):
```bash
sudo -u librenms composer config -g repositories.netmap-l2l3 --json '{"type":"vcs","url":"https://github.com/ArK761/LibreNMS-NetMap_L2L3","no-api":true}'
```
Then:
```bash
cd /opt/librenms
sudo -u librenms ./lnms plugin:add ark761/netmap-l2l3 dev-main
```
Create the plugin database once (MariaDB admin):
```sql
CREATE DATABASE netmap_l2l3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON netmap_l2l3.* TO 'librenms'@'localhost';
```
```bash
sudo -u librenms ./lnms netmap:install
```
Then enable it in **Overview → Plugins → Plugin Admin**.

The plugin keeps its data in its own database (`netmap_l2l3`, same MariaDB server and user as LibreNMS by default;
override with `NETMAP_DB_*` in `.env`). The LibreNMS database is only read.

## Updates
Plugin menu → **Updates** → *Update* (administrator only). The plugin downloads the new version from
this repository with `lnms plugin:add`, updates its database and clears the view cache.

## License
GPL-3.0, see [LICENSE](LICENSE).
