@php
    $t = fn ($k, $r = []) => \ArK761\NetMapL2L3\Support\T::get($k, $r);
@endphp
@extends('layouts.librenmsv1')

@section('title', 'NetMapL2L3')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <h3 style="margin-top: 0">
                <i class="fa fa-sitemap"></i> NetMapL2L3
                <small>v{{ $version }}</small>
            </h3>

            @if($status === 'saved')
                <div class="alert alert-success">{{ $t('settings.saved') }}</div>
            @elseif($status === 'error')
                <div class="alert alert-danger">{{ $t('settings.rejected') }}: {{ implode(', ', $rejected) }}</div>
            @elseif($status === 'update_started')
                <div class="alert alert-info">{{ $t('updates.running') }}</div>
            @endif

            <ul class="nav nav-tabs" style="margin-bottom: 15px">
                @foreach($tabs as $name => $icon)
                    <li role="presentation" class="{{ $tab === $name ? 'active' : '' }}">
                        <a href="{{ url('plugin/netmap-l2l3') }}?tab={{ $name }}">
                            <i class="fa {{ $icon }} fa-fw"></i> {{ $t('tab.'.$name) }}
                        </a>
                    </li>
                @endforeach
            </ul>

            @include('netmap-l2l3::tabs.'.$tab)
        </div>
    </div>
</div>
@endsection
