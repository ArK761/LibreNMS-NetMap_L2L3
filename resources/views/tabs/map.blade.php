@if($selectedCount === 0)
    <div class="alert alert-info">
        {{ $t('map.no_devices') }}
        <a href="{{ url('plugin/netmap-l2l3') }}?tab=settings">{{ $t('tab.settings') }}</a>
    </div>
@else
<style>
    #netmap-wrap { position: relative; }
    #netmap-canvas { height: calc(100vh - 260px); min-height: 420px; border: 1px solid #ddd; background: #fafafa; }
    #netmap-bar .btn-group { margin-right: 8px; }
    #netmap-msg { position: absolute; top: 10px; left: 50%; transform: translateX(-50%); z-index: 5; display: none; }
    #netmap-legend span { margin-right: 12px; white-space: nowrap; }
    #netmap-legend i { display: inline-block; width: 12px; height: 12px; border-radius: 2px; vertical-align: -1px; }
</style>

<div id="netmap-bar" style="margin-bottom: 8px">
    <div class="btn-group">
        <button class="btn btn-primary" data-map="l2">L2</button>
        <button class="btn btn-default" data-map="l3">L3</button>
    </div>
    <div class="btn-group">
        <button class="btn btn-default" id="netmap-fit" title="{{ $t('map.fit') }}"><i class="fa fa-arrows-alt"></i></button>
        <button class="btn btn-default" id="netmap-refresh" title="{{ $t('map.refresh') }}"><i class="fa fa-refresh"></i></button>
        <button class="btn btn-default" id="netmap-auto" title="{{ $t('map.auto_layout') }}"><i class="fa fa-magic"></i> {{ $t('map.auto_layout') }}</button>
        <button class="btn btn-default" id="netmap-save" title="{{ $t('map.save_layout') }}"><i class="fa fa-save"></i> {{ $t('map.save_layout') }}</button>
        <button class="btn btn-default" id="netmap-reset" title="{{ $t('map.reset_layout') }}"><i class="fa fa-undo"></i> {{ $t('map.reset_layout') }}</button>
    </div>
    <select id="netmap-dev" class="form-control" style="display: inline-block; width: auto; margin-right: 8px" title="{{ $t('map.pick_device') }}">
        <option value="">{{ $t('map.pick_device') }}</option>
    </select>
    <label class="checkbox-inline"><input type="checkbox" id="netmap-ports"> {{ $t('map.show_ports') }}</label>
    <label class="checkbox-inline"><input type="checkbox" id="netmap-outside"> {{ $t('map.show_outside') }}</label>
    <label class="checkbox-inline" id="netmap-vlan-wrap"><input type="checkbox" id="netmap-vlan" checked> {{ $t('map.vlan_layer') }}</label>
    <span class="text-muted small" id="netmap-updated" style="margin-left: 10px"></span>
</div>

<p class="text-muted small" style="margin: 0 0 6px"><i class="fa fa-info-circle"></i> {{ $t('map.port_hint') }}</p>
<div id="netmap-align" style="margin-bottom: 8px">
    <div class="btn-group">
        <button class="btn btn-default btn-sm netmap-al" id="netmap-al-h" disabled title="{{ $t('map.align_h_tip') }}"><i class="fa fa-arrows-h"></i> {{ $t('map.align_h') }}</button>
        <button class="btn btn-default btn-sm netmap-al" id="netmap-al-v" disabled title="{{ $t('map.align_v_tip') }}"><i class="fa fa-arrows-v"></i> {{ $t('map.align_v') }}</button>
        <button class="btn btn-default btn-sm netmap-al3" id="netmap-di-h" disabled title="{{ $t('map.dist_h_tip') }}"><i class="fa fa-ellipsis-h"></i> {{ $t('map.dist_h') }}</button>
        <button class="btn btn-default btn-sm" id="netmap-del" disabled title="{{ $t('map.del_tip') }}"><i class="fa fa-trash"></i> {{ $t('map.del') }}</button>
        <button class="btn btn-default btn-sm netmap-al3" id="netmap-di-v" disabled title="{{ $t('map.dist_v_tip') }}"><i class="fa fa-ellipsis-v"></i> {{ $t('map.dist_v') }}</button>
    </div>
    <label class="checkbox-inline"><input type="checkbox" id="netmap-snap"> {{ $t('map.snap') }}</label>
    <span class="text-muted small" id="netmap-selinfo" style="margin-left: 8px"></span>
    <button class="btn btn-default btn-sm pull-right" id="netmap-diag-btn"><i class="fa fa-stethoscope"></i> {{ $t('map.diag') }}</button>
