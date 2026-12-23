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
                    'l3_enabled' => fn ($v) => $v ? $t('settings.yes') : $t('settings.no'),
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
            <h4>{{ $t('settings.l3_title') }}</h4>
            <p class="text-muted small">{{ $t('settings.l3_help') }}</p>
            <input type="hidden" name="l3_present" value="1">
            <div class="row" style="margin-bottom: 15px">
                <div class="col-sm-5"><strong class="small">{{ $t('settings.l3_types') }}</strong>
                    <div style="max-height: 160px; overflow: auto; border: 1px solid #ddd; padding: 6px 10px">
                        @foreach($l3TypeList as $ty)
                            <div class="checkbox" style="margin: 2px 0"><label><input type="checkbox" name="l3_types[]" value="{{ $ty }}" @checked(in_array($ty, \ArK761\NetMapL2L3\Support\PluginSettings::l3Types(), true)) @disabled(! $isAdmin)> {{ $ty }}</label></div>
                        @endforeach
                    </div></div>
                <div class="col-sm-7"><strong class="small">{{ $t('settings.l3_groups') }}</strong>
                    <div style="max-height: 160px; overflow: auto; border: 1px solid #ddd; padding: 6px 10px">
                        @forelse($l3GroupList as $g)
                            <div class="checkbox" style="margin: 2px 0"><label><input type="checkbox" name="l3_groups[]" value="{{ $g['id'] }}" @checked(in_array($g['id'], \ArK761\NetMapL2L3\Support\PluginSettings::l3Groups(), true)) @disabled(! $isAdmin)> {{ $g['name'] }}</label></div>
                        @empty
                            <span class="text-muted small">—</span>
                        @endforelse
                    </div></div>
            </div>
            <h4>{{ $t('settings.editors') }}</h4>
            <p class="text-muted small">{{ $t('settings.editors_help') }}</p>
            <input type="hidden" name="editors_present" value="1">
            <div style="max-height: 180px; overflow: auto; border: 1px solid #ddd; padding: 6px 10px; margin-bottom: 15px">
                @foreach($userList as $u)
                    <div class="checkbox" style="margin: 2px 0"><label>
                        <input type="checkbox" name="editors[]" value="{{ $u['id'] }}" @checked(in_array($u['id'], $editorIds, true)) @disabled(! $isAdmin)> {{ $u['name'] }}
                    </label></div>
                @endforeach
            </div>
            <h4>{{ $t('settings.viewers') }}</h4>
            <p class="text-muted small">{{ $t('settings.viewers_help') }}</p>
            <div style="max-height: 180px; overflow: auto; border: 1px solid #ddd; padding: 6px 10px; margin-bottom: 15px">
                @foreach($userList as $u)
                    <div class="checkbox" style="margin: 2px 0"><label>
                        <input type="checkbox" name="viewers[]" value="{{ $u['id'] }}" @checked(in_array($u['id'], $viewerIds, true)) @disabled(! $isAdmin)> {{ $u['name'] }}
                    </label></div>
                @endforeach
            </div>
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
            <script src="{{ url('plugin/netmap-l2l3') }}?asset=picker&v={{ $version }}"></script>
            <script>
            (function () {
                var T = @js($pickerT);
                document.querySelectorAll('.netmap-pd').forEach(function (box) {
                    box.addEventListener('toggle', function () {
                        if (!box.open || box.dataset.done) return;
                        box.dataset.done = 1;
                        var body = box.querySelector('.netmap-body'); body.style.display = '';
                        NetmapPicker.mount(body, {url: @js(url('plugin/netmap-l2l3')), device: box.dataset.device, admin: @js($isAdmin), T: T, form: true,
                            onSummary: function (t) { box.querySelector('.netmap-sum').textContent = t; }});
                    });
                });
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
