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
        TXT = @js(['empty' => $t('map.empty'), 'l3' => $t('map.l3_todo'), 'saved' => $t('map.saved'), 'error' => $t('map.error'), 'updated' => $t('map.updated')]);
    var map = @js($settings['default_map']), showVlan = true, savedPos = {}, first = true, timer = null;

    var nodes = new vis.DataSet(), edges = new vis.DataSet();
    var network = new vis.Network(document.getElementById('netmap-canvas'), {nodes: nodes, edges: edges}, {
        physics: {enabled: false},
        interaction: {hover: true, tooltipDelay: 150, navigationButtons: false},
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

    function toNode(n) {
        var grey = n.group !== 'selected', stub = n.kind === 'stub', down = n.status === 'down';
        var bg = grey ? '#e6e6e6' : down ? '#f2dede' : '#dff0d8', bd = grey ? '#aaa' : down ? '#d9534f' : '#5cb85c';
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
        var r1 = Math.max(170, 60 * inner.length), r2 = r1 + 230;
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

    // the layout is remembered automatically: saved shortly after a node was moved
    var saveTimer = null;
    network.on('dragEnd', function (p) {
        if (!p.nodes.length) return;
        clearTimeout(saveTimer);
        saveTimer = setTimeout(function () {
            post({action: 'save_layout', positions: JSON.stringify(network.getPositions())}).then(function (r) {
                if (r.ok) { savedPos = network.getPositions(); msg(TXT.saved, 'success'); } else msg(TXT.error);
            }).catch(function () { msg(TXT.error); });
        }, 700);
    });
})();
</script>
@endif
