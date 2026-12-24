@php
    $t = fn ($k) => \ArK761\NetMapL2L3\Support\T::get($k);
    $base = url('plugin/netmap-l2l3');
@endphp
<p class="text-muted">{{ $t('backups.hint') }}</p>

<form method="post" action="{{ $base }}?tab=backups" class="form-inline" style="margin-bottom: 15px">
    @csrf
    <input type="hidden" name="action" value="backup_now">
    <input type="text" name="note" maxlength="120" class="form-control" style="width: 320px" placeholder="{{ $t('backups.note_ph') }}">
    <button class="btn btn-primary"><i class="fa fa-save"></i> {{ $t('backups.now') }}</button>
</form>

@if($view)
    <div class="panel panel-info">
        <div class="panel-heading"><strong>{{ $t('backups.cfg') }}</strong> ({{ $view['id'] }})
            <a class="pull-right" href="{{ $base }}?tab=backups">✕</a></div>
        <div class="panel-body">
            <h5><strong>{{ $t('backups.diff') }}</strong></h5>
            @php $d = $view['diff']; $any = false; @endphp
            <ul>
                @foreach(['locations' => 'locs', 'bundles' => 'buns'] as $part => $lbl)
                    @if($d[$part]['add'])<li>{{ $t('backups.'.$lbl) }} – {{ $t('backups.added') }}: {{ implode(', ', $d[$part]['add']) }}</li>@php $any = true; @endphp @endif
                    @if($d[$part]['del'])<li>{{ $t('backups.'.$lbl) }} – {{ $t('backups.removed') }}: {{ implode(', ', $d[$part]['del']) }}</li>@php $any = true; @endphp @endif
                    @if($d[$part]['chg'])<li>{{ $t('backups.'.$lbl) }} – {{ $t('backups.changed') }}: {{ implode(', ', $d[$part]['chg']) }}</li>@php $any = true; @endphp @endif
                @endforeach
                @if($d['groups']['now'] !== $d['groups']['then'])<li>{{ $t('backups.grp') }}: {{ $d['groups']['now'] }} → {{ $d['groups']['then'] }}</li>@php $any = true; @endphp @endif
                @if($d['positions']['moved'])<li>{{ $d['positions']['moved'] }} {{ $t('backups.moved') }}</li>@php $any = true; @endphp @endif
                @foreach(['manual_links' => 'lnks', 'manual_nodes' => 'objs'] as $part => $lbl)
                    @if(! empty($d[$part]['add']))<li>{{ $t('backups.'.$lbl) }} – {{ $t('backups.added') }}: {{ implode('; ', $d[$part]['add']) }}</li>@php $any = true; @endphp @endif
                    @if(! empty($d[$part]['del']))<li>{{ $t('backups.'.$lbl) }} – {{ $t('backups.removed') }}: {{ implode('; ', $d[$part]['del']) }}</li>@php $any = true; @endphp @endif
                    @if(! empty($d[$part]['chg']))<li>{{ $t('backups.'.$lbl) }} – {{ $t('backups.changed') }}: {{ implode('; ', $d[$part]['chg']) }}</li>@php $any = true; @endphp @endif
                @endforeach
                @if(! isset($d['manual_links']))<li class="text-muted">{{ $t('backups.no_manual') }}</li>@endif
                @if(! $any)<li>{{ $t('backups.same') }}</li>@endif
            </ul>
            <pre style="max-height: 460px; overflow: auto">{{ json_encode($view['cfg'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
        </div>
    </div>
@endif

<table class="table table-condensed table-hover">
    <thead><tr><th>{{ $t('backups.when') }}</th><th>{{ $t('backups.who') }}</th><th>{{ $t('backups.what') }}</th><th>{{ $t('backups.note') }}</th><th></th></tr></thead>
    <tbody>
    @forelse($items as $h)
        <tr class="{{ $view && $view['id'] === $h['id'] ? 'info' : '' }}">
            <td>{{ $h['at'] }}</td>
            <td>{{ $h['kind'] === 'personal' ? $t('backups.personal').': '.$h['who'] : $h['who'] }}</td>
            <td>{{ $h['loc'] }} {{ $t('backups.loc') }}, {{ $h['bun'] }} {{ $t('backups.bun') }}, {{ $h['grp'] }} {{ $t('backups.grp') }}, {{ $h['pos'] }} {{ $t('map.hist_pos') }}@if(($h['lnk'] ?? null) !== null), {{ $h['lnk'] }} {{ $t('map.hist_lnk') }}, {{ $h['obj'] }} {{ $t('map.hist_obj') }}@endif</td>
            <td>{{ ($h['note'] ?? '') === '*' ? $t('backups.manual') : ($h['note'] ?? '') }}</td>
            <td class="text-nowrap">
                <a class="btn btn-default btn-xs" href="{{ $base }}?tab=backups&view={{ $h['id'] }}"><i class="fa fa-eye"></i> {{ $t('backups.show') }}</a>
                <a class="btn btn-default btn-xs" href="{{ $base }}?tab=backups&download={{ $h['id'] }}"><i class="fa fa-download"></i> {{ $t('backups.dl') }}</a>
                <form method="post" action="{{ $base }}?tab=backups" style="display: inline" onsubmit="return confirm(@js($t('backups.confirm')))">
                    @csrf
                    <input type="hidden" name="action" value="restore_history"><input type="hidden" name="id" value="{{ $h['id'] }}">
                    <button class="btn btn-warning btn-xs"><i class="fa fa-undo"></i> {{ $t('backups.restore') }}</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-muted">{{ $t('backups.empty') }}</td></tr>
    @endforelse
    </tbody>
</table>
