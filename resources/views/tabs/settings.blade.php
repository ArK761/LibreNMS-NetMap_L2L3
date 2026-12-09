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
            <h4>{{ $t('settings.devices') }} <small>(<span id="netmap-count">{{ count($selected) }}</span>)</small></h4>
            <p class="text-muted small">{{ $t('settings.devices_help') }}</p>
            <input type="search" id="netmap-filter" class="form-control" placeholder="{{ $t('settings.filter') }}" style="margin-bottom: 8px">
            <div id="netmap-devices" style="max-height: 340px; overflow: auto; border: 1px solid #ddd; padding: 6px 10px; margin-bottom: 15px">
                @foreach($deviceList as $d)
                    <div class="checkbox netmap-dev" data-name="{{ strtolower($d['name']) }}" style="margin: 2px 0">
                        <label>
                            <input type="checkbox" name="devices[]" value="{{ $d['id'] }}" @checked(in_array($d['id'], $selected, true)) @disabled(! $isAdmin)>
                            {{ $d['name'] }} <small class="text-muted">{{ $d['type'] }}</small>
                        </label>
                    </div>
                @endforeach
            </div>
            <script>
                (function () {
                    var f = document.getElementById('netmap-filter'), c = document.getElementById('netmap-count');
                    function count() { c.textContent = document.querySelectorAll('#netmap-devices input:checked').length; }
                    f.addEventListener('input', function () {
                        var q = f.value.toLowerCase();
                        document.querySelectorAll('.netmap-dev').forEach(function (e) { e.style.display = e.dataset.name.indexOf(q) < 0 ? 'none' : ''; });
                    });
                    document.getElementById('netmap-devices').addEventListener('change', count);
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
