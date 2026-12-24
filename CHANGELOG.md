# Changelog

## 0.0.1
- Plugin skeleton: menu, settings, own database, manual nodes/links/subnets and layout tables, web updates.

## 0.0.2
- Fix "Missing view": views and translations are registered even when the plugin is not enabled yet.

## 0.0.3
- L2 map (phase 2a): device selection in Settings, dynamic vis-network map (local library, no CDN) with links from CDP/LLDP, port load colours, up/down colours, grey nodes for neighbours outside the selection, per-user saved layout, JSON API with server cache, permissions respected.
- Unit tests for the graph builder (tests/L2BuilderTest.php).
- Settings: show_vlan (VLAN layer, can be switched off on the map).

## 0.0.4
- Settings: device filter searches name, hostname and IP (all words must match); select/unselect all found devices; shift+click selects a range.

## 0.0.5
- Map readability: horizontal short edge labels (speed only, port names switchable), abbreviated port names, truncated node names, switch to hide neighbours outside the selection, wider spacing.

## 0.0.6
- Neighbours outside the selection are hidden by default (switch on the map); LLDP junk names ("Not Advertised", bare MAC) are not drawn.

## 0.0.7
- Map no longer jitters: physics is off, fixed starting layout (selected devices on a circle, others outside), "Auto layout" button for a one-time arrangement.

## 0.1.0
- Port picker in Settings: per selected device the number of ports / port-channels, tick what the map draws (all / none / only up / only with description / default, filter).
- A ticked port-channel is ONE thick link (members collapsed, "Po1 x2"); ports without a neighbour are drawn as "?".
- Port-channel membership read from the LibreNMS interface stack table.

## 0.1.1
- Web update no longer fails on the GitHub API rate limit (Composer fell back to SSH): the update sets the repository to "no-api" (plain git clone over https) before installing.
- Update notes hide git trailers.

## 0.2.0
- Click a switch on the map: side panel with its ports and port-channels, tick and "Apply to map" (also in Settings). Double click opens the device.
- Layout is saved automatically after moving a node.
- Wider port-channel recognition (type or name: Po, port-channel, ae, bond, Trk, lag) and a diagnostics line in the picker (interface types, ifStack rows) to see what LibreNMS knows.

## 0.3.0
- Phase 2b: device configs from Oxidized (oxidized.url of LibreNMS) are parsed (Dell OS10 / N-series, Cisco-like, MikroTik RouterOS): port-channels with members and port descriptions. They fill in what the LibreNMS interface stack table does not give. Diagnostics line shows the Oxidized result.

## 0.3.1
- Recognised port-channels are collapsed into one link automatically, also before any port selection was saved.

## 0.3.2
- Map toolbar: list "Ports of device..." opens the side panel with ports and port-channels (no need to know that a click on a switch does it); hint text above the map.

## 0.3.3
- Fix: ports_stack column names are detected (high_port_id/low_port_id, port_id_high/port_id_low or ifIndex based) instead of assumed; a failure there no longer breaks the port panel.

## 0.3.4
- Configs are fetched with the LibreNMS Oxidized client (App\\ApiClients\\Oxidized: findNode + getNodeConfig), exactly like the device Config tab. Plain HTTP stays as a fallback.
- Verified against the LibreNMS source: ports_stack (high_port_id/low_port_id), links, ports, Device::hasAccess.

## 0.3.5
- The update no longer runs route:cache (it froze the route list of all plugins); it clears the route cache instead.

## 0.3.6
- The update no longer writes the repository into composer.json (LibreNMS resets it every night). The repository belongs into the global Composer config, see README.

## 0.4.0
- Diagnostics panel on the map: what the map is built from (links rows, ifStack, Oxidized per device, port selection, every link with its source, what was not drawn) with a Copy button.
- Select several nodes (Ctrl+click or Shift+drag a rectangle), align horizontally / vertically, space evenly, snap to grid.

## 0.4.1
- Fix: Diagnostics showed "(no data yet)" because the cached graph came from an older version. The cache key now contains the plugin version and the panel loads a fresh graph when needed.

## 0.4.2
- Fix: align no longer stacks nodes on one spot (keeps order, enforces minimum spacing).
- Fix: restored auto-save of layout after dragging and snap-to-grid (accidentally removed in 0.4.1).
- Rectangle selection with the right mouse button held (Shift+left still works).