</div>
<div id="netmap-diag" class="panel panel-default" style="display: none">
    <div class="panel-heading">
        <strong>{{ $t('map.diag_title') }}</strong>
        <span class="pull-right">
            <button class="btn btn-primary btn-xs" id="netmap-diag-copy"><i class="fa fa-clipboard"></i> {{ $t('map.diag_copy') }}</button>
            <button class="btn btn-default btn-xs" id="netmap-diag-close">&times;</button>
        </span>
    </div>
    <div class="panel-body"><textarea id="netmap-diag-text" class="form-control" readonly rows="16" style="font-family: monospace; font-size: 12px; white-space: pre"></textarea></div>
</div>
<div id="netmap-legend" class="small text-muted" style="margin-bottom: 6px">
    <span><i style="background:#5cb85c"></i> up</span>
    <span><i style="background:#d9534f"></i> down</span>
    <span><i style="background:#bbb"></i> {{ $t('map.legend_outside') }}</span>
    <span>{{ $t('map.legend_load') }}:
        <i style="background:#5cb85c"></i> &lt;30 %
        <i style="background:#f0ad4e"></i> &lt;60 %
        <i style="background:#ec7a2f"></i> &lt;85 %
        <i style="background:#d9534f"></i> &ge;85 %</span>
</div>

<div id="netmap-wrap" style="display: flex; gap: 10px">
    <div id="netmap-msg" class="alert alert-warning"></div>
    <div id="netmap-canvas" style="flex: 1; min-width: 0"></div>
    <div id="netmap-side" class="panel panel-default" style="display: none; width: 400px; margin: 0; max-height: calc(100vh - 260px); overflow: auto">
        <div class="panel-heading">
            <button type="button" class="close" id="netmap-side-close">&times;</button>
            <strong id="netmap-side-title"></strong>
            <div class="small text-muted" id="netmap-side-sum"></div>
            <a class="btn btn-default btn-xs" id="netmap-side-open" href="#" style="margin-top: 4px"><i class="fa fa-external-link"></i> {{ $t('map.open_device') }}</a>
        </div>
        <div class="panel-body" id="netmap-side-body"></div>
    </div>
</div>

