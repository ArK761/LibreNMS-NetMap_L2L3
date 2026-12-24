# NetMapL2L3

Plugin for [LibreNMS](https://www.librenms.org/): dynamic **L2 map** (switches and firewalls) and
**L3 map** (IPv4 subnets and routers), only for devices selected in the plugin settings.

> Status: work in progress. Phase 1 = plugin skeleton (menu, settings, own database, web updates).

## Planned scope
- L2: links from Oxidized configs (Dell, MikroTik, ...) + LLDP/CDP (`links`), trunk/access, VLANs, port utilisation. No STP.
- L3: IPv4 only (`ipv4_addresses`, `ipv4_networks`), point-to-point /30 and /31 as a direct link. No OSPF, BGP, IPv6, VRF.
- Manual nodes, links and subnets for devices without config (e.g. Kerio firewall).
- Dynamic map, saved layout per user (a new user starts from the newest layout of a colleague), export PNG / SVG / PDF (large formats) / JSON / draw.io.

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

## Working with the map

- **Select**: click, Ctrl+click, or hold the right mouse button (or Shift) and drag a rectangle.
- **Align / distribute** the selected devices; a group is one block (moved as a whole, its inside stays). Optional grid snapping.
- **Add object** (admins): own objects that are not in LibreNMS - cloud, internet line, firewall, router, server, switch, WiFi AP, server infrastructure, PC,
  laptop, IP phone, printer, camera, storage/NAS, database, UPS, building/site, load balancer, VPN/tunnel, users, other;
  links to them need no port. Click one: name, shape, width, height, colour; or drag the small square at its bottom-right corner
  to resize it (Shift keeps the proportions). The name is centred under the icon. Double click edits, Delete removes it with its links.
- **Right click on an empty place** (admins): *Add device here* / *Add object here* - it appears exactly there.
- **Devices one under another**: their links are drawn as straight vertical lines, starting at the left edge, every next link a bit more to the right (only a link set to arc or elbow keeps that shape). Click a line to select it, drag it with the mouse to move it left or right (saved, Undo works).
- **Name**: *below* the front panel or *in header* (next to the model; only the name when Model is off).
- **Undo** (Ctrl+Z): moves, align, groups and link look. There is no layout reset button any more.
- **Add device** / **Remove from map** (admins): devices are added or removed right in the map (same as in Settings).
  A new device (also one without an Oxidized config) is placed in the middle of the view on a free spot - never under another one - and selected.
- **Group** (two or more devices): they are stacked one under another, aligned left, framed and move together. **Alt + drag** moves one device inside its group (order, distance). **Ungroup** splits them. **Take out of group** removes only the selected devices (Ctrl+click) from their group. To add a device to a group: select the group + the device (Ctrl+click) and press **Group**.
- **Add link** (admins, exactly two devices selected): a plain link (one port on each side, e.g. SFP 10G) or a port-channel
  (name + member ports on each side, speed of one member). A manual link replaces the automatic one between the same ports / port-channel.
- **L3 data tab** (configured by the administrator inside the tab, off by default; visible to admins and editors only): for the chosen device types / groups (e.g. firewalls) it shows interfaces with IPv4 addresses and VLANs, gateways and static routes read from the Oxidized config, with a PDF export.
- **Link panel** (click a link): a wide panel above the map (same style as the port-channel panel) shows the ports of both ends with their descriptions, speed and state; for manual links the ports are chosen there ("Nájsť port podľa popisu" picks the port whose description names the other device) and saved.
- **Link look** (click a link): shape (straight, arc, elbow horizontal/vertical), bend (slider or drag the handle in the middle of the link),
  width, colour, solid/dashed/dotted, arrows, own label or no label. Saved per user. Several links between the same devices are spread into arcs automatically.
- **Delete** key: removes a selected manual link, hides a selected automatic link (show again with *Show hidden links*),
  removes selected "?" points (un-ticks the port) or takes selected devices off the map.
- Double click a link opens its port in LibreNMS, double click a device opens the device.
- Front panels are drawn from the device config (Oxidized) or, for MikroTik, from the model name (e.g. CRS326-24S+2Q+);
  green ports are UP in LibreNMS.

### Port-channel (bundle of links)

Select two blocks (two devices, two groups or two locations; Ctrl+click to add) and press **Port-channel**. Give it a name, choose the physical links between the two sides that belong to it (add missing ones first with *Add link*). The map then shows one thick line `name ×N · speed` between the two sides; tick *also show the single links* to see the members. Click the line to edit or delete it. Deleting a port-channel keeps the physical links.

## Who sees and edits the map

There is ONE shared map: all editors work on the same layout and see each other's changes (the screen refreshes itself every ~20 s). In *Settings* the administrator ticks **editors** (may edit, admins always may) and **viewers** (only look). Whoever is on neither list and is no administrator has no access to the map. The lists also decide which devices a user sees, regardless of their LibreNMS device permissions. Viewers can read ports and port descriptions only of the devices on the map and see neither the L3 data tab, the user lists nor the update logs.

## Locations

Button **Locations** on the map (every user has own locations, like groups and the link look):

- **4 levels: Site › Building › Floor › Server room** (e.g. *Rastislavova › Monoblok01 › 1st floor › DC01*).
- **New**: four fields - fill what you need (e.g. only Site, or Site + Building + Server room); existing names on the same
  path are reused, *put the selected into it* puts the selected devices into the last filled level; the Site stays filled
  for the next entry. **Put into location / Take out of location** for the selected
  devices; a group always goes whole. A device is in one location only (the most specific one).
- On the map every location is a coloured frame with its name (outer levels bigger). **Drag the top band** of the frame (the whole width, not only the name) = move everything
  in the location. **Double click the name** = collapse it.
- **Show locations** (checkbox): off = a clean map without frames (everything open). **Highlight links between locations**: links between two different sites (top level) are orange and thicker.
- **Right click on a device** → *Put into location: …* (the whole group / all selected go together), *New location…*, *Take out of location*.
- **Collapsed** location = one building icon "Name (N)"; links to the rest of the map are merged into one line
  **"N links"** with the summed speed. Double click the building = open it; dragging it moves its devices along.
- **Locations: show…**: *Collapse all* (overview with the number of links between the locations), *Open all*,
  *Only: <location>* (that one open, all others collapsed, zoomed to it).
- **Proposal from LibreNMS**: the *Location* field of every device (devices.location_id -> locations.location) creates
  top-level locations, only for devices that are not in a location yet.
- Name, parent, colour and collapsed state can be changed in the list; deleting a location keeps the devices
  (they go to the parent location). Undo (Ctrl+Z) works. The export includes the location frames (JSON: `locations`).

## Export

Button **Export** on the map (every user who can see the map). It exports the whole map, not only the view, with the layout,
link look (shape, colour, width, dashes, arrows, labels), vertical links, groups and own objects. **Selected only** exports
just the selected devices and the links between them.

- **PNG** - picture, resolution 1x-4x.
- **SVG** - vector picture (front panels are vectors too).
- **PDF** - vector, A4 / A3 / A2 / A1 / A0 or a custom size in mm, landscape / portrait / by the map. Slovak letters work
  (embedded Liberation Sans font).
- **JSON** - devices (id, name, position, size), links (ports, speed, kind, look), groups.
- **draw.io** - open it in diagrams.net / draw.io and keep editing; devices are vector pictures, links keep shape, colour,
  width, arrows and labels.

Everything runs in the browser from local files (no CDN): jsPDF and svg2pdf.js (MIT), Liberation Sans (SIL OFL 1.1),
licences in `resources/assets/`.

## Updates
Plugin menu → **Updates** → *Update* (administrator only). The plugin downloads the new version from
this repository with `lnms plugin:add`, updates its database and clears the view cache.

## License
GPL-3.0, see [LICENSE](LICENSE).

### Backups tab
The "Zálohy" tab (editors/admins) lists every saved state of the shared map (the newest 300), shows its configuration and the difference to the current map, downloads it as JSON, restores it, and makes a manual backup with a note. A backup holds the manual links and own objects too; every change of them is backed up first. Location frames can be enlarged or shrunk: hold the right mouse button on the frame (name band or border) and turn the wheel.

### AGG (uplink) ports
Click a cable and tick "AGG port" for the switch end that leads towards the rest of the network. "Čo padne, ak vypadne…" (cable panel and device panel) then selects every device that is cut off.