## 0.4.3
- Fix: the same port-channel drawn twice when one end reported only some members (now one link per pair of port-channels, members merged; far end named by its port-channel).
- Fix: port-channel speed = members x member speed (200G was shown as 100G).

## 0.5.0
- Switches are drawn as a front panel (model name + real physical ports from LibreNMS: two rows, SFP/QSFP bigger, LED = link state) instead of a plain box.

## 0.5.1
- Fix: front panels did not appear - newer LibreNMS casts ports.ifOperStatus to an enum and converting it to string threw, so the whole graph failed to load. Raw column values are read now and a failing panel can no longer break the map.
- Diagnostics lists the front panel (physical ports, model) per device.

## 0.5.2
- Switches are always drawn as a front panel: a port list is taken more leniently from LibreNMS, and a generic 24+4 panel is used when none is known.
- "?" points can be selected (also with the right-mouse rectangle) and removed with the "Remove ?" button or the Delete key (the port is un-ticked).

## 0.5.3
- Front panel: ports that a vendor reports as ifType "other" are kept when their name looks like a front-panel port; Diagnostics shows port rows read and ifTypes per device.

## 0.5.4
- Front panel ports are read with a plain query (no model casts); Diagnostics shows the error if reading fails.

## 0.5.5
- Front panel is drawn from the ports in the device config (Oxidized): every physical port, enabled ones lit, uplink class from the model (e.g. S5248: 48 + uplinks). LibreNMS ports remain the fallback.

## 0.6.0
- Map editor: add links by hand between two devices (plain link or port-channel with member ports), edit and delete them;
  a manual link replaces the automatic one between the same ports / port-channel.
- Look of every link per user: straight, arc (drag the handle) or elbow line, width, colour, dashes, arrows, label; hide automatic links.
- Several links between the same two devices are spread into arcs automatically.
- Add devices to the map and remove them right in the map; group devices (stacked, aligned left, they move together).
- Front panel: only ports that are UP in LibreNMS are green; MikroTik ports from the model name (CRS326-24S+2Q+ ...);
  the Dell model rule no longer matches MikroTik names.
- Fixed the Diagnostics lines of the front panel (port rows / errors were not shown).
- Align keeps wide front panels apart.
- Single click on a link selects it (look panel), double click opens the port in LibreNMS.

## 0.6.1
- Ctrl+click (and Shift) picks single devices also inside a group, so a link can be added between grouped switches.
- The device name is in the header of the front panel, left aligned; the model is on the right.
- Port LEDs: second way of reading the link state from LibreNMS; MikroTik combo ports (CRS312-4C+8XG).

## 0.6.2
- The switch name is under the front panel, left aligned; the model is in the header and can be switched off ("Model" in the top bar).
- Add link dialog: every port shows its description (LibreNMS ifAlias, else the config) and a green dot when it is UP.

## 0.6.3
- Link look: "Flip" button puts an arc on the other side.

## 0.6.4
- Groups: Alt + drag moves one device inside its group (change order and distance); the frame follows.

## 0.7.0
- Own objects that are not in LibreNMS: cloud, internet line, firewall, router, server, switch, other (icon + name).
  Links to them need no port (cloud <-> switch, cloud <-> internet). Double click edits, Delete removes the object with its links.
- Undo button (and Ctrl+Z) for moves, align, groups and link look.
- The "Reset layout" button is removed (it deleted the layout without asking). The server keeps a backup if a reset is done.

## 0.7.1
- Object look panel (click an own object): name, type/shape, width and height (independently, e.g. a wide cloud), colour; live and saved automatically.

## 0.7.2
- Align / distribute work with groups: every group is one block, it moves as a whole and its inside stays as it is.

## 0.7.3
- Fix: a newly added device could land under another switch or outside the view and looked missing. New devices/objects go to a free spot in the middle of the view (or where you right-clicked), get selected and the layout is saved.
- Right click on an empty place in the map: "Add device here" / "Add object here".
- Objects: resize by dragging the corner handle (Shift = keep proportions), name centred under the icon (font grows with the icon), sliders up to 1000 x 800.
- 13 new object icons: WiFi AP, PC, laptop, IP phone, printer, camera, storage/NAS, database, UPS, building/site, load balancer, VPN/tunnel, users.
- Fix: front panel query failed on LibreNMS without the ports.ifHighSpeed column (diagnostics showed "Unknown column 'ifHighSpeed'"); ifSpeed is used.

