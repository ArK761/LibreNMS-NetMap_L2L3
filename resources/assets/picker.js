/* NetMapL2L3: port / port-channel picker of one device. Used in Settings (form mode) and in the side panel of the map. */
(function () {
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
    function hs(b) { if (!b) return ''; var u = ['', 'k', 'M', 'G', 'T'], i = 0; while (b >= 1000 && i < 4) { b /= 1000; i++; } return (Math.round(b * 10) / 10) + u[i]; }

    /**
     * o = {url, device, admin, T, form (true = inputs named ports[ID][] for the Settings form),
     *      onSummary(text), onApply(ids) (map mode: button "Apply")}
     */
    window.NetmapPicker = {
        mount: function (box, o) {
            var T = o.T;
            box.innerHTML = '<span class="text-muted"><i class="fa fa-spinner fa-spin"></i></span>';
            fetch(o.url + '?api=ports&device=' + o.device, {credentials: 'same-origin', headers: {Accept: 'application/json'}})
                .then(function (r) { return r.json(); })
                .then(function (d) { if (d.error) throw new Error(d.error); build(d); })
                .catch(function (e) { box.textContent = T.err + ': ' + e.message; });

            function build(d) {
                var sel = {};
                d.selected.forEach(function (i) { sel[i] = 1; });
                var lags = d.ports.filter(function (p) { return p.lag; }), phys = d.ports.filter(function (p) { return !p.lag; });
                var lagName = {}; lags.forEach(function (l) { lagName[l.id] = l.name; });
                var up = phys.filter(function (p) { return p.up; }).length;
                var summary = phys.length + ' ' + T.ports + ' (' + up + ' ' + T.up + '), ' + lags.length + ' ' + T.lags;
                if (o.onSummary) o.onSummary(summary);

                function row(p) {
                    var m = p.parent ? ' <span class="label label-default">' + esc(T.member) + ' ' + esc(lagName[p.parent] || '') + '</span>' : '';
                    var st = p.up ? '<i class="fa fa-circle text-success"></i>' : '<i class="fa fa-circle text-danger"></i>';
                    var name = o.form ? ' name="ports[' + d.device + '][]"' : '';
                    return '<div class="checkbox netmap-pr" data-up="' + (p.up ? 1 : 0) + '" data-desc="' + (p.alias ? 1 : 0) + '" data-q="' + esc((p.name + ' ' + p.alias).toLowerCase()) + '" style="margin: 1px 0">' +
                        '<label><input type="checkbox"' + name + ' value="' + p.id + '"' + (sel[p.id] ? ' checked' : '') + (o.admin ? '' : ' disabled') + '> ' +
                        st + ' <strong>' + esc(p.name) + '</strong> <small class="text-muted">' + hs(p.speed) + (p.linked ? ' · LLDP' : '') + '</small> ' +
                        (p.alias ? '<span class="text-muted">' + esc(p.alias) + '</span>' : '') + m + '</label></div>';
                }
                var dbg = d.debug ? '<div class="text-muted small" style="margin-top: 6px">' + esc(T.diag) + ': ' +
                    Object.keys(d.debug.types).map(function (k) { return esc(k || '?') + '×' + d.debug.types[k]; }).join(', ') +
                    ' · ifStack: ' + d.debug.stack_rows + ' · LAG: ' + d.debug.lags + ' (' + d.debug.members + ' ' + esc(T.member_n) + ') · Oxidized: ' + esc(d.debug.config || '?') + '</div>' : '';

                box.innerHTML =
                    (o.form ? '<input type="hidden" name="ports_loaded[]" value="' + d.device + '">' : '') +
                    '<div style="margin-bottom: 8px"><input type="search" class="form-control input-sm netmap-pf" placeholder="' + esc(T.filter) + '" style="max-width: 260px; display: inline-block"> ' +
                    '<button type="button" class="btn btn-default btn-sm" data-a="all">' + esc(T.all) + '</button> ' +
                    '<button type="button" class="btn btn-default btn-sm" data-a="none">' + esc(T.none) + '</button> ' +
                    '<button type="button" class="btn btn-default btn-sm" data-a="up">' + esc(T.onlyup) + '</button> ' +
                    '<button type="button" class="btn btn-default btn-sm" data-a="desc">' + esc(T.withdesc) + '</button> ' +
                    '<button type="button" class="btn btn-default btn-sm" data-a="def">' + esc(T.default) + '</button> ' +
                    '<span class="text-muted small">' + esc(T.ticked) + ': <span class="netmap-n"></span></span></div>' +
                    (o.onApply && o.admin ? '<div style="margin-bottom: 8px"><button type="button" class="btn btn-primary btn-sm" data-a="apply"><i class="fa fa-check"></i> ' + esc(T.apply) + '</button> <span class="netmap-applied text-success small"></span></div>' : '') +
                    (lags.length ? '<h5>' + esc(T.lags) + '</h5><div>' + lags.map(row).join('') + '</div>' : '<p class="text-muted small">' + esc(T.no_lags) + '</p>') +
                    '<h5>' + esc(T.ports) + '</h5><div class="netmap-phys" style="max-height: ' + (o.form ? '300px' : '45vh') + '; overflow: auto">' + phys.map(row).join('') + '</div>' + dbg;

                function rows() { return Array.prototype.slice.call(box.querySelectorAll('.netmap-pr')); }
                function vis() { return rows().filter(function (r) { return r.style.display !== 'none'; }); }
                function count() { box.querySelector('.netmap-n').textContent = box.querySelectorAll('input[type=checkbox]:checked').length; }
                function set(fn) { vis().forEach(function (r) { r.querySelector('input').checked = fn(r); }); count(); }
                box.querySelector('.netmap-pf').addEventListener('input', function (ev) {
                    var w = ev.target.value.toLowerCase().split(/\s+/).filter(Boolean);
                    rows().forEach(function (r) { r.style.display = w.every(function (x) { return r.dataset.q.indexOf(x) >= 0; }) ? '' : 'none'; });
                });
                box.querySelector('.netmap-pf').addEventListener('keydown', function (ev) { if (ev.key === 'Enter') ev.preventDefault(); });
                box.addEventListener('click', function (ev) {
                    var b = ev.target.closest('button'), a = b && b.dataset.a;
                    if (a === 'all') set(function () { return true; });
                    if (a === 'none') set(function () { return false; });
                    if (a === 'up') set(function (r) { return r.dataset.up === '1'; });
                    if (a === 'desc') set(function (r) { return r.dataset.desc === '1'; });
                    if (a === 'def') { var df = {}; d.default.forEach(function (i) { df[i] = 1; }); rows().forEach(function (r) { r.querySelector('input').checked = !!df[r.querySelector('input').value]; }); count(); }
                    if (a === 'apply' && o.onApply) {
                        var ids = Array.prototype.map.call(box.querySelectorAll('input[type=checkbox]:checked'), function (i) { return parseInt(i.value, 10); });
                        o.onApply(ids, function (ok) { box.querySelector('.netmap-applied').textContent = ok ? T.applied : T.err; });
                    }
                });
                box.addEventListener('change', count);
                count();
            }
        }
    };
})();
