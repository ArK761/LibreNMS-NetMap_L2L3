@if($update['running'])
<script>
    (function () {
        var url = @js(url('plugin/netmap-l2l3').'?tab=updates&poll=update');
        var timer = setInterval(function () {
            fetch(url, {credentials: 'same-origin', headers: {'Accept': 'application/json'}})
                .then(function (r) { return r.json(); })
                .then(function (d) { if (!d.running) { clearInterval(timer); window.location.reload(); } })
                .catch(function () {});
        }, 3000);
    })();
</script>
@endif

@if($status === 'update_failed')
    <div class="alert alert-danger">{{ $t('updates.done_error') }}</div>
@endif

<div class="panel panel-default">
    <div class="panel-body">
        <table class="table table-condensed" style="max-width: 700px">
            <tr>
                <th style="width: 40%">{{ $t('updates.installed') }}</th>
                <td><code>{{ $installed['version'] }}</code> <small class="text-muted">{{ substr($installed['reference'], 0, 7) }}</small></td>
            </tr>
            <tr>
                <th>{{ $t('updates.latest') }}</th>
                <td>
                    @if(! empty($latest['error']))
                        <span class="text-warning">
                            {{ $latest['error'] === 'disabled' ? $t('updates.disabled') : $t('updates.error').': '.$latest['error'] }}
                        </span>
                    @else
                        <a href="{{ $latest['url'] }}" target="_blank"><code>{{ $latest['version'] }}</code></a>
                        <small class="text-muted">{{ substr($latest['reference'], 0, 7) }}
                            @if($latest['date']) · {{ \Illuminate\Support\Carbon::parse($latest['date'])->format('d.m.Y H:i') }} @endif
                        </small>
                    @endif
                </td>
            </tr>
        </table>

        @if($update['running'])
            <div class="alert alert-info"><i class="fa fa-spinner fa-spin"></i> {{ $t('updates.running_quiet') }}</div>
        @elseif($available)
            <div class="alert alert-success">
                <h4 style="margin-top: 0"><i class="fa fa-bell"></i> {{ $t('updates.available') }}</h4>
                @if($latest['notes'] !== '')
                    <p><strong>{{ $t('updates.changes') }}:</strong></p>
                    <pre style="white-space: pre-wrap; max-height: 200px; overflow: auto">{{ $latest['notes'] }}</pre>
                @endif
                @if($isAdmin)
                    <form method="post" action="{{ url('plugin/netmap-l2l3') }}?tab=updates"
                          onsubmit="return confirm(@js($t('updates.confirm')))" style="display: inline">
                        @csrf
                        <input type="hidden" name="action" value="update">
                        <button type="submit" class="btn btn-success"><i class="fa fa-cloud-download"></i> {{ $t('updates.update') }}</button>
                    </form>
                @else
                    <p class="text-muted">{{ $t('updates.admin_only') }}</p>
                @endif
            </div>
        @elseif(empty($latest['error']))
            <div class="alert alert-success" style="max-width: 700px"><i class="fa fa-check"></i> {{ $t('updates.up_to_date') }}</div>
        @endif

        @if($isAdmin && ! $update['running'])
            <form method="post" action="{{ url('plugin/netmap-l2l3') }}?tab=updates" style="display: inline">
                @csrf
                <input type="hidden" name="action" value="check">
                <button type="submit" class="btn btn-default"><i class="fa fa-refresh"></i> {{ $t('updates.check') }}</button>
            </form>
        @endif
    </div>
</div>

@if(! empty($history))
<div class="panel panel-default">
    <div class="panel-heading">{{ $t('updates.history') }}</div>
    <table class="table table-condensed">
        @foreach($history as $h)
            <tr>
                <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($h['time'])->format('d.m.Y H:i') }}</td>
                <td><code>{{ $h['from'] }}</code> → <code>{{ $h['to'] }}</code></td>
                <td>
                    @if($h['running']) <span class="label label-info">{{ $t('updates.state_running') }}</span>
                    @elseif($h['exit'] === 0) <span class="label label-success">{{ $t('updates.state_ok') }}</span>
                    @else <span class="label label-danger">{{ $t('updates.state_error') }}</span> @endif
                </td>
                <td><details><summary>{{ $t('updates.log') }}</summary><pre style="max-height: 250px; overflow: auto">{{ $h['log'] }}</pre></details></td>
            </tr>
        @endforeach
    </table>
</div>
@endif