## 0.7.4
- Fix: a device hidden under another one (old saved position) is moved to a free spot automatically on every load, the layout is saved.
- A just added device ignores an old saved position and also moves when it was a grey neighbour before.
- Firewalls with known ports get a front panel (red header) like switches, so they are easy to see.

## 0.7.5
- Links between devices standing one under another are straight vertical lines, several links side by side from left to right; clickable.
- "Name: below / in header" on the map: the switch name in the dark header next to the model (only the name when Model is off).

## 0.7.6
- Vertical links also for links with their own look (colour, label, width) and shape "straight"; only an explicit arc or elbow keeps its shape.

## 0.7.7
- Vertical links start at the left edge and go one next to another to the right.

## 0.7.8
- Vertical links can be dragged left / right with the mouse (cursor changes over the line); the place is saved per user, Undo works.

## 0.8.0
- Export of the map: PNG (1x-4x), SVG, vector PDF (A4-A0 or custom mm, orientation), JSON and draw.io. The whole map with layout,
  link look, vertical links, groups and own objects; option "selected only". Local libraries only: jsPDF + svg2pdf.js (MIT),
  Liberation Sans font (OFL) so Slovak letters work in the PDF.

## 0.9.0
- Locations: up to 3 levels (site › building › place), coloured frames with names, drag a location by its name,
  collapse (one building icon, links to other locations merged into "N links" with summed speed), "Collapse all",
  "Open all", "Only: <location>", proposal from the LibreNMS Location field, undo; per user. Export draws the frames
  (SVG/PNG/PDF/draw.io) and writes them to JSON.
- "Fit" also fits the frames of locations and groups (names above the devices stay visible).
- Unit tests for the location data (tests/LocationsTest.php).

## 0.9.1
- Locations have 4 levels: Site › Building › Floor › Server room; "New" has a field for every level (existing names are reused),
  the list shows the level of every location.

## 0.9.2
- Button "Take out of group": removes only the selected devices from their group (the others stay together).

## 0.9.3
- New object type "Server infrastructure" (rack with servers and a gear icon); can be resized and coloured like the others.

## 0.9.4
- Right click on a device: menu "Put into location: <path>", "New location...", "Take out of location".

## 0.9.5
- Checkbox "Show locations" (off = clean map without frames, collapsed locations open) and "Highlight links between locations" (links between different top level locations orange and thicker). Both remembered in the browser.

## 0.9.6
- A location is moved by dragging its whole top band (before only the small name tag).

## 0.10.0
- Port-channel (logical bundle): select two blocks (two devices, two groups or two locations), button "Port-channel", name it, tick the existing physical links that belong to it. Drawn as one thick labelled line (name ×links · summed speed) between the two sides; the member links are hidden unless "also show the single links" is ticked. Click the line to edit or delete it. Works with undo, is saved per user and is included in the exports.
- Align / distribute now also works on whole locations (all devices of a location selected = one block).
- Fix: links hidden by a location/bundle no longer reappear after the vertical-link refresh.

## 0.10.1
- Link panel: new select "Port-channel" shows which port-channel the physical link belongs to and lets you move it into another one or out of it.

## 0.10.2
- Link panel: button "This is a port-channel" turns an existing (e.g. manual 200G) link into a logical port-channel; the link is replaced by the bundle line and physical links can then be added to it. Deleting the port-channel restores the original link.

## 0.10.3
- A port-channel line can be dragged (left/right/up/down) within the two blocks; a click without moving opens its panel.

## 0.10.4
- Manual link: ports are optional on both sides (a link to a server / firewall without a known port can be saved).

## 0.10.5
- Port-channel panel: add a new physical cable (ports on both sides, speed) straight from the panel - it is created as a manual link and put into the port-channel; works for groups too (choose the device on each side).
- Port-channel line can be curved (slider "Curve"); drawn curved in the exports too.

## 0.10.6
- Port-channel panel: the port fields suggest the real port names of the chosen device.
- A port that already has a cable cannot get a second one (checked in the panel and on the server for manual links).

## 0.10.7
- Port-channel panel: "Edit" next to every manual physical link (change ports, speed, note) without leaving the panel; the list refreshes after saving.

## 0.10.8
- Port-channel label shows the arithmetic: "PortChannel 2×10G = 20G" (same member speeds), otherwise "×N = sum".

## 0.10.9
- Grouped devices keep their LEFT edges aligned automatically (after loading and after changing model / name position / ports) - no need to ungroup and group again. Alt+drag still moves one device inside a group until the next reload.

