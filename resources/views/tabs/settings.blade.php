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
            @if($isAdmin)
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> {{ $t('settings.save') }}</button>
            @else
                <p class="text-muted">{{ $t('updates.admin_only') }}</p>
            @endif
        </form>
    </div>
</div>
