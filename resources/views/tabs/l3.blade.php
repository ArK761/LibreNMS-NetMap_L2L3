@if($isAdmin)
<div class="panel panel-default">
    <div class="panel-heading" style="cursor: pointer" data-toggle="collapse" data-target="#l3-settings"><i class="fa fa-cog"></i> <strong>{{ $t('settings.l3_title') }}</strong></div>
    <div id="l3-settings" class="panel-collapse collapse {{ $settings['l3_enabled'] && count($l3Devices) ? '' : 'in' }}">
        <div class="panel-body">
            <form method="post" action="{{ url('plugin/netmap-l2l3') }}?tab=l3" style="max-width: 700px">
                @csrf
                <input type="hidden" name="l3_present" value="1">
                <p class="text-muted small">{{ $t('settings.l3_help') }}</p>
                <div class="form-group">
                    <label>{{ $t('settings.l3_enabled') }}</label>
                    <select name="l3_enabled" class="form-control" style="max-width: 200px">
                        <option value="0" @selected(! $settings['l3_enabled'])>{{ $t('settings.no') }}</option>
                        <option value="1" @selected((bool) $settings['l3_enabled'])>{{ $t('settings.yes') }}</option>
                    </select>
                </div>
                <div class="row" style="margin-bottom: 10px">
                    <div class="col-sm-5"><strong class="small">{{ $t('settings.l3_types') }}</strong>
                        <div style="max-height: 160px; overflow: auto; border: 1px solid #ddd; padding: 6px 10px">
                            @foreach($l3TypeList as $ty)
                                <div class="checkbox" style="margin: 2px 0"><label><input type="checkbox" name="l3_types[]" value="{{ $ty }}" @checked(in_array($ty, \ArK761\NetMapL2L3\Support\PluginSettings::l3Types(), true))> {{ $ty }}</label></div>
                            @endforeach
                        </div></div>
                    <div class="col-sm-7"><strong class="small">{{ $t('settings.l3_groups') }}</strong>
                        <div style="max-height: 160px; overflow: auto; border: 1px solid #ddd; padding: 6px 10px">
                            @forelse($l3GroupList as $g)
                                <div class="checkbox" style="margin: 2px 0"><label><input type="checkbox" name="l3_groups[]" value="{{ $g['id'] }}" @checked(in_array($g['id'], \ArK761\NetMapL2L3\Support\PluginSettings::l3Groups(), true))> {{ $g['name'] }}</label></div>
                            @empty
                                <span class="text-muted small">—</span>
                            @endforelse
                        </div></div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ $t('settings.save') }}</button>
            </form>
        </div>
    </div>
</div>
@endif