## 0.10.10
- Manual link without a speed takes it from the LibreNMS ports (smaller side of a cable, sum of the member ports of a port-channel); the port-channel then shows the summed speed automatically.
- New cable in the port-channel panel: the speed field fills itself from the chosen ports.
- Ports that already have a cable are no longer suggested for a new cable.

## 0.10.11
- Port-channel panel: "Delete" next to every manual cable (removes the cable itself and takes it out of the port-channel).

## 0.10.12
- Port-channel panel: "tick all", "untick all" and "delete all ticked cables" for emptying a port-channel at once.

## 0.10.13
- Port-channel panel: automatic links (from LibreNMS LLDP/CDP) are labelled "automatic · protocol" with a tooltip, so it is clear where each row comes from.

## 0.10.14
- Port-channel panel: "delete all ticked" now also gets rid of automatic links - they come from LibreNMS and cannot be deleted, so they are hidden (and never offered again); each automatic row has its own "Hide". Show them again with "Show hidden links".

## 0.11.0
- Port-channel panel saves every change by itself (no Save button); the port-channel is created as soon as you press "Port-channel" and its links are pre-ticked. Deleting asks once.
- Fix: an endless redraw loop when a port-channel member link was hidden (the page got slow). Hidden links stay hidden after the vertical-link refresh.

## 0.11.1
- Dragging a device into a location frame asks "Add ... to the location?"; dragging a member far out asks "Take ... out?". "No" puts the device back where it was.
- A location cannot be dragged over another location or over a device that is not in it (it stops at the obstacle, slides along it), so nothing is absorbed by accident.

## 0.11.2
- (replaced in 0.11.3) short port names.

## 0.11.3
- No shortened port names: the speed is read from the exact LibreNMS port name. Port fields (new cable and link dialog) search the real LibreNMS ports by name AND description (ifAlias); a single hit fills in the exact port name.

## 0.11.4
- Fix: port speeds from LibreNMS were never read (a method that only exists on models was called on plain database rows), so the speed field stayed empty and manual links showed no speed.

## 0.11.5
- Manual links show and store the exact LibreNMS port names (a hand-typed "e1/1/53" / "1/1/53" becomes ethernet1/1/53 when exactly one port matches); the duplicate-port check works on those names; a port used by more than one cable is flagged in the port-channel panel.

## 0.11.6
- Deleting a manual link (panel, port-channel list, delete-all) removes it from the map and the list at once, no refresh needed.

## 0.11.7
- A cable added from the port-channel panel (and a link edited in the dialog) shows up in the list and on the map as soon as the map has reloaded - no fixed delay, no manual refresh.

## 0.12.0
- A user who has never arranged the map starts from the newest arrangement (positions, groups, locations, port-channels) saved by a colleague instead of a tiny automatic circle. The first change they make is saved as their own layout.

## 0.13.0
- One shared map for everybody (one layout, groups, locations, port-channels). Settings: editors (may edit, admins always) and viewers (only look). Not on a list = no access. The lists decide which devices a user sees, regardless of LibreNMS device permissions.
- Editors see changes of other editors by themselves (checked every 20 s, not while dragging).
- Viewers get a read-only map (no dragging, no editing buttons).

## 0.13.1
- Fix: the shared map could start without locations / port-channels / groups (a colleague opening it first created an empty shared layout). The shared layout is now repaired from the fullest personal layout, so everybody gets the same map.

## 0.13.2
- FIX (0.13.0 / 0.13.1 broke the map for everybody): the read-only mode was switched on before the permission was known, so nodes could not be dragged and the editing toolbar was hidden for admins too. Now it is only applied to real viewers.
- Backups: every change of the shared map is kept (newest 300), button "Backups" lists them and the old personal layouts; any state can be put back. A bundle of locations / port-channels lost by a bad save can be restored from there.

## 0.13.3
- Devices of one location (like units in a rack) are drawn with the same width (the widest one).
- Dragging a device out of the other devices of its location asks "remove from the location?" on release, even while it is still inside the frame (no 60 px tolerance any more).

## 0.14.0
- New tab "Zálohy" (editors only): every saved state of the map with time, author and counts; show the configuration (JSON), the difference to the current map, download as JSON, restore, and "Zálohovať teraz" with a note (new column via migration).
- The location frame can be enlarged: drag its left / right / bottom edge (never over another location or a foreign device; the parent grows with it).