<script src="{{ url('plugin/netmap-l2l3') }}?asset=vis&v={{ $version }}"></script>
<script src="{{ url('plugin/netmap-l2l3') }}?asset=picker&v={{ $version }}"></script>
<script>
(function () {
    var URL = @js(url('plugin/netmap-l2l3')),
        CSRF = @js(csrf_token()),
        REFRESH = {{ (int) $settings['refresh_seconds'] }} * 1000,
        TXT = @js(['empty' => $t('map.empty'), 'l3' => $t('map.l3_todo'), 'saved' => $t('map.saved'), 'error' => $t('map.error'), 'updated' => $t('map.updated'), 'selected' => $t('map.selected'), 'copied' => $t('map.copied')]);
    var map = @js($settings['default_map']), showVlan = true, savedPos = {}, first = true, timer = null;

    var nodes = new vis.DataSet(), edges = new vis.DataSet();
    var network = new vis.Network(document.getElementById('netmap-canvas'), {nodes: nodes, edges: edges}, {
        physics: {enabled: false},
        interaction: {hover: true, tooltipDelay: 150, navigationButtons: false, multiselect: true},
        nodes: {font: {size: 13}, borderWidth: 2},
        edges: {smooth: false, font: {size: 11, align: 'horizontal', background: 'rgba(255,255,255,.9)', strokeWidth: 0}}
    });

    var SHAPE = {switch: 'box', firewall: 'hexagon', router: 'diamond', unknown: 'ellipse', stub: 'dot'};
    function utilColor(u) { return u === null ? '#8aa' : u < 0.3 ? '#5cb85c' : u < 0.6 ? '#f0ad4e' : u < 0.85 ? '#ec7a2f' : '#d9534f'; }
    function human(bps) {
        if (!bps) return '-';
        var u = ['bit/s', 'kbit/s', 'Mbit/s', 'Gbit/s', 'Tbit/s'], i = 0;
        while (bps >= 1000 && i < u.length - 1) { bps /= 1000; i++; }
        return (bps >= 100 ? Math.round(bps) : Math.round(bps * 10) / 10) + ' ' + u[i];
    }
    function speedShort(bps) {
        if (!bps) return '';
        var u = [[1e12, 'T'], [1e9, 'G'], [1e6, 'M'], [1e3, 'k']];
        for (var i = 0; i < u.length; i++) if (bps >= u[i][0]) return (Math.round(bps / u[i][0] * 10) / 10) + u[i][1];
        return bps + '';
    }
    function shortPort(p) {
        return (p || '?').replace(/^TenGigabitEthernet/i, 'Te').replace(/^GigabitEthernet/i, 'Gi').replace(/^FortyGigabitEthernet/i, 'Fo')
            .replace(/^HundredGigE/i, 'Hu').replace(/^sfp-sfpplus/i, 'sfp+').replace(/^ethernet/i, 'e').replace(/^Port-channel/i, 'Po');
    }
    function cut(t, n) { return t.length > n ? t.substr(0, n - 1) + '…' : t; }
    var showPorts = localStorage.getItem('netmap.ports') === '1', showOutside = localStorage.getItem('netmap.outside2') === '1';

    function tip(text) { var e = document.createElement('div'); e.style.whiteSpace = 'pre'; e.textContent = text; return e; }


    /** Front panel of a switch drawn from the real ports: two rows (odd/even) like a real box, SFP/QSFP ports bigger, LED = link state. */
    function panelSvg(n) {
        var P = n.panel, g1 = [], g10 = [], g40 = [];
        P.forEach(function (p) { (p[1] >= 40 ? g40 : p[1] >= 10 ? g10 : g1).push(p); });
        var cols = Math.ceil(g1.length / 2) + Math.ceil(g10.length / 2) + g40.length;
        var cw = Math.max(9, Math.min(16, Math.floor(340 / Math.max(1, cols + 2)))), ph = Math.round(cw * .72), gap = 3;
        var x = 14, top = 30, parts = [];
        function esc(t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;'); }
        function port(px, py, w, h, p, cls) {
            var edge = cls >= 40 ? '#e0954a' : cls >= 10 ? '#5aa0e6' : '#8b9099';
            parts.push('<rect x="' + px + '" y="' + py + '" width="' + w + '" height="' + h + '" rx="1.5" fill="' + (p[2] ? '#3fbf5a' : '#15181c') + '" stroke="' + edge + '" stroke-width="1.2"/>');
        }
        function block(list, cls, w) {
            var rows = cls >= 40 ? 1 : 2, c = Math.ceil(list.length / rows);
            list.forEach(function (p, i) {
                var col = cls >= 40 ? i : Math.floor(i / 2), row = cls >= 40 ? 0 : i % 2;
                port(x + col * (w + gap), top + row * (ph + gap) + (cls >= 40 ? (ph + gap) / 2 : 0), w, cls >= 40 ? ph + 2 : ph, p, cls);
            });
            x += c * (w + gap) + 8;
        }
        if (g1.length) block(g1, 1, cw);
        if (g10.length) block(g10, 10, cw);
        if (g40.length) block(g40, 40, Math.round(cw * 1.6));
        var W = Math.max(150, x + 6), H = top + 2 * ph + gap + 12, down = n.status === 'down';
        var title = esc(cut(n.hardware || n.label, Math.floor(W / 6.5)));
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' + W + '" height="' + H + '">' +
            '<rect x="1" y="1" width="' + (W - 2) + '" height="' + (H - 2) + '" rx="4" fill="#2b2f36" stroke="' + (down ? '#d9534f' : '#8b9099') + '" stroke-width="' + (down ? 3 : 1.5) + '"/>' +
            '<rect x="1" y="1" width="' + (W - 2) + '" height="20" rx="4" fill="#4a505a"/>' +
            '<circle cx="11" cy="11" r="3.5" fill="' + (down ? '#d9534f' : '#3fbf5a') + '"/>' +
            '<text x="20" y="15" font-family="Arial,Helvetica,sans-serif" font-size="11" fill="#f1f3f5">' + title + '</text>' +
            parts.join('') + '</svg>';
        return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
    }

    function genericPanel() {   // no port list known: a plain 24 x 1G + 4 x 10G switch
        var a = []; for (var i = 1; i <= 24; i++) a.push(['p' + i, 1, 0]); for (i = 25; i <= 28; i++) a.push(['p' + i, 10, 0]);
        return a;
    }
    function toNode(n) {
        var grey = n.group !== 'selected', stub = n.kind === 'stub', down = n.status === 'down';
        var bg = grey ? '#e6e6e6' : down ? '#f2dede' : '#dff0d8', bd = grey ? '#aaa' : down ? '#d9534f' : '#5cb85c';
        if (n.kind === 'switch' && n.group === 'selected') {
            if (!n.panel || !n.panel.length) { n = Object.assign({}, n, {panel: genericPanel()}); }
            return {id: n.id, label: cut(n.label, 30), hidden: false, _group: n.group, shape: 'image', image: panelSvg(n), title: tip(n.title), _dev: n.device_id,
                    shapeProperties: {useImageSize: true, borderDashes: false}, font: {vadjust: 2},
                    chosen: {node: function (v) { v.shadow = true; v.shadowColor = '#337ab7'; v.shadowSize = 14; v.shadowX = 0; v.shadowY = 0; }}};
        }
        return {id: n.id, label: cut(n.label, 26), hidden: !showOutside && (n.group === 'outside' || n.group === 'unknown'), _group: n.group, shape: SHAPE[n.kind] || 'box', size: stub ? 8 : undefined, title: tip(n.title), margin: 8,
                color: {background: bg, border: bd, highlight: {background: bg, border: '#337ab7'}},
                shapeProperties: {borderDashes: grey ? [4, 4] : false}, _dev: n.device_id};
    }
    function toEdge(e) {
        var label = (showPorts ? shortPort(e.from_port) + ' ↔ ' + shortPort(e.to_port) + (e.speed ? '\n' : '') : (e.kind === 'lag' ? shortPort(e.from_port) + ' ×' + e.members + '\n' : '')) + speedShort(e.speed);
        var t = (e.from_port || '?') + ' ↔ ' + (e.to_port || '?') + '\n' + e.protocol.toUpperCase() +
                '\n' + human(e.speed) + (e.util !== null ? ' · ' + Math.round(e.util * 100) + ' %' : '') +
                '\nin ' + human(e.in_bps) + ' / out ' + human(e.out_bps);
        return {id: e.id, from: e.from, to: e.to, label: label, title: tip(t), width: (e.kind === 'lag' ? 4 : 1) + (e.util || 0) * 5, dashes: e.kind === 'stub' ? [5, 5] : false,
                color: {color: utilColor(e.util), highlight: '#337ab7', hover: '#337ab7'}, _raw: e, _port: e.from_port_id || e.to_port_id, _dev: e.from_port_id ? e.from : e.to};
    }

    function msg(text, cls) {
        var m = document.getElementById('netmap-msg');
        if (!text) { m.style.display = 'none'; return; }
        m.className = 'alert alert-' + (cls || 'warning'); m.textContent = text; m.style.display = 'block';
        if (cls === 'success') setTimeout(function () { m.style.display = 'none'; }, 2000);
    }

    /** Fixed starting layout: selected devices on a circle, everything else on a bigger circle around it. */
    function place(list) {
        var inner = list.filter(function (o) { return o._group === 'selected'; }), outer = list.filter(function (o) { return o._group !== 'selected'; });
        var existing = nodes.get().filter(function (n) { return n.x !== undefined; }).length;
        var r1 = Math.max(280, 150 * inner.length), r2 = r1 + 320;
        inner.forEach(function (o, i) { var a = 2 * Math.PI * i / Math.max(1, inner.length) - Math.PI / 2; o.x = Math.round(r1 * Math.cos(a)); o.y = Math.round(r1 * Math.sin(a)); });
        outer.forEach(function (o, i) { var a = 2 * Math.PI * (i + .5) / Math.max(1, outer.length) - Math.PI / 2; o.x = Math.round(r2 * Math.cos(a)); o.y = Math.round(r2 * Math.sin(a)); });
    }

    function apply(g) {
        var ids = {}, fresh = [];
        g.nodes.forEach(function (n) {
            ids[n.id] = 1;
            var o = toNode(n);
            if (!nodes.get(n.id)) {
                var p = savedPos[n.id];
                if (p) { o.x = p.x; o.y = p.y; } else { fresh.push(o); }
                if (p) nodes.add(o);
            } else { nodes.update(o); }
        });
        if (fresh.length) { place(fresh); nodes.add(fresh); }
        nodes.getIds().forEach(function (id) { if (!ids[id]) nodes.remove(id); });

        var eids = {};
        g.edges.forEach(function (e) { eids[e.id] = 1; edges.update(toEdge(e)); });
        edges.getIds().forEach(function (id) { if (!eids[id]) edges.remove(id); });
        document.getElementById('netmap-vlan-wrap').style.display = g.show_vlan ? '' : 'none';
        showVlan = !!g.show_vlan;
        fillDevices();
    }

    // list of the devices on the map: choose one -> side panel with its ports and port-channels
    function fillDevices() {
        var sel = document.getElementById('netmap-dev'), cur = sel.value;
        var list = nodes.get().filter(function (n) { return n._group === 'selected' && n._dev; })
            .sort(function (a, b) { return a.label.localeCompare(b.label); });
        sel.innerHTML = '<option value="">' + @js($t('map.pick_device')) + '</option>';
        list.forEach(function (n) {
            var o = document.createElement('option'); o.value = n.id; o.textContent = n.label; sel.appendChild(o);
        });
        sel.value = cur;
    }

    function load(fresh) {
        fetch(URL + '?api=graph&map=' + map + (fresh ? '&fresh=1' : ''), {credentials: 'same-origin', headers: {Accept: 'application/json'}})
            .then(function (r) { return r.json(); })
            .then(function (g) {
                if (g.error) { msg(TXT.error + ': ' + g.error); return; }
                if (g.note === 'l3_todo') { nodes.clear(); edges.clear(); msg(TXT.l3); return; }
                msg(g.nodes.length ? '' : TXT.empty);
                var hadPositions = Object.keys(savedPos).length > 0;
                lastGraph = g; apply(g);
                if (first) { first = false; network.fit(); }
                document.getElementById('netmap-updated').textContent = TXT.updated + ' ' + new Date(g.generated * 1000).toLocaleTimeString();
            })
            .catch(function (e) { msg(TXT.error + ': ' + e); });
    }

    function start() {
        first = true; nodes.clear(); edges.clear();
        fetch(URL + '?api=layout&map=' + map, {credentials: 'same-origin', headers: {Accept: 'application/json'}})
            .then(function (r) { return r.json(); })
            .then(function (d) { savedPos = d.positions || {}; })
            .catch(function () { savedPos = {}; })
            .then(function () { load(false); });
        clearInterval(timer);
        timer = setInterval(function () { load(false); }, REFRESH);
    }

    function post(body) {
        var f = new FormData(); Object.keys(body).forEach(function (k) { f.append(k, body[k]); }); f.append('map', map);
        return fetch(URL + '?tab=map', {method: 'POST', body: f, credentials: 'same-origin', headers: {'X-CSRF-TOKEN': CSRF, Accept: 'application/json'}}).then(function (r) { return r.json(); });
    }

    document.querySelectorAll('#netmap-bar [data-map]').forEach(function (b) {
        b.addEventListener('click', function () {
            map = b.dataset.map;
            document.querySelectorAll('#netmap-bar [data-map]').forEach(function (x) { x.className = 'btn btn-' + (x === b ? 'primary' : 'default'); });
            start();
        });
    });
    document.querySelector('#netmap-bar [data-map="' + map + '"]').click();
    var lastGraph = null;
    function rerender() { if (lastGraph) apply(lastGraph); }
    var cbPorts = document.getElementById('netmap-ports'), cbOut = document.getElementById('netmap-outside');
    cbPorts.checked = showPorts; cbOut.checked = showOutside;
    cbPorts.onchange = function () { showPorts = cbPorts.checked; localStorage.setItem('netmap.ports', showPorts ? '1' : '0'); rerender(); };
    cbOut.onchange = function () { showOutside = cbOut.checked; localStorage.setItem('netmap.outside2', showOutside ? '1' : '0'); rerender(); };
    document.getElementById('netmap-auto').onclick = function () {
        // one-time automatic arrangement (physics runs shortly, then stops so nothing moves any more)
        network.setOptions({physics: {enabled: true, solver: 'forceAtlas2Based', forceAtlas2Based: {springLength: 230, gravitationalConstant: -90, avoidOverlap: 0.6}}});
        network.stabilize(300);
        setTimeout(function () { network.setOptions({physics: {enabled: false}}); network.fit(); }, 2500);
    };
    document.getElementById('netmap-fit').onclick = function () { network.fit(); };
    document.getElementById('netmap-refresh').onclick = function () { load(true); };
    document.getElementById('netmap-save').onclick = function () {
        post({action: 'save_layout', positions: JSON.stringify(network.getPositions())}).then(function (r) {
            if (r.ok) { savedPos = network.getPositions(); msg(TXT.saved, 'success'); } else msg(TXT.error);
        });
    };
    document.getElementById('netmap-reset').onclick = function () {
        post({action: 'reset_layout'}).then(function () { savedPos = {}; start(); });
    };
    document.getElementById('netmap-vlan').onchange = function () { /* VLAN layer is filled in with the config parsers (phase 2b) */ };

    var PT = @js($pickerT), ADMIN = @js($isAdmin), side = document.getElementById('netmap-side');
    function openSide(n) {
        document.getElementById('netmap-side-title').textContent = n.label;
        document.getElementById('netmap-side-sum').textContent = '';
        document.getElementById('netmap-side-open').href = @js(url('device')) + '/' + n._dev;
        side.style.display = '';
        NetmapPicker.mount(document.getElementById('netmap-side-body'), {
            url: URL, device: n._dev, admin: ADMIN, T: PT, form: false,
            onSummary: function (t) { document.getElementById('netmap-side-sum').textContent = t; },
            onApply: function (ids, done) {
                post({action: 'save_ports', device: n._dev, ids: JSON.stringify(ids)}).then(function (r) { done(!!r.ok); if (r.ok) load(true); }).catch(function () { done(false); });
            }
        });
    }
    document.getElementById('netmap-dev').onchange = function () {
        var n = nodes.get(this.value);
        if (n) { openSide(n); network.focus(n.id, {scale: 1, animation: true}); }
    };
    document.getElementById('netmap-side-close').onclick = function () { side.style.display = 'none'; };

    network.on('click', function (p) {
        if (p.nodes.length) {
            var n = nodes.get(p.nodes[0]);
            if (n && n._dev && n._group === 'selected') openSide(n);
            else if (n && n._dev) window.location.href = @js(url('device')) + '/' + n._dev;
        } else if (p.edges.length) {
            var e = edges.get(p.edges[0]);
            if (e && e._port) window.location.href = @js(url('device')) + '/device=' + e._dev.replace('d:', '') + '/tab=port/port=' + e._port + '/';
        }
    });
    network.on('doubleClick', function (p) {
        if (p.nodes.length) { var n = nodes.get(p.nodes[0]); if (n && n._dev) window.location.href = @js(url('device')) + '/' + n._dev; }
    });


    // ---------- selecting several nodes, aligning, snapping ----------
    var canvasEl = document.getElementById('netmap-canvas'), band = document.createElement('div'), bx = 0, by = 0, banding = false;
    band.style.cssText = 'position:absolute;border:1px dashed #337ab7;background:rgba(51,122,183,.12);display:none;z-index:4;pointer-events:none';
    canvasEl.style.position = 'relative'; canvasEl.appendChild(band);
    function bandRect(e) {
        var r = canvasEl.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top;
        return {x1: Math.min(bx, x), x2: Math.max(bx, x), y1: Math.min(by, y), y2: Math.max(by, y)};
    }
    canvasEl.addEventListener('contextmenu', function (e) { e.preventDefault(); });
    canvasEl.addEventListener('mousedown', function (e) {   // hold the RIGHT button (or Shift + left) and drag = rectangle selection
        if (!(e.button === 2 || (e.shiftKey && e.button === 0))) return;
        var r = canvasEl.getBoundingClientRect(); bx = e.clientX - r.left; by = e.clientY - r.top; banding = true;
        band.style.display = 'block'; band.style.left = bx + 'px'; band.style.top = by + 'px'; band.style.width = '0'; band.style.height = '0';
        e.stopPropagation(); e.preventDefault();
    }, true);
    document.addEventListener('mousemove', function (e) {
        if (!banding) return;
        var b = bandRect(e); band.style.left = b.x1 + 'px'; band.style.top = b.y1 + 'px'; band.style.width = (b.x2 - b.x1) + 'px'; band.style.height = (b.y2 - b.y1) + 'px';
    });
    document.addEventListener('mouseup', function (e) {
        if (!banding) return;
        banding = false; band.style.display = 'none';
        var b = bandRect(e), pos = network.getPositions();
        var ids = Object.keys(pos).filter(function (id) {
            var d = network.canvasToDOM(pos[id]), n = nodes.get(id);
            return n && !n.hidden && d.x >= b.x1 && d.x <= b.x2 && d.y >= b.y1 && d.y <= b.y2;
        });
        network.selectNodes(ids); updAlign();
    });

    function selStubs() { return network.getSelectedNodes().filter(function (id) { return String(id).indexOf('p:') === 0; }); }
    function dropStubs() {
        var ids = selStubs().map(function (id) { return parseInt(String(id).slice(2), 10); });
        if (!ids.length) return;
        post({action: 'drop_ports', ids: JSON.stringify(ids)}).then(function (r) { if (r.ok) load(true); else msg(TXT.error); }).catch(function () { msg(TXT.error); });
    }
    document.addEventListener('keydown', function (e) {
        if ((e.key === 'Delete' || e.key === 'Backspace') && !/INPUT|SELECT|TEXTAREA/.test((e.target.tagName || '')) && selStubs().length) { e.preventDefault(); dropStubs(); }
    });
    document.getElementById('netmap-del').onclick = dropStubs;
    function updAlign() {
        var n = network.getSelectedNodes().length;
        document.querySelectorAll('.netmap-al').forEach(function (b) { b.disabled = n < 2; });
        document.querySelectorAll('.netmap-al3').forEach(function (b) { b.disabled = n < 3; });
        document.getElementById('netmap-del').disabled = !selStubs().length;
        document.getElementById('netmap-selinfo').textContent = n ? TXT.selected + ': ' + n : '';
    }
    network.on('select', updAlign); network.on('deselectNode', updAlign);

    var saveTimer = null;
    function saveLayoutSoon() {
        clearTimeout(saveTimer);
        saveTimer = setTimeout(function () {
            post({action: 'save_layout', positions: JSON.stringify(network.getPositions())}).then(function (r) {
                if (r.ok) { savedPos = network.getPositions(); msg(TXT.saved, 'success'); } else msg(TXT.error);
            }).catch(function () { msg(TXT.error); });
        }, 700);
    }
    function sel() { var ids = network.getSelectedNodes(); return {ids: ids, pos: network.getPositions(ids)}; }
    function align(axis) {   // axis 'y' = same height (horizontal row), 'x' = same column
        var s = sel(), sum = 0; s.ids.forEach(function (i) { sum += s.pos[i][axis]; });
        var v = Math.round(sum / s.ids.length), other = axis === 'y' ? 'x' : 'y', gap = axis === 'y' ? 170 : 110;
        // keep the order along the other axis and never let two nodes land on the same spot
        var ids = s.ids.slice().sort(function (a, b) { return s.pos[a][other] - s.pos[b][other]; }), last = null, np = {};
        ids.forEach(function (i) {
            var o = Math.round(s.pos[i][other]);
            if (last !== null && o < last + gap) o = last + gap;
            last = o; np[i] = o;
        });
        ids.forEach(function (i) { network.moveNode(i, axis === 'y' ? np[i] : v, axis === 'y' ? v : np[i]); });
        saveLayoutSoon();
    }
    function distribute(axis) {
        var s = sel(), ids = s.ids.slice().sort(function (a, b) { return s.pos[a][axis] - s.pos[b][axis]; });
        var lo = s.pos[ids[0]][axis], hi = s.pos[ids[ids.length - 1]][axis], step = (hi - lo) / (ids.length - 1);
        ids.forEach(function (i, k) {
            var v = Math.round(lo + step * k);
            network.moveNode(i, axis === 'x' ? v : s.pos[i].x, axis === 'y' ? v : s.pos[i].y);
        });
        saveLayoutSoon();
    }
    document.getElementById('netmap-al-h').onclick = function () { align('y'); };
    document.getElementById('netmap-al-v').onclick = function () { align('x'); };
    document.getElementById('netmap-di-h').onclick = function () { distribute('x'); };
    document.getElementById('netmap-di-v').onclick = function () { distribute('y'); };

    // the layout is remembered automatically: saved shortly after a node was moved (optionally snapped to a grid)
    network.on('dragEnd', function (p) {
        if (!p.nodes.length) return;
        if (snap.checked) {
            var ids = network.getSelectedNodes().length ? network.getSelectedNodes() : p.nodes, pos = network.getPositions(ids);
            ids.forEach(function (i) { network.moveNode(i, Math.round(pos[i].x / 20) * 20, Math.round(pos[i].y / 20) * 20); });
        }
        saveLayoutSoon();
    });
    var snap = document.getElementById('netmap-snap'); snap.checked = localStorage.getItem('netmap.snap') === '1';
    snap.onchange = function () { localStorage.setItem('netmap.snap', snap.checked ? '1' : '0'); };

    // ---------- diagnostics: what the map is built from (copy & paste) ----------
    function diagText() {
        var g = lastGraph;
        if (!g || !g.diag) return '(no data yet)';
        var lab = {}; g.nodes.forEach(function (n) { lab[n.id] = n.label; });
        var d = g.diag, L = [];
        L.push('NetMapL2L3 diagnostics v' + (g.version || '?') + ' · map ' + map.toUpperCase() + ' · ' + new Date(g.generated * 1000).toLocaleString());
        L.push('');
        L.push('SOURCES');
        L.push('- links (CDP/LLDP from LibreNMS): ' + d.links_total + ' rows for the selected devices');
        L.push('- ifStack (port-channels from LibreNMS): ' + d.ifstack.rows + ' rows, columns ' + d.ifstack.columns + ', ' + d.ifstack.pairs + ' pairs, ' + d.ifstack.lag_members + ' port-channel members');
        L.push('- Oxidized configs: see per device');
        L.push('');
        L.push('DEVICES (' + d.devices.length + ')');
        d.devices.forEach(function (x) {
            L.push('- ' + x.name + ' (id ' + x.id + ', ' + x.type + ', ' + x.os + ')');
            L.push('    links: ' + (Object.keys(x.links).map(function (k) { return k + '=' + x.links[k]; }).join(', ') || 'none') + ' · port-channel members found: ' + x.lag_members);
            L.push('    config: ' + x.oxidized);
            L.push('    ports: ' + x.ports);
            L.push('    front panel: ' + (x.panel_ports || 0) + ' physical ports' + (x.hardware ? ', model ' + x.hardware : ', model unknown'));
            L.push('    port rows read: ' + x.panel_rows + ', ifTypes: ' + JSON.stringify(x.panel_types || {}) + (x.panel_error ? ', ERROR: ' + x.panel_error : ''));
        });
        L.push('');
        var st = g.stats || {};
        L.push('LINKS ON THE MAP (' + g.edges.length + ')');
        g.edges.forEach(function (e) {
            var how = e.kind === 'lag' ? 'port-channel x' + e.members + ' (from ' + (e.lag_src || '?') + ')' : e.kind === 'stub' ? 'ticked port without neighbour' : (e.protocol || '?').toUpperCase();
            L.push('- ' + (lab[e.from] || e.from) + ' [' + (e.from_port || '?') + ']  <->  ' + (lab[e.to] || e.to) + ' [' + (e.to_port || '?') + ']   ' + how + (e.speed ? ' · ' + speedShort(e.speed) : '') + (e.util !== null ? ' · ' + Math.round(e.util * 100) + '%' : ''));
        });
        L.push('');
        L.push('NOT DRAWN: not ticked ports ' + (st.not_ticked || 0) + ', neighbours outside selection ' + (st.outside_hidden || 0) + ', LLDP junk names ' + (st.junk || 0) + ', self links ' + (st.self || 0));
        return L.join('\n');
    }
    var diagBox = document.getElementById('netmap-diag'), diagTa = document.getElementById('netmap-diag-text');
    function fillDiag() {
        if (lastGraph && lastGraph.diag) { diagTa.value = diagText(); return; }
        diagTa.value = '...';   // the graph in the browser is older than this version: load a fresh one
        fetch(URL + '?api=graph&map=' + map + '&fresh=1', {credentials: 'same-origin', headers: {Accept: 'application/json'}})
            .then(function (r) { return r.json(); })
            .then(function (g) { if (g.error) { diagTa.value = TXT.error + ': ' + g.error; return; } lastGraph = g; diagTa.value = diagText(); })
            .catch(function (e) { diagTa.value = TXT.error + ': ' + e; });
    }
    document.getElementById('netmap-diag-btn').onclick = function () {
        var open = diagBox.style.display === 'none';
        diagBox.style.display = open ? '' : 'none';
        if (open) fillDiag();
    };
    document.getElementById('netmap-diag-close').onclick = function () { diagBox.style.display = 'none'; };
    document.getElementById('netmap-diag-copy').onclick = function () {
        diagTa.select();
        var done = function () { msg(TXT.copied, 'success'); };
        if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(diagTa.value).then(done, function () { document.execCommand('copy'); done(); });
        else { document.execCommand('copy'); done(); }
    };
})();
</script>
@endif