<style>
    .l3-alias { margin-top: 3px; }
    .l3-box { margin-bottom: 18px; }
    .l3-box > .panel-body { padding: 6px 10px; }
    .l3-off > td { color: #999; background: #fbeaea !important; }
    .l3-chip { display: inline-block; margin: 0 4px 4px 0; padding: 1px 7px; border: 1px solid #b8d4ea; border-radius: 10px; background: #eef6fc; color: #24506e; font-family: monospace; font-size: 12px; }
    .l3-extra { display: none; }
    .l3-open .l3-extra { display: inline-block; }
</style>
<div class="row">
    <div class="col-md-3">
        <div class="panel panel-default">
            <div class="panel-heading"><strong>{{ $t('l3.devices') }}</strong> <span class="text-muted">({{ count($l3Devices) }})</span></div>
            <div class="list-group" id="l3-list" style="margin: 0">
                @forelse($l3Devices as $d)
                    <a href="#" class="list-group-item l3-dev" data-id="{{ $d['id'] }}"><strong>{{ $d['name'] }}</strong><br><span class="small text-muted">{{ $d['host'] }} · {{ $d['type'] }}</span></a>
                @empty
                    <div class="list-group-item text-muted">{{ $t('l3.none') }}</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-md-9">
        <div id="l3-empty" class="text-muted">{{ $t('l3.pick') }}</div>
        <div id="l3-detail" style="display: none">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <div class="pull-right">
                        <button class="btn btn-default btn-xs" id="l3-refresh"><i class="fa fa-refresh"></i> {{ $t('l3.refresh') }}</button>
                        <button class="btn btn-primary btn-xs" id="l3-pdf"><i class="fa fa-file-pdf-o"></i> {{ $t('l3.pdf') }}</button>
                    </div>
                    <strong id="l3-title"></strong> <span class="text-muted small" id="l3-sub"></span>
                </div>
                <div class="panel-body" style="padding-bottom: 0"><div id="l3-picks"></div></div>
                <div class="panel-body" id="l3-body"></div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var URL0 = @js(url('plugin/netmap-l2l3')), T = @js(collect(['show', 'relay_to', 'more', 'ifaces', 'gateways', 'routes', 'dhcp_t', 'dns_t', 'vpn_t', 'natpf_t', 'nat11_t', 'natout_t', 'mode', 'off', 'kind', 'iface', 'range', 'gw', 'service', 'local', 'peer', 'nets', 'src', 'to', 'name', 'descr', 'ips', 'vlan', 'parent', 'dest', 'via', 'note', 'dhcp', 'disabled', 'default', 'noconf', 'loading', 'error', 'generated', 'nothing', 'scope', 'pdf_failed'])->mapWithKeys(fn ($k) => [$k => $t('l3.'.$k)])->all());
    var cur = null, data = null;
    function $(id) { return document.getElementById(id); }
    function esc(t) { return String(t === null || t === undefined ? '' : t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
    function ipText(r) { return (r.ips || []).join(', ') + (r.dhcp ? ((r.ips || []).length ? ', ' : '') + (r.mode || 'dhcp') : ''); }
    function offRow(cells) {   // a disabled rule: marked and greyed, the marker itself is removed from the note
        var r = cells.slice(), last = r.length - 1, n = String(r[last] || ''), re = new RegExp('\\s*\\[(off|' + T.disabled + ')\\]\\s*$');
        if (n === 'off' || n === T.disabled || re.test(n)) { r[last] = n === 'off' || n === T.disabled ? '' : n.replace(re, ''); r.off = true; }
        return r;
    }
    var vendor = '';
    function natRows(l3, type) {
        vendor = l3.vendor || '';
        return (l3.nat || []).filter(function (x) {
            var k = String(x[0]), t = k === 'outbound' || k.indexOf('srcnat') === 0 ? 'natout' : k === '1:1' ? 'nat11' : k === 'outbound mode' ? 'mode' : 'natpf';
            return t === type;
        }).map(function (x) { return offRow(vendor === 'routeros' ? x.slice() : x.slice(1)); });
    }
    function natMode(l3) { var m = (l3.nat || []).filter(function (x) { return x[0] === 'outbound mode'; })[0]; return m ? m[4] : ''; }
    function rows(l3) {
        var R = {
            ifaces: (l3.ifaces || []).map(function (r) { return offRow([r.name, r.descr || '', ipText(r), r.vlan !== null && r.vlan !== undefined ? String(r.vlan) : '', r.parent || '', r.disabled ? T.disabled : '']); }),
            dhcp: (l3.dhcp || []).map(offRow), dns: l3.dns || [], vpn: (l3.vpn || []).map(offRow),
            natpf: natRows(l3, 'natpf'), nat11: natRows(l3, 'nat11'), natout: natRows(l3, 'natout'),
            gateways: (l3.gateways || []).map(function (g) { return [g.name, g.ip, g.iface, g.descr || '']; }),
            routes: (l3.routes || []).map(function (r) { return offRow([r.dst + (r.default ? ' (' + T['default'] + ')' : ''), r.via || '', r.iface || '', (r.descr || '') + (r.disabled ? ' [' + T.disabled + ']' : '')]); })
        };
        return R;
    }
    // columns in which alias names are expanded (addresses / ports), never names or notes
    function aliasCols(k) { if (k === 'routes') return [0, 1]; if (k === 'vpn') return [4]; if (k.indexOf('nat') === 0) return vendor === 'routeros' ? [2, 3, 4] : [1, 2, 3]; return []; }
    // names of aliases (lists of IPs / networks / ports) are shown together with what they contain
    function aliasOf(token) { var a = data && data.l3 && data.l3.aliases || {}, k = String(token).replace(/^:/, ''); return Object.prototype.hasOwnProperty.call(a, k) ? {name: k, a: a[k]} : null; }
    function values(name, seen) {   // an alias may contain other aliases
        var out = [], al = aliasOf(name); if (!al) return [[name, '']];
        seen = seen || {}; if (seen[al.name]) return []; seen[al.name] = 1;
        al.a.items.forEach(function (i) { if (aliasOf(i[0])) out = out.concat(values(i[0], seen)); else out.push(i); });
        return out;
    }
    var LIMIT = 8;
    function cell(c) {
        var plain = [], blocks = '';
        String(c === null || c === undefined ? '' : c).split(' ').forEach(function (tok) {
            var al = aliasOf(tok); if (!al) { plain.push(esc(tok)); return; }
            var v = values(al.name), chips = v.map(function (i, n) {
                return '<span class="l3-chip' + (n >= LIMIT ? ' l3-extra' : '') + '"' + (i[1] ? ' title="' + esc(i[1]) + '"' : '') + '>' + esc(i[0]) + '</span>';
            }).join('');
            plain.push((tok.charAt(0) === ':' ? ':' : '') + '<span class="label label-info" title="' + esc(al.a.descr) + '">' + esc(al.name) + '</span>');
            blocks += '<div class="l3-alias">' + chips + (v.length > LIMIT ? '<a href="#" class="l3-more small">+' + (v.length - LIMIT) + ' ' + esc(T.more) + '</a>' : '') + '</div>';
        });
        return plain.join(' ') + blocks;
    }
    function cellText(c, exp) {   // the same for the PDF
        if (!exp) return String(c === null || c === undefined ? '' : c);
        var more = [];
        String(c === null || c === undefined ? '' : c).split(' ').forEach(function (tok) {
            var al = aliasOf(tok); if (al) more.push(al.name + ': ' + values(al.name).map(function (i) { return i[0]; }).join(', '));
        });
        return more.length ? [String(c)].concat(more).join('\n') : String(c === null || c === undefined ? '' : c);
    }
    function table(head, body, cols) {
        if (!body.length) return '<p class="text-muted small">' + esc(T.nothing) + '</p>';
        return '<div class="table-responsive"><table class="table table-condensed table-striped" style="margin: 0"><thead><tr>' + head.map(function (h) { return '<th>' + esc(h) + '</th>'; }).join('') + '</tr></thead><tbody>' +
            body.map(function (r) {
                return '<tr' + (r.off ? ' class="l3-off"' : '') + '>' + r.map(function (c, i) {
                    var v = cols && cols.indexOf(i) >= 0 ? cell(c) : esc(c);
                    return '<td>' + (i === 0 && r.off ? '<span class="label label-danger">' + esc(T.off) + '</span> ' : '') + v + '</td>';
                }).join('') + '</tr>';
            }).join('') + '</tbody></table></div>';
    }
    function box(k, head, inner, count) {   // every part is its own framed field
        return '<div class="panel panel-info l3-box"><div class="panel-heading"><strong>' + esc(head) + '</strong> <span class="badge">' + count + '</span></div><div class="panel-body">' + inner + '</div></div>';
    }
    var H = {ifaces: null, gateways: null, routes: null};
    function heads() {
        H.ifaces = [T.name, T.descr, T.ips, T.vlan, T.parent, T.note];
        H.gateways = [T.name, 'IP', 'Interface', T.descr];
        H.routes = [T.dest, T.via, 'Interface', T.note];
        H.dhcp = [T.iface, T.kind, T.range, 'DNS', T.gw, T.note];
        H.dns = [T.service, T.iface, T.note];
        H.vpn = [T.kind, T.name, T.local, T.peer, T.nets, T.note];
        H.natpf = H.nat11 = H.natout = [T.iface, T.src, T.dest, T.to, T.note];
    }
    function show(d) {
        data = d; heads();
        $('l3-empty').style.display = 'none'; $('l3-detail').style.display = '';
        $('l3-title').textContent = d.device.name; $('l3-sub').textContent = d.device.host + ' · ' + d.device.os;
        var b = $('l3-body'); $('l3-picks').innerHTML = '';
        if (!d.ok || !d.l3) { b.innerHTML = '<div class="alert alert-warning">' + esc(T.noconf) + (d.error ? ': ' + esc(d.error) : '') + '</div>'; $('l3-pdf').disabled = true; return; }
        $('l3-pdf').disabled = false;
        draw();
    }
    // which parts are shown (and go into the PDF); remembered in the browser
    var SECTIONS = ['ifaces', 'gateways', 'routes', 'dhcp', 'dns', 'vpn', 'natpf', 'nat11', 'natout'], hidden = {};
    try { hidden = JSON.parse(localStorage.getItem('netmap.l3hide') || '{}') || {}; } catch (e) { hidden = {}; }
    function title(k) { return T[k + '_t'] || T[k]; }
    function relayGroups(dhcp) {   // DHCP relay: server addresses once, then one interface per line
        var g = {}; dhcp.forEach(function (r) { if (r[1] === 'relay') (g[r[2]] = g[r[2]] || []).push([r[0]]); });
        return g;
    }
    function headsOf(k) { return k.indexOf('nat') === 0 && vendor === 'routeros' ? [T.kind].concat(H[k]) : H[k]; }
    function caption(k) { return title(k) + (k === 'natout' && data && data.l3 && natMode(data.l3) ? ' (' + T.mode + ': ' + natMode(data.l3) + ')' : ''); }
    function section(k, r) {
        if (k !== 'dhcp') return box(k, caption(k), table(headsOf(k), r[k], aliasCols(k)), r[k].length);
        var srv = r.dhcp.filter(function (x) { return x[1] !== 'relay'; }), g = relayGroups(r.dhcp), h = '';
        Object.keys(g).forEach(function (ip) { h += '<p><strong>' + esc(T.relay_to) + ' ' + esc(ip) + '</strong> (' + g[ip].length + ')</p>' + table([T.iface], g[ip]); });
        if (srv.length || !Object.keys(g).length) h += table(H.dhcp, srv);
        return box(k, title(k), h, r.dhcp.length);
    }
    $('l3-body').addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('.l3-more'); if (!a) return;
        e.preventDefault(); a.parentNode.classList.add('l3-open'); a.style.display = 'none';
    });
    function draw() {
        if (!data || !data.l3) return;
        var r = rows(data.l3);
        $('l3-picks').innerHTML = '<strong class="small">' + esc(T.show) + ':</strong> ' + SECTIONS.map(function (k) {
            return '<label class="checkbox-inline"><input type="checkbox" data-k="' + k + '"' + (hidden[k] ? '' : ' checked') + '> ' + esc(title(k)) + ' (' + r[k].length + ')</label>';
        }).join('');
        Array.prototype.forEach.call($('l3-picks').querySelectorAll('input'), function (c) {
            c.onchange = function () { hidden[c.getAttribute('data-k')] = !c.checked; try { localStorage.setItem('netmap.l3hide', JSON.stringify(hidden)); } catch (e) {} draw(); };
        });
        $('l3-body').innerHTML = '<p class="text-muted small">' + esc(T.scope) + '</p>' + SECTIONS.filter(function (k) { return !hidden[k]; }).map(function (k) { return section(k, r); }).join('');
    }
    function open(id, fresh) {
        cur = id;
        Array.prototype.forEach.call(document.querySelectorAll('.l3-dev'), function (a) { a.classList.toggle('active', a.getAttribute('data-id') === String(id)); });
        $('l3-empty').style.display = 'none'; $('l3-detail').style.display = ''; $('l3-title').textContent = T.loading; $('l3-sub').textContent = ''; $('l3-body').innerHTML = ''; $('l3-picks').innerHTML = ''; data = null;
        fetch(URL0 + '?api=l3dev&device=' + id + (fresh ? '&fresh=1' : ''), {credentials: 'same-origin', headers: {Accept: 'application/json'}})
            .then(function (r) { return r.json(); })
            .then(function (d) { if (cur === id) { if (d.error && !d.device) { $('l3-title').textContent = T.error; $('l3-body').innerHTML = '<div class="alert alert-danger">' + esc(d.error) + '</div>'; } else show(d); } })
            .catch(function () { $('l3-title').textContent = T.error; });
    }
    Array.prototype.forEach.call(document.querySelectorAll('.l3-dev'), function (a) { a.onclick = function (e) { e.preventDefault(); open(parseInt(a.getAttribute('data-id'), 10), false); }; });
    $('l3-refresh').onclick = function () { if (cur) open(cur, true); };

    // ---- PDF (jsPDF and the font are local files of the plugin) ----
    function loadScript(url) {
        return new Promise(function (ok, fail) {
            var d = window.define; window.define = undefined;
            var s = document.createElement('script'); s.src = url;
            s.onload = function () { window.define = d; ok(); }; s.onerror = function () { window.define = d; fail(new Error('load')); };
            document.head.appendChild(s);
        });
    }
    function fontB64(url) {
        return fetch(url, {credentials: 'same-origin'}).then(function (r) { if (!r.ok) throw new Error('font'); return r.arrayBuffer(); }).then(function (buf) {
            var b = new Uint8Array(buf), s = '', i; for (i = 0; i < b.length; i += 32768) s += String.fromCharCode.apply(null, b.subarray(i, i + 32768));
            return btoa(s);
        });
    }
    var libs = null;
    function pdfLibs() {
        if (!libs) libs = (window.jspdf ? Promise.resolve() : loadScript(URL0 + '?tab=l3&asset=jspdf')).then(function () { return Promise.all([fontB64(URL0 + '?tab=l3&asset=font-r'), fontB64(URL0 + '?tab=l3&asset=font-b')]); }).catch(function (e) { libs = null; throw e; });
        return libs;
    }
    $('l3-pdf').onclick = function () {
        if (!data || !data.l3) return;
        var btn = this; btn.disabled = true;
        pdfLibs().then(function (f) {
            var doc = new window.jspdf.jsPDF({orientation: 'landscape', unit: 'mm', format: 'a4', compress: true});
            doc.addFileToVFS('LiberationSans-Regular.ttf', f[0]); doc.addFont('LiberationSans-Regular.ttf', 'LiberationSans', 'normal');
            doc.addFileToVFS('LiberationSans-Bold.ttf', f[1]); doc.addFont('LiberationSans-Bold.ttf', 'LiberationSans', 'bold');
            var W = 297, H0 = 210, M = 12, y = M, r = rows(data.l3);
            function ensure(h) { if (y + h > H0 - M) { doc.addPage(); y = M; } }
            doc.setFont('LiberationSans', 'bold'); doc.setFontSize(16); doc.text(data.device.name, M, y + 5); y += 8;
            doc.setFont('LiberationSans', 'normal'); doc.setFontSize(9); doc.setTextColor(90);
            doc.text(data.device.host + ' · ' + data.device.os + ' · ' + T.generated + ' ' + new Date().toLocaleString(), M, y + 3); y += 8; doc.setTextColor(0);
            function pdfSection(label, head, body, widths, cols) {
                ensure(20); doc.setFillColor(44, 82, 130); doc.rect(M, y, W - 2 * M, 7, 'F'); doc.setTextColor(255);
                doc.setFont('LiberationSans', 'bold'); doc.setFontSize(11); doc.text(label + ' (' + body.length + ')', M + 2, y + 4.9); doc.setTextColor(0); y += 8;
                var tw = W - 2 * M, sum = widths.reduce(function (a, b) { return a + b; }, 0), cw = widths.map(function (w) { return tw * w / sum; });
                function line(cells, bold, off) {
                    doc.setFont('LiberationSans', bold ? 'bold' : 'normal'); doc.setFontSize(8.5);
                    var wrapped = cells.map(function (c, i) {
                        var t = bold ? String(c || '') : cellText(c, cols && cols.indexOf(i) >= 0);
                        if (off && i === 0) t = '[' + T.off + '] ' + t;
                        return doc.splitTextToSize(t, cw[i] - 2);
                    }), n = Math.max.apply(null, wrapped.map(function (w) { return w.length; })), h = Math.max(1, n) * 3.8 + 1.6;
                    ensure(h);
                    if (bold) { doc.setFillColor(230, 233, 238); doc.rect(M, y, tw, h, 'F'); }
                    if (off) { doc.setFillColor(250, 232, 232); doc.rect(M, y, tw, h, 'F'); doc.setTextColor(140); }
                    var x = M; wrapped.forEach(function (w, i) { doc.text(w, x + 1, y + 3.4); x += cw[i]; });
                    doc.setTextColor(0); doc.setDrawColor(210); doc.line(M, y + h, M + tw, y + h); y += h;
                }
                if (!body.length) { doc.setFont('LiberationSans', 'normal'); doc.setFontSize(9); doc.text(T.nothing, M, y + 3); y += 9; return; }
                line(head, true); body.forEach(function (b) { line(b, false, b.off); }); y += 6;
            }
            var W8 = {ifaces: [2.2, 3, 3.2, 0.8, 1.4, 1.2], gateways: [2, 2, 1.5, 3], routes: [2.4, 2.4, 1.4, 3], dhcp: [2, 1, 3, 2.4, 1.6, 1.6], dns: [3, 3, 4], vpn: [1.8, 2.2, 2.6, 2.2, 2.6, 0.8]};
            SECTIONS.filter(function (k) { return !hidden[k]; }).forEach(function (k) {
                if (k !== 'dhcp') {
                    var h = headsOf(k), w = W8[k] || (h.length === 6 ? [1.6, 1.4, 2.2, 2.4, 2.2, 2.6] : [1.6, 2.2, 2.6, 2.2, 2.8]);
                    pdfSection(caption(k), h, r[k], w, aliasCols(k)); return;
                }
                var srv = r.dhcp.filter(function (x) { return x[1] !== 'relay'; }), g = relayGroups(r.dhcp);
                Object.keys(g).forEach(function (ip) { pdfSection(T.relay_to + ' ' + ip, [T.iface], g[ip], [1]); });
                if (srv.length || !Object.keys(g).length) pdfSection(title(k), H.dhcp, srv, W8.dhcp);
            });
            doc.save('L3_' + data.device.name.replace(/[^\w.\-]+/g, '_') + '.pdf');
        }).catch(function () { alert(T.pdf_failed); }).then(function () { btn.disabled = false; });
    };
    var first = document.querySelector('.l3-dev'); if (first && document.querySelectorAll('.l3-dev').length === 1) first.click();
})();
</script>