## 0.14.1
- The "Zálohy" button is gone from the map toolbar; "Zálohy" is the 4th tab (after Nastavenia).

## 0.14.2
- Location frames: visible white grips (squares) on the left, right and bottom edge and at the bottom corners; the hit zone is about 28 px on screen at any zoom, so they are easy to grab.

## 0.14.3
- Location frames: the grips are gone. Hold the right mouse button on the frame (its name band or border) and turn the mouse wheel: the frame grows / shrinks evenly on all sides (never over another location or a foreign device).

## 0.14.4
- Dragging a device inside its location no longer asks "remove from the location?": the question comes only when the device ends outside the frame drawn around the other devices (frame padding and enlarging are counted).

## 0.14.5
- Location frames keep their size: moving a device inside a location no longer stretches the frame (the size is saved with the map). Dragging a device out of the frame asks "remove from the location?"; moving a location moves its frame; the right button + wheel changes the saved size.

## 0.14.6
- Diagnostics: new LOCATIONS section (path, frame size, devices, devices without a location) and every link shows the locations of both ends ("same location" or "A -> B").

## 0.14.7
- Locations dialog: a location with two or more sub-locations has a "split" button; every sub-location becomes a top-level location with its own frame (named after the former parent).

## 0.14.8
- All devices from LibreNMS are drawn with the same width (the widest one), not only those of one location; own objects keep their size.

## 0.14.9
- Manual cables without a port are flagged: a warning in the port-channel panel and a new diagnostics section "MANUAL LINKS WITHOUT A PORT" so they can be completed.

## 0.15.0
- AGG (uplink) port of a switch: in the cable panel tick "AGG port of <switch>" (one per switch, saved with the map, shown as an orange "AGG" tag). "What fails if this link / device fails" selects everything cut off behind it (devices whose uplink leads into the failed one, recursively).

## 0.15.1
- Port-channel panel: every device of the bundle has a field for its logical port-channel interface (the "port" the switch itself shows, where VLANs and IPs live). Filled automatically from automatic port-channel links, otherwise chosen from the LAG ports of the device (LibreNMS / Oxidized).

## 0.15.2
- Port-channel panel checks (never blocks) whether the cables are members of the typed port-channel, from the LibreNMS interface stack and the Oxidized config. A name LibreNMS/the config does not know (pfSense lagg0, ...) is accepted and marked as "could not be checked". Port names are compared tolerantly (e1/1/53 = ethernet1/1/53).

## 0.15.3
- Dell OS10: the VLT interconnect (VLTi) is read from "vlt-domain / discovery-interface" as port-channel1000 with those ports as members (the config has no channel-group lines for it), so the membership check and the automatic port-channel detection know it.

## 0.15.4
- Diagnostics: new section "PORT-CHANNELS / BUNDLES" listing every bundle (sides, cables, speed), the port-channel interface chosen per device with the membership check result, and each member cable (ports, speed, source) - as copyable text.

## 0.15.5
- A bundle device without a chosen port-channel gets it automatically when exactly one port-channel of that device (LibreNMS ifStack / Oxidized config) contains all the bundle cables on it. Runs when the bundle panel or the diagnostics is opened; the result is saved. Manual choice always wins.

## 0.15.6
- Selection shows the BLOCKS: a group counts as one block. The toolbar line lists them ("blocks: 2 ([A + B] | C)"), every block gets a numbered dashed orange frame and the Port-channel button turns blue when exactly two blocks are selected.

## 0.15.7
- Groups: a click on a device selects just that device, even inside a group. A click on the empty space of the group frame (between / around the devices) selects the whole group and dragging it there moves the whole group.

## 0.15.8
- One device picked inside a group is a block of its own (no frame around the whole group, no group counted); the group is one block only when all of it is selected.

## 0.15.9
- The toolbar shows exactly what is selected (every block with the names of its devices) and has a button "Odznačiť" that clears the selection.

## 0.15.10
- Ctrl + click on the frame of a group ADDS the whole group to the selection (a selected device no longer disappears); a plain click selects only the group.

## 0.15.11
- "Pridať linku" works with a group + a switch selected (2 blocks): opens the link dialog for EVERY device of the group, one after another (cancel stops the rest).

## 0.15.13
- Fix: a vertical link between two switches of a group (or inside a location) can be clicked, edited, bent and dragged sideways again; the click no longer selects the group / location instead.

