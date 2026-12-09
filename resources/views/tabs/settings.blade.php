<div class="panel panel-default">
    <div class="panel-body">
        <form method="post" action="{{ url('plugin/netmap-l2l3') }}?tab=settings" class="form-horizontal" style="max-width: 700px">
            @csrf
            @php
                $rows = [
                    'language' => fn ($v) => $v === 'auto' ? $t('settings.lang_auto') : strtoupper($v),
                    'default_map' => fn ($v) => strtoupper($v),
                    'refresh_seconds' => fn ($v) => $v.' s',
                    'cache_ttl' => fn ($v) => $v.' min',
                    'show_unknown' => fn ($v) => $v ? $t('settings.yes') : $t('settings.no'),
                    'show_vlan' => fn ($v) => $v ? $t('settings.yes') : $t('settings.no'),
                    'update_check' => fn ($v) => $v ? $t('settings.yes') : $t('settings.no'),
                ];
            @endphp
            @foreach($rows as $key => $label)
                <div class="form-group">
                    <label class="col-sm-5 control-label">{{ $t('settings.'.$key) }}</label>
                    <div class="col-sm-7">
                        <select name="{{ $key }}" class="form-control" @disabled(! $isAdmin)>
                            @foreach($options[$key] as $opt)
                                <option value="{{ $opt }}" @selected((string) $settings[$key] === (string) $opt)>{{ $label($opt) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endforeach
            <h4>{{ $t('settings.devices') }} <small>({{ $t('settings.selected') }}: <span id="netmap-count">{{ count($selected) }}</span>)</small></h4>
            <p class="text-muted small">{{ $t('settings.devices_help') }}</p>
            <input type="search" id="netmap-filter" class="form-control" placeholder="{{ $t('settings.filter') }}" autocomplete="off" style="margin-bottom: 8px">
            <div style="margin-bottom: 8px">
                <button type="button" class="btn btn-default btn-sm" id="netmap-pick" @disabled(! $isAdmin)><i class="fa fa-check-square-o"></i> {{ $t('settings.pick_visible') }}</button>
                <button type="button" class="btn btn-default btn-sm" id="netmap-unpick" @disabled(! $isAdmin)><i class="fa fa-square-o"></i> {{ $t('settings.unpick_visible') }}</button>
                <span class="text-muted small" style="margin-left: 8px">{{ $t('settings.found') }}: <span id="netmap-found">{{ count($deviceList) }}</span> / {{ count($deviceList) }}</span>
            </div>
            <div id="netmap-devices" style="max-height: 340px; overflow: auto; border: 1px solid #ddd; padding: 6px 10px; margin-bottom: 15px">
                @foreach($deviceList as $d)
                    <div class="checkbox netmap-dev" data-q="{{ strtolower($d['name'].' '.$d['host'].' '.$d['ip'].' '.$d['type']) }}" style="margin: 2px 0">
                        <label>
                            <input type="checkbox" name="devices[]" value="{{ $d['id'] }}" @checked(in_array($d['id'], $selected, true)) @disabled(! $isAdmin)>
                            {{ $d['name'] }}
                            <small class="text-muted">{{ $d['ip'] !== '' && $d['ip'] !== $d['name'] ? $d['ip'].' · ' : '' }}{{ $d['type'] }}</small>
                        </label>
                    </div>
                @endforeach
                @if(! $deviceList)
                    <p class="text-muted">{{ $t('settings.no_devices') }}</p>
                @endif
            </div>
            <script>
                (function () {
                    var f = document.getElementById('netmap-filter'), c = document.getElementById('netmap-count'),
                        found = document.getElementById('netmap-found'), box = document.getElementById('netmap-devices'), last = null;
                    function rows() { return Array.prototype.slice.call(box.querySelectorAll('.netmap-dev')); }
                    function visible() { return rows().filter(function (e) { return e.style.display !== 'none'; }); }
                    function count() { c.textContent = box.querySelectorAll('input:checked').length; }
                    function filter() {
                        // every word must match (name, hostname, IP or type): "172.20 dell"
                        var words = f.value.toLowerCase().split(/\s+/).filter(Boolean);
                        rows().forEach(function (e) {
                            var ok = words.every(function (w) { return e.dataset.q.indexOf(w) >= 0; });
                            e.style.display = ok ? '' : 'none';
                        });
                        found.textContent = visible().length;
                    }
                    function setVisible(v) { visible().forEach(function (e) { e.querySelector('input').checked = v; }); count(); }
                    f.addEventListener('input', filter);
                    f.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') ev.preventDefault(); });
                    document.getElementById('netmap-pick').onclick = function () { setVisible(true); };
                    document.getElementById('netmap-unpick').onclick = function () { setVisible(false); };
                    // shift + click = the whole range between two clicks
                    box.addEventListener('click', function (ev) {
                        var inp = ev.target.closest('input');
                        if (!inp) return;
                        var list = visible().map(function (e) { return e.querySelector('input'); });
                        if (ev.shiftKey && last && list.indexOf(last) >= 0) {
                            var a = list.indexOf(last), b = list.indexOf(inp);
                            list.slice(Math.min(a, b), Math.max(a, b) + 1).forEach(function (i) { i.checked = inp.checked; });
                        }
                        last = inp; count();
                    });
                })();
            </script>
            <h4>{{ $t('settings.ports') }}</h4>
            <p class="text-muted small">{{ $t('settings.ports_help') }}</p>
            @if(! $selected)
                <p class="text-muted">{{ $t('settings.ports_none') }}</p>
            @endif
            <div id="netmap-ports-wrap" style="margin-bottom: 15px">
                @foreach($deviceList as $d)
                    @if(in_array($d['id'], $selected, true))
                        <details class="netmap-pd panel panel-default" data-device="{{ $d['id'] }}" style="margin-bottom: 6px">
                            <summary class="panel-heading" style="cursor: pointer"><strong>{{ $d['name'] }}</strong> <small class="text-muted netmap-sum">{{ $t('settings.ports_load') }}</small></summary>
                            <div class="panel-body netmap-body" style="display: none"></div>
                        </details>
                    @endif
                @endforeach
            </div>
            <script>
            (function () {
                var URL = @js(url('plugin/netmap-l2l3')), ADMIN = @js($isAdmin),
                    T = @js(['ports' => $t('settings.p_ports'), 'lags' => $t('settings.p_lags'), 'up' => $t('settings.p_up'), 'all' => $t('settings.p_all'), 'none' => $t('settings.p_none'),
                             'onlyup' => $t('settings.p_onlyup'), 'withdesc' => $t('settings.p_withdesc'), 'default' => $t('settings.p_default'),
                             'member' => $t('settings.p_member'), 'ticked' => $t('settings.p_ticked'), 'err' => $t('map.error'), 'filter' => $t('settings.p_filter')]);
                function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
                function hs(b) { if (!b) return ''; var u = ['', 'k', 'M', 'G', 'T'], i = 0; while (b >= 1000 && i < 4) { b /= 1000; i++; } return (Math.round(b * 10) / 10) + u[i]; }

                document.querySelectorAll('.netmap-pd').forEach(function (box) {
                    box.addEventListener('toggle', function () {
                        if (!box.open || box.dataset.done) return;
                        box.dataset.done = 1;
                        fetch(URL + '?api=ports&device=' + box.dataset.device, {credentials: 'same-origin', headers: {Accept: 'application/json'}})
                            .then(function (r) { return r.json(); })
                            .then(function (d) { if (d.error) throw new Error(d.error); build(box, d); })
                            .catch(function (e) { box.querySelector('.netmap-body').style.display = ''; box.querySelector('.netmap-body').textContent = T.err + ': ' + e.message; });
                    });
                });

                function build(box, d) {
                    var body = box.querySelector('.netmap-body'), sel = {};
                    d.selected.forEach(function (i) { sel[i] = 1; });
                    var lags = d.ports.filter(function (p) { return p.lag; }), phys = d.ports.filter(function (p) { return !p.lag; });
                    var lagName = {}; lags.forEach(function (l) { lagName[l.id] = l.name; });
                    var up = phys.filter(function (p) { return p.up; }).length;
                    box.querySelector('.netmap-sum').textContent = phys.length + ' ' + T.ports + ' (' + up + ' ' + T.up + '), ' + lags.length + ' ' + T.lags;

                    function row(p) {
                        var m = p.parent ? ' <span class="label label-default">' + esc(T.member) + ' ' + esc(lagName[p.parent] || '') + '</span>' : '';
                        var st = p.up ? '<i class="fa fa-circle text-success"></i>' : '<i class="fa fa-circle text-danger"></i>';
                        return '<div class="checkbox netmap-pr" data-up="' + (p.up ? 1 : 0) + '" data-desc="' + (p.alias ? 1 : 0) + '" data-q="' + esc((p.name + ' ' + p.alias).toLowerCase()) + '" style="margin: 1px 0">' +
                            '<label><input type="checkbox" name="ports[' + d.device + '][]" value="' + p.id + '"' + (sel[p.id] ? ' checked' : '') + (ADMIN ? '' : ' disabled') + '> ' +
                            st + ' <strong>' + esc(p.name) + '</strong> <small class="text-muted">' + hs(p.speed) + (p.linked ? ' · LLDP' : '') + '</small> ' +
                            (p.alias ? '<span class="text-muted">' + esc(p.alias) + '</span>' : '') + m + '</label></div>';
                    }
                    body.innerHTML =
                        '<input type="hidden" name="ports_loaded[]" value="' + d.device + '">' +
                        '<div style="margin-bottom: 8px"><input type="search" class="form-control input-sm netmap-pf" placeholder="' + esc(T.filter) + '" style="max-width: 320px; display: inline-block"> ' +
                        '<button type="button" class="btn btn-default btn-sm" data-a="all">' + esc(T.all) + '</button> ' +
                        '<button type="button" class="btn btn-default btn-sm" data-a="none">' + esc(T.none) + '</button> ' +
                        '<button type="button" class="btn btn-default btn-sm" data-a="up">' + esc(T.onlyup) + '</button> ' +
                        '<button type="button" class="btn btn-default btn-sm" data-a="desc">' + esc(T.withdesc) + '</button> ' +
                        '<button type="button" class="btn btn-default btn-sm" data-a="def">' + esc(T.default) + '</button> ' +
                        '<span class="text-muted small">' + esc(T.ticked) + ': <span class="netmap-n"></span></span></div>' +
                        (lags.length ? '<h5>' + esc(T.lags) + '</h5><div class="netmap-lags">' + lags.map(row).join('') + '</div>' : '') +
                        '<h5>' + esc(T.ports) + '</h5><div class="netmap-phys" style="max-height: 300px; overflow: auto">' + phys.map(row).join('') + '</div>';
                    body.style.display = '';

                    function rows() { return Array.prototype.slice.call(body.querySelectorAll('.netmap-pr')); }
                    function vis() { return rows().filter(function (r) { return r.style.display !== 'none'; }); }
                    function count() { body.querySelector('.netmap-n').textContent = body.querySelectorAll('input[type=checkbox]:checked').length; }
                    function set(fn) { vis().forEach(function (r) { r.querySelector('input').checked = fn(r); }); count(); }
                    body.querySelector('.netmap-pf').addEventListener('input', function (ev) {
                        var w = ev.target.value.toLowerCase().split(/\s+/).filter(Boolean);
                        rows().forEach(function (r) { r.style.display = w.every(function (x) { return r.dataset.q.indexOf(x) >= 0; }) ? '' : 'none'; });
                    });
                    body.querySelector('.netmap-pf').addEventListener('keydown', function (ev) { if (ev.key === 'Enter') ev.preventDefault(); });
                    body.addEventListener('click', function (ev) {
                        var a = ev.target.closest('button'); a = a && a.dataset.a;
                        if (a === 'all') set(function () { return true; });
                        if (a === 'none') set(function () { return false; });
                        if (a === 'up') set(function (r) { return r.dataset.up === '1'; });
                        if (a === 'desc') set(function (r) { return r.dataset.desc === '1'; });
                        if (a === 'def') { var df = {}; d.default.forEach(function (i) { df[i] = 1; }); rows().forEach(function (r) { r.querySelector('input').checked = !!df[r.querySelector('input').value]; }); count(); }
                    });
                    body.addEventListener('change', count);
                    count();
                }
            })();
            </script>
            @if($isAdmin)
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ $t('settings.save') }}</button>
            @else
                <p class="text-muted">{{ $t('updates.admin_only') }}</p>
            @endif
        </form>
    </div>
</div>