## 0.15.14
- pfSense: port-channels (`<laggs>`: laggif lagg0, members ix0,ix1) are read from the Oxidized config.xml; the port-channel field of a bundle offers them (config lags are listed next to those known to LibreNMS) and checks the member cables.

## 0.15.15
- Port-channel line: option "končiť v strede hrany" (end in the middle of the side of each device / group box facing the other end). Off by default.

## 0.15.16
- Fix: the "končiť v strede hrany" option of a port-channel is saved (was lost after refresh).

## 0.15.17
- Port-channel with "končiť v strede hrany": a small rectangle per end, click an edge (turns green) to choose which edge the line ends in; click again = automatic.

## 0.16.0
- Click on a link opens a wide panel above the map (like the port-channel panel) instead of the small side window: ports of both ends with description / speed / state, port chosen there for manual links (auto-find by the description that names the other device), look options moved into it.

## 0.16.1
- Link type (link panel): internal / external (WAN, Internet from a provider) / hybrid (WAN carried in a VLAN tag). Shown as "WAN" / "WAN · VLAN" in the link label, saved with the link look, listed in the diagnostics (LINK TYPES). Basis for the L3 map (what stops when the WAN fails).

## 0.16.2
- Link panel: superior / subordinate end of a link (arrow between the two port rows swaps it; "auto" returns to the default taken from the AGG uplink port). Saved with the link look and listed in the diagnostics (HIERARCHY).

## 0.16.3
- Link panel: the superior switch is always the upper row, the subordinate one the lower row; the arrow swaps them. "AGG" checkbox is above the ports (the lower switch port becomes its uplink: if the upper one fails, the lower one fails too); the old AGG checkboxes below are gone.

## 0.16.4
- pfSense: the WAN interface is read from config.xml (`<interfaces><wan><if>`); the link panel offers to mark the link at that port as external (or hybrid when the WAN runs in a VLAN, e.g. igb0.100).
- "Čo padne, ak vypadne tento spoj" on an external / hybrid link now says which device loses the WAN connection (was: "nothing is cut off"). Which networks lose the Internet is for the L3 map, which is NOT part of the L2 map.

## 0.17.0
- New tab "L3 údaje" (off by default; Settings -> "L3 data of devices"): lists only the devices of the chosen LibreNMS device types / device groups (e.g. `firewall`); click a device = interfaces with IPv4 addresses, VLANs, gateways and static routes read from its Oxidized config (pfSense config.xml, MikroTik export, Dell OS10 / Cisco-like CLI), with a PDF download. IPv4 only, no dynamic routing, no VRF; the device is never changed.

## 0.17.1
- The settings of the "L3 údaje" tab (on/off, device types, groups) moved into that tab (administrators); removed from the general Settings.

## 0.18.0
- L3 data tab and its PDF: DHCP (where the server / relay is enabled, range, DNS, gateway), DNS resolver / forwarder, VPN tunnels (IPsec, OpenVPN, WireGuard) and NAT (port forwards, 1:1, outbound) from pfSense config.xml and MikroTik export. Passwords and keys are never read.

## 0.18.1
- L3 data: DHCP relay shows the server addresses once and below them one interface per line.
- Checkboxes after picking a device choose which parts are shown and go into the PDF (remembered in the browser).

## 0.19.0
- L3 data (pfSense): aliases from the config are shown with their contents (addresses / networks / ports as chips under the alias name, long lists expandable); the PDF prints the full list.

## 0.20.0
- L3 data: every part is a framed field with a heading; NAT is split into Port Forward, 1:1 and Outbound (each can be hidden); disabled rules are greyed, red-tinted and labelled "VYPNUTÉ" (also in the PDF).
- Fix: HTML entities from config.xml (`&gt;`) are shown as characters; alias names are expanded only in address columns, not in notes.

## 0.20.1
Security:
- Fix XSS: device / own object names in the port-channel selector of the link panel are escaped.
- The L3 data tab is only for admins and editors (viewers no longer see it).
- The user lists in Settings and the update logs are shown to admins only.
- Viewers can read ports and config descriptions of the devices on the map only; `fresh=1` works for editors only.

## 0.21.0
- Backups now hold the manual links and own objects too: every add / change / delete of them is backed up first, a restore brings them back with the same ids, and the Backups tab shows the difference. Backups made by older versions do not hold them and leave them untouched.
- The Backups tab lists all 300 kept states (it showed only 60).
