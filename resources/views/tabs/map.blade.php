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
        <button class="btn btn-default" id="netmap-undo" title="{{ $t('map.undo_tip') }}"><i class="fa fa-undo"></i> {{ $t('map.undo') }}</button>
    </div>
    <select id="netmap-dev" class="form-control" style="display: inline-block; width: auto; margin-right: 8px" title="{{ $t('map.pick_device') }}">
        <option value="">{{ $t('map.pick_device') }}</option>
    </select>
    <label class="checkbox-inline"><input type="checkbox" id="netmap-ports"> {{ $t('map.show_ports') }}</label>
    <label class="checkbox-inline"><input type="checkbox" id="netmap-model"> {{ $t('map.show_model') }}</label>
    <label class="checkbox-inline" style="padding-left: 0">{{ $t('map.name_pos') }}
        <select id="netmap-namepos" class="form-control input-sm" style="display: inline-block; width: auto; height: 24px; padding: 0 4px">
            <option value="below">{{ $t('map.name_below') }}</option><option value="header">{{ $t('map.name_header') }}</option></select></label>
    <label class="checkbox-inline"><input type="checkbox" id="netmap-outside"> {{ $t('map.show_outside') }}</label>
    <label class="checkbox-inline" id="netmap-vlan-wrap"><input type="checkbox" id="netmap-vlan" checked> {{ $t('map.vlan_layer') }}</label>
    <span class="text-muted small" id="netmap-updated" style="margin-left: 10px"></span>
</div>

<p class="text-muted small" style="margin: 0 0 6px"><i class="fa fa-info-circle"></i> {{ $t('map.port_hint') }}</p>
<div id="netmap-align" style="margin-bottom: 8px">
    <div class="btn-group">
        <button class="btn btn-default btn-sm netmap-al" id="netmap-al-h" disabled title="{{ $t('map.align_h_tip') }}"><i class="fa fa-arrows-h"></i> {{ $t('map.align_h') }}</button>
        <button class="btn btn-default btn-sm netmap-al" id="netmap-al-v" disabled title="{{ $t('map.align_v_tip') }}"><i class="fa fa-arrows-v"></i> {{ $t('map.align_v') }}</button>
        <button class="btn btn-default btn-sm netmap-al3" id="netmap-di-h" disabled title="{{ $t('map.dist_h_tip') }}"><i class="fa fa-ellipsis-h"></i> {{ $t('map.dist_h') }}</button>
        <button class="btn btn-default btn-sm" id="netmap-del" disabled title="{{ $t('map.del_tip') }}"><i class="fa fa-trash"></i> {{ $t('map.del') }}</button>
        <button class="btn btn-default btn-sm netmap-al3" id="netmap-di-v" disabled title="{{ $t('map.dist_v_tip') }}"><i class="fa fa-ellipsis-v"></i> {{ $t('map.dist_v') }}</button>
    </div>
    @if($canEdit)
    <div class="btn-group">
        <button class="btn btn-default btn-sm" id="netmap-addobj" title="{{ $t('map.ed_addobj_tip') }}"><i class="fa fa-cloud"></i> {{ $t('map.ed_addobj') }}</button>
        <button class="btn btn-default btn-sm" id="netmap-adddev" title="{{ $t('map.ed_adddev_tip') }}"><i class="fa fa-plus-circle"></i> {{ $t('map.ed_adddev') }}</button>
        <button class="btn btn-default btn-sm" id="netmap-addlink" disabled title="{{ $t('map.ed_add_tip') }}"><i class="fa fa-link"></i> {{ $t('map.ed_add') }}</button>
        <button class="btn btn-default btn-sm" id="netmap-rmdev" disabled title="{{ $t('map.ed_rmdev_tip') }}"><i class="fa fa-minus-circle"></i> {{ $t('map.ed_rmdev') }}</button>
    </div>
    @endif
    <div class="btn-group">
        <button class="btn btn-default btn-sm" id="netmap-group" disabled title="{{ $t('map.ed_group_tip') }}"><i class="fa fa-object-group"></i> {{ $t('map.ed_group') }}</button>
        <button class="btn btn-default btn-sm" id="netmap-ungroup" disabled><i class="fa fa-object-ungroup"></i> {{ $t('map.ed_ungroup') }}</button>
        <button class="btn btn-default btn-sm" id="netmap-bundle" disabled title="{{ $t('map.bun_tip') }}"><i class="fa fa-th-list"></i> {{ $t('map.bun') }}</button>
        <button class="btn btn-default btn-sm" id="netmap-ungroup1" disabled title="{{ $t('map.ed_ungroup1_tip') }}"><i class="fa fa-sign-out"></i> {{ $t('map.ed_ungroup1') }}</button>
    </div>
    <div class="btn-group">
        <button class="btn btn-default btn-sm" id="netmap-loc-btn" title="{{ $t('map.loc_tip') }}"><i class="fa fa-building"></i> {{ $t('map.loc') }}</button>
    </div>
    <select id="netmap-locview" class="form-control input-sm" style="display: inline-block; width: auto; height: 30px"></select>
    <label class="checkbox-inline"><input type="checkbox" id="netmap-locshow"> {{ $t('map.loc_show_frames') }}</label>
    <label class="checkbox-inline"><input type="checkbox" id="netmap-locmark"> {{ $t('map.loc_mark') }}</label>
    <label class="checkbox-inline"><input type="checkbox" id="netmap-snap"> {{ $t('map.snap') }}</label>
    <label class="checkbox-inline"><input type="checkbox" id="netmap-showhidden"> {{ $t('map.ed_show_hidden') }}</label>
    <span class="text-muted small" id="netmap-selinfo" style="margin-left: 8px"></span>
    <button class="btn btn-default btn-sm pull-right" id="netmap-exp-btn" style="margin-left: 6px"><i class="fa fa-download"></i> {{ $t('map.exp') }}</button>
    <button class="btn btn-default btn-sm pull-right" id="netmap-diag-btn"><i class="fa fa-stethoscope"></i> {{ $t('map.diag') }}</button>
</div>
<div id="netmap-loc" class="panel panel-default" style="display: none">
    <div class="panel-heading"><button type="button" class="close" id="nl-close">&times;</button><strong>{{ $t('map.loc_title') }}</strong>
        <span class="text-muted small">{{ $t('map.loc_hint') }}</span></div>
    <div class="panel-body">
        <div class="form-inline" style="margin-bottom: 8px">
            <strong>{{ $t('map.loc_new') }}:</strong>
            <input id="nl-n0" class="form-control input-sm nl-n" maxlength="80" placeholder="{{ $t('map.loc_l0_ph') }}" style="width: 170px"> ›
            <input id="nl-n1" class="form-control input-sm nl-n" maxlength="80" placeholder="{{ $t('map.loc_l1_ph') }}" style="width: 150px"> ›
            <input id="nl-n2" class="form-control input-sm nl-n" maxlength="80" placeholder="{{ $t('map.loc_l2_ph') }}" style="width: 140px"> ›
            <input id="nl-n3" class="form-control input-sm nl-n" maxlength="80" placeholder="{{ $t('map.loc_l3_ph') }}" style="width: 150px">
            <label class="checkbox-inline"><input type="checkbox" id="nl-withsel" checked> {{ $t('map.loc_withsel') }}</label>
            <button class="btn btn-primary btn-sm" id="nl-add"><i class="fa fa-plus"></i> {{ $t('map.loc_add') }}</button>
            <button class="btn btn-default btn-sm" id="nl-librenms" title="{{ $t('map.loc_librenms_tip') }}"><i class="fa fa-magic"></i> {{ $t('map.loc_librenms') }}</button>
        </div>
        <div class="form-inline" style="margin-bottom: 8px">
            <strong>{{ $t('map.loc_selected') }} (<span id="nl-sel">0</span>):</strong>
            <select id="nl-target" class="form-control input-sm"></select>
            <button class="btn btn-default btn-sm" id="nl-assign"><i class="fa fa-sign-in"></i> {{ $t('map.loc_assign') }}</button>
            <button class="btn btn-default btn-sm" id="nl-unassign"><i class="fa fa-sign-out"></i> {{ $t('map.loc_unassign') }}</button>
        </div>
        <table class="table table-condensed" style="margin: 0"><thead><tr><th>{{ $t('map.loc_name') }}</th><th>{{ $t('map.loc_level') }}</th><th>{{ $t('map.loc_parent') }}</th><th>{{ $t('map.loc_color') }}</th><th>{{ $t('map.loc_count') }}</th><th></th><th></th></tr></thead>
            <tbody id="nl-list"></tbody></table>
    </div>
</div>
<div id="netmap-bun" class="panel panel-default" style="display: none">
    <div class="panel-heading"><button type="button" class="close" id="nb-close">&times;</button><strong id="nb-title"></strong> <span class="text-muted" id="nb-sides"></span></div>
    <div class="panel-body">
        <div class="form-inline" style="margin-bottom: 8px">
            <strong>{{ $t('map.bun_name') }}:</strong> <input id="nb-name" class="form-control input-sm" maxlength="80" placeholder="{{ $t('map.bun_name_ph') }}" style="width: 220px">
            <input type="color" id="nb-color" value="#6f42c1" style="width: 36px; height: 28px; padding: 0; border: 0" title="{{ $t('map.loc_color') }}">
            <label class="checkbox-inline"><input type="checkbox" id="nb-open"> {{ $t('map.bun_open') }}</label>
            <label class="checkbox-inline"><input type="checkbox" id="nb-edge"> {{ $t('map.bun_edge') }}</label>
        </div>
        <div id="nb-sidesel" style="margin-bottom: 8px; display: none"></div>
        <div id="nb-lags" style="margin-bottom: 8px"></div>
        <div class="form-inline" style="margin-bottom: 8px"><strong>{{ $t('map.bun_bend') }}:</strong> <input type="range" id="nb-bend" min="-100" max="100" value="0" style="width: 200px; display: inline-block; vertical-align: middle"></div>
        <div style="margin-bottom: 4px"><strong>{{ $t('map.bun_members') }}</strong> <span class="text-muted small">{{ $t('map.bun_members_hint') }}</span></div>
        <div style="margin-bottom: 4px"><a href="#" id="nb-all" class="small">{{ $t('map.bun_all') }}</a> · <a href="#" id="nb-none" class="small">{{ $t('map.bun_none_all') }}</a>@if($canEdit) · <a href="#" id="nb-delall" class="small text-danger"><i class="fa fa-trash"></i> {{ $t('map.bun_delall') }}</a>@endif</div>
        <div id="nb-members" style="max-height: 180px; overflow: auto; margin-bottom: 8px"></div>
        @if($canEdit)
        <div class="form-inline" id="nb-new" style="margin-bottom: 8px; padding: 6px; background: #f6f6f6; border-radius: 3px">
            <strong>{{ $t('map.bun_newlink') }}:</strong>
            <select id="nb-na" class="form-control input-sm"></select> <input id="nb-npa" list="nb-la" class="form-control input-sm" placeholder="{{ $t('map.ed_port_ph') }}" style="width: 150px">
            ⇄ <select id="nb-nb" class="form-control input-sm"></select> <input id="nb-npb" list="nb-lb" class="form-control input-sm" placeholder="{{ $t('map.ed_port_ph') }}" style="width: 150px">
            <input id="nb-nsp" class="form-control input-sm" placeholder="Gbit/s" style="width: 70px" title="{{ $t('map.ed_speed') }}">
            <datalist id="nb-la"></datalist><datalist id="nb-lb"></datalist>
            <button type="button" class="btn btn-default btn-sm" id="nb-nadd"><i class="fa fa-plus"></i> {{ $t('map.bun_nadd') }}</button>
        </div>
        @endif
        <button class="btn btn-danger btn-sm" id="nb-delete"><i class="fa fa-trash"></i> {{ $t('map.bun_delete') }}</button>
    </div>
</div>
@if($canEdit)
<div id="netmap-hist" class="panel panel-default" style="display: none">
    <div class="panel-heading"><button type="button" class="close" id="nh-close">&times;</button><strong>{{ $t('map.hist') }}</strong> <span class="text-muted small">{{ $t('map.hist_hint') }}</span></div>
    <div class="panel-body" id="nh-body" style="max-height: 320px; overflow: auto"></div>
</div>
@endif
<div id="netmap-exp" class="panel panel-default" style="display: none">
    <div class="panel-heading"><button type="button" class="close" id="nx-close">&times;</button><strong>{{ $t('map.exp_title') }}</strong></div>
    <div class="panel-body form-inline">
        <label class="radio-inline"><input type="radio" name="nx-f" value="png" checked> PNG</label>
        <label class="radio-inline"><input type="radio" name="nx-f" value="svg"> SVG</label>
        <label class="radio-inline"><input type="radio" name="nx-f" value="pdf"> PDF</label>
        <label class="radio-inline"><input type="radio" name="nx-f" value="json"> JSON</label>
        <label class="radio-inline"><input type="radio" name="nx-f" value="drawio"> draw.io</label>
        <span id="nx-png" style="margin-left: 16px">{{ $t('map.exp_scale') }}
            <select id="nx-scale" class="form-control input-sm"><option value="1">1×</option><option value="2" selected>2×</option><option value="3">3×</option><option value="4">4×</option></select></span>
        <span id="nx-pdf" style="margin-left: 16px; display: none">{{ $t('map.exp_paper') }}
            <select id="nx-paper" class="form-control input-sm"><option value="a4">A4</option><option value="a3" selected>A3</option><option value="a2">A2</option><option value="a1">A1</option><option value="a0">A0</option><option value="custom">{{ $t('map.exp_custom') }}</option></select>
            <span id="nx-custom" style="display: none"><input id="nx-w" type="number" min="50" max="5000" value="1000" class="form-control input-sm" style="width: 80px"> × <input id="nx-h" type="number" min="50" max="5000" value="700" class="form-control input-sm" style="width: 80px"> mm</span>
            <select id="nx-orient" class="form-control input-sm"><option value="auto">{{ $t('map.exp_auto') }}</option><option value="landscape">{{ $t('map.exp_land') }}</option><option value="portrait">{{ $t('map.exp_port') }}</option></select></span>
        <label class="checkbox-inline" style="margin-left: 16px"><input type="checkbox" id="nx-sel"> {{ $t('map.exp_sel') }}</label>
        <button class="btn btn-primary btn-sm" id="nx-go" style="margin-left: 16px"><i class="fa fa-download"></i> {{ $t('map.exp_go') }}</button>
        <div class="text-muted small" style="margin-top: 6px">{{ $t('map.exp_hint') }}</div>
    </div>
</div>
<div id="netmap-diag" class="panel panel-default" style="display: none">
    <div class="panel-heading">
        <strong>{{ $t('map.diag_title') }}</strong>
        <span class="pull-right">
            <button class="btn btn-primary btn-xs" id="netmap-diag-copy"><i class="fa fa-clipboard"></i> {{ $t('map.diag_copy') }}</button>
            <button class="btn btn-default btn-xs" id="netmap-diag-close">&times;</button>
        </span>
    </div>
    <div class="panel-body"><textarea id="netmap-diag-text" class="form-control" readonly rows="16" style="font-family: monospace; font-size: 12px; white-space: pre"></textarea></div>
</div>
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

<style>
    #netmap-edge { margin-bottom: 10px; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
    #netmap-edge .ne-col { display: inline-block; vertical-align: top; box-sizing: border-box; padding: 0 10px; }
    #netmap-edge .form-group { margin-bottom: 6px; }
    #netmap-edge label { font-weight: normal; margin-bottom: 1px; }
    #netmap-dlg-bg { position: fixed; inset: 0; background: rgba(0,0,0,.35); z-index: 1050; }
    #netmap-dlg { position: fixed; top: 60px; left: 50%; transform: translateX(-50%); width: 720px; max-width: 96vw; max-height: calc(100vh - 90px); overflow: auto; z-index: 1051; }
    .netmap-plist { height: 210px; overflow: auto; border: 1px solid #ddd; padding: 4px 6px; font-size: 12px; }
    .netmap-plist label { display: block; font-weight: normal; margin: 0; white-space: nowrap; }
</style>
<div id="netmap-edge" class="panel panel-default" style="display: none">
    <div class="panel-heading" style="padding: 6px 10px">
        <button type="button" class="close" id="netmap-edge-close">&times;</button>
        <strong>{{ $t('map.ed_look') }}</strong> <span class="text-muted" id="netmap-edge-title"></span>
    </div>
    <div class="panel-body" style="padding: 8px 4px">
        <div class="ne-col" style="width: 38%; min-width: 300px">
            <div style="margin-bottom: 6px"><strong>{{ $t('map.ed_ports') }}</strong> <span class="text-muted small" id="ne-pinfo"></span></div>
            <div id="ne-agg" style="margin-bottom: 6px"></div>
            <div id="ne-prows" style="display: flex; flex-direction: column">
                <div class="form-group" id="ne-ra" style="order: 1"><label id="ne-pa-name"></label>
                    <input class="form-control input-sm" id="ne-pa" list="ne-pa-list" autocomplete="off"><datalist id="ne-pa-list"></datalist>
                    <div class="small text-muted" id="ne-pa-desc"></div></div>
                <div style="text-align: center; margin: -2px 0 4px; order: 2"><button class="btn btn-default btn-xs" id="ne-par" title="{{ $t('map.ed_par_tip') }}"></button> <a href="#" class="small" id="ne-par-auto">{{ $t('map.ed_auto') }}</a></div>
                <div class="form-group" id="ne-rb" style="order: 3"><label id="ne-pb-name"></label>
                    <input class="form-control input-sm" id="ne-pb" list="ne-pb-list" autocomplete="off"><datalist id="ne-pb-list"></datalist>
                    <div class="small text-muted" id="ne-pb-desc"></div></div>
            </div>
            <div id="ne-pbtns" style="margin-bottom: 6px">
                <button class="btn btn-default btn-xs" id="ne-pfind"><i class="fa fa-search"></i> {{ $t('map.ed_pfind') }}</button>
                <button class="btn btn-primary btn-xs" id="ne-psave"><i class="fa fa-save"></i> {{ $t('map.ed_save') }}</button>
            </div>
            <div class="small" id="ne-wansug" style="margin-bottom: 6px"></div>
            <div class="small text-danger" id="ne-perr"></div>
            <div style="margin-bottom: 8px"><label class="small" style="display:block;margin-bottom:2px">{{ $t('map.bun') }}</label>
                <select class="form-control input-sm" id="ne-bun"></select>
                <button class="btn btn-default btn-xs" id="ne-mkbun" style="margin-top: 4px"><i class="fa fa-th-list"></i> {{ $t('map.bun_this') }}</button></div>
        </div>
        <div class="ne-col" style="width: 30%; min-width: 260px">
            <div class="form-group"><label>{{ $t('map.ed_shape') }}</label>
                <select class="form-control input-sm" id="ne-shape">
                    <option value="straight">{{ $t('map.ed_straight') }}</option>
                    <option value="arc">{{ $t('map.ed_arc') }}</option>
                    <option value="elbow_h">{{ $t('map.ed_elbow_h') }}</option>
                    <option value="elbow_v">{{ $t('map.ed_elbow_v') }}</option>
                </select></div>
            <div class="form-group" id="ne-bend-wrap"><label>{{ $t('map.ed_bend') }} <span class="text-muted small">({{ $t('map.ed_bend_tip') }})</span></label>
                <div style="display: flex; gap: 6px; align-items: center"><input type="range" id="ne-bend" min="-100" max="100" step="1" style="flex: 1">
                <button class="btn btn-default btn-xs" id="ne-flip" title="{{ $t('map.ed_flip') }}">&#8644; {{ $t('map.ed_flip') }}</button></div></div>
            <div class="form-group"><label>{{ $t('map.ed_width') }}: <span id="ne-width-v"></span></label>
                <input type="range" id="ne-width" min="1" max="20" step="0.5"></div>
            <div class="form-group"><label>{{ $t('map.ed_color') }}</label>
                <div><input type="color" id="ne-color" style="width: 60px; height: 26px; padding: 0; vertical-align: middle">
                <button class="btn btn-default btn-xs" id="ne-color-auto">{{ $t('map.ed_auto') }}</button></div></div>
        </div>
        <div class="ne-col" style="width: 28%; min-width: 240px">
            <div class="form-group"><label>{{ $t('map.ed_wan') }}</label>
                <select class="form-control input-sm" id="ne-wan">
                    <option value="">{{ $t('map.ed_wan_int') }}</option>
                    <option value="ext">{{ $t('map.ed_wan_ext') }}</option>
                    <option value="hyb">{{ $t('map.ed_wan_hyb') }}</option>
                </select></div>
            <div class="form-group" style="display: flex; gap: 6px">
                <div style="flex: 1"><label>{{ $t('map.ed_dash') }}</label>
                    <select class="form-control input-sm" id="ne-dash">
                        <option value="solid">{{ $t('map.ed_solid') }}</option>
                        <option value="dashed">{{ $t('map.ed_dashed') }}</option>
                        <option value="dotted">{{ $t('map.ed_dotted') }}</option>
                    </select></div>
                <div style="flex: 1"><label>{{ $t('map.ed_arrows') }}</label>
                    <select class="form-control input-sm" id="ne-arrows">
                        <option value="none">{{ $t('map.ed_arr_none') }}</option>
                        <option value="to">→</option>
                        <option value="from">←</option>
                        <option value="both">↔</option>
                    </select></div>
            </div>
            <div class="form-group"><label>{{ $t('map.ed_label') }}</label>
                <input type="text" class="form-control input-sm" id="ne-label" maxlength="80" placeholder="{{ $t('map.ed_label_ph') }}">
                <label class="small"><input type="checkbox" id="ne-nolabel"> {{ $t('map.ed_nolabel') }}</label></div>
            <div style="display: flex; flex-wrap: wrap; gap: 4px">
                <button class="btn btn-default btn-xs" id="ne-reset"><i class="fa fa-undo"></i> {{ $t('map.ed_reset') }}</button>
                <button class="btn btn-default btn-xs" id="ne-hide"></button>
                <button class="btn btn-default btn-xs" id="ne-impact"><i class="fa fa-bolt"></i> {{ $t('map.impact_link') }}</button>
                @if($canEdit)
                <button class="btn btn-default btn-xs" id="ne-edit"><i class="fa fa-pencil"></i> {{ $t('map.ed_edit') }}</button>
                <button class="btn btn-danger btn-xs" id="ne-delete"><i class="fa fa-trash"></i> {{ $t('map.ed_delete') }}</button>
                @endif
            </div>
        </div>
    </div>
</div>
<div id="netmap-wrap" style="display: flex; gap: 10px">
    <div id="netmap-msg" class="alert alert-warning"></div>
    @if($canEdit)
    <div id="netmap-obj" class="panel panel-default" style="display: none; position: absolute; top: 8px; left: 8px; z-index: 6; width: 270px; box-shadow: 0 2px 8px rgba(0,0,0,.2)">
        <div class="panel-heading" style="padding: 6px 10px">
            <button type="button" class="close" id="no-close">&times;</button>
            <strong>{{ $t('map.ed_obj_look') }}</strong>
        </div>
        <div class="panel-body" style="padding: 8px 10px">
            <div class="form-group" style="margin-bottom: 6px"><label style="font-weight: normal">{{ $t('map.ed_obj_name') }}</label><input class="form-control input-sm" id="no-name" maxlength="128"></div>
            <div class="form-group" style="margin-bottom: 6px"><label style="font-weight: normal">{{ $t('map.ed_obj_kind') }}</label>
                <select class="form-control input-sm" id="no-kind">
                    <option value="cloud">{{ $t('map.ed_k_cloud') }}</option><option value="internet">{{ $t('map.ed_k_internet') }}</option><option value="firewall">{{ $t('map.ed_k_firewall') }}</option><option value="router">{{ $t('map.ed_k_router') }}</option><option value="server">{{ $t('map.ed_k_server') }}</option><option value="switch">{{ $t('map.ed_k_switch') }}</option><option value="ap">{{ $t('map.ed_k_ap') }}</option><option value="pc">{{ $t('map.ed_k_pc') }}</option><option value="laptop">{{ $t('map.ed_k_laptop') }}</option><option value="phone">{{ $t('map.ed_k_phone') }}</option><option value="printer">{{ $t('map.ed_k_printer') }}</option><option value="camera">{{ $t('map.ed_k_camera') }}</option><option value="storage">{{ $t('map.ed_k_storage') }}</option><option value="database">{{ $t('map.ed_k_database') }}</option><option value="ups">{{ $t('map.ed_k_ups') }}</option><option value="building">{{ $t('map.ed_k_building') }}</option><option value="loadbalancer">{{ $t('map.ed_k_loadbalancer') }}</option><option value="vpn">{{ $t('map.ed_k_vpn') }}</option><option value="users">{{ $t('map.ed_k_users') }}</option><option value="serverinfra">{{ $t('map.ed_k_serverinfra') }}</option><option value="other">{{ $t('map.ed_k_other') }}</option>
                </select></div>
            <div class="form-group" style="margin-bottom: 6px"><label style="font-weight: normal">{{ $t('map.ed_obj_w') }}: <span id="no-w-v"></span></label><input type="range" id="no-w" min="30" max="1000" step="2"></div>
            <div class="form-group" style="margin-bottom: 6px"><label style="font-weight: normal">{{ $t('map.ed_obj_h') }}: <span id="no-h-v"></span></label><input type="range" id="no-h" min="20" max="800" step="2"></div>
            <div class="form-group" style="margin-bottom: 6px"><label style="font-weight: normal">{{ $t('map.ed_color') }}</label>
                <div><input type="color" id="no-color" style="width: 60px; height: 26px; padding: 0; vertical-align: middle">
                <button class="btn btn-default btn-xs" id="no-color-auto">{{ $t('map.ed_auto') }}</button>
                <button class="btn btn-default btn-xs" id="no-size-auto">{{ $t('map.ed_obj_size_auto') }}</button></div></div>
        </div>
    </div>
    @endif
    <div id="netmap-canvas" style="flex: 1; min-width: 0"></div>
    <div id="netmap-side" class="panel panel-default" style="display: none; width: 400px; margin: 0; max-height: calc(100vh - 260px); overflow: auto">
        <div class="panel-heading">
            <button type="button" class="close" id="netmap-side-close">&times;</button>
            <strong id="netmap-side-title"></strong>
            <div class="small text-muted" id="netmap-side-sum"></div>
            <a class="btn btn-default btn-xs" id="netmap-side-open" href="#" style="margin-top: 4px"><i class="fa fa-external-link"></i> {{ $t('map.open_device') }}</a>
            <button class="btn btn-default btn-xs" id="netmap-side-impact" style="margin-top: 4px"><i class="fa fa-bolt"></i> {{ $t('map.impact_dev') }}</button>
        </div>
        <div class="panel-body" id="netmap-side-body"></div>
    </div>
</div>

@if($canEdit)
<div id="netmap-dlg-bg" style="display: none"></div>
<div id="netmap-dlg" class="panel panel-default" style="display: none">
    <div class="panel-heading"><button type="button" class="close" id="nd-close">&times;</button><strong id="nd-title"></strong></div>
    <div class="panel-body">
        <div class="form-group">
            <label class="radio-inline"><input type="radio" name="nd-kind" value="link" checked> {{ $t('map.ed_k_link') }}</label>
            <label class="radio-inline"><input type="radio" name="nd-kind" value="lag"> {{ $t('map.ed_k_lag') }}</label>
        </div>
        <div id="nd-link">
            <div class="row">
                <div class="col-sm-6"><label id="nd-a-name1"></label><input class="form-control input-sm" id="nd-a-port" list="nd-a-list" placeholder="{{ $t('map.ed_port_ph') }}"><datalist id="nd-a-list"></datalist></div>
                <div class="col-sm-6"><label id="nd-b-name1"></label><input class="form-control input-sm" id="nd-b-port" list="nd-b-list" placeholder="{{ $t('map.ed_port_ph') }}"><datalist id="nd-b-list"></datalist></div>
            </div>
        </div>
        <div id="nd-lag" style="display: none">
            <div class="form-group" style="max-width: 240px"><label>{{ $t('map.ed_lag_name') }}</label><input class="form-control input-sm" id="nd-label" maxlength="64" placeholder="Po5"></div>
            <div class="row">
                <div class="col-sm-6"><label id="nd-a-name2"></label>
                    <input class="form-control input-sm" id="nd-a-filter" placeholder="{{ $t('map.ed_filter') }}" style="margin-bottom: 4px">
                    <div class="netmap-plist" id="nd-a-members"></div>
                    <input class="form-control input-sm" id="nd-a-extra" placeholder="{{ $t('map.ed_extra_ph') }}" style="margin-top: 4px"></div>
                <div class="col-sm-6"><label id="nd-b-name2"></label>
                    <input class="form-control input-sm" id="nd-b-filter" placeholder="{{ $t('map.ed_filter') }}" style="margin-bottom: 4px">
                    <div class="netmap-plist" id="nd-b-members"></div>
                    <input class="form-control input-sm" id="nd-b-extra" placeholder="{{ $t('map.ed_extra_ph') }}" style="margin-top: 4px"></div>
            </div>
        </div>
        <div class="row" style="margin-top: 8px">
            <div class="col-sm-4"><label id="nd-speed-l">{{ $t('map.ed_speed') }}</label>
                <select class="form-control input-sm" id="nd-speed">
                    <option value="">?</option><option value="1e9">1G</option><option value="1e10">10G</option><option value="2.5e10">25G</option>
                    <option value="4e10">40G</option><option value="1e11">100G</option><option value="2e11">200G</option><option value="4e11">400G</option>
                </select></div>
            <div class="col-sm-8"><label>{{ $t('map.ed_note') }}</label><input class="form-control input-sm" id="nd-note" maxlength="255"></div>
        </div>
        <div class="small text-muted" id="nd-sum" style="margin-top: 6px"></div>
        <div class="text-danger" id="nd-err" style="margin-top: 6px"></div>
        <div style="margin-top: 10px; text-align: right">
            <button class="btn btn-default" id="nd-cancel">{{ $t('map.ed_cancel') }}</button>
            <button class="btn btn-primary" id="nd-save"><i class="fa fa-save"></i> {{ $t('map.ed_save') }}</button>
        </div>
    </div>
</div>
<div id="netmap-odlg" class="panel panel-default" style="position: fixed; top: 60px; left: 50%; transform: translateX(-50%); width: 460px; max-width: 96vw; z-index: 1051; display: none">
    <div class="panel-heading"><button type="button" class="close" id="nod-close">&times;</button><strong id="nod-title">{{ $t('map.ed_addobj') }}</strong></div>
    <div class="panel-body">
        <div class="form-group"><label>{{ $t('map.ed_obj_kind') }}</label>
            <select class="form-control input-sm" id="nod-kind">
                <option value="cloud">{{ $t('map.ed_k_cloud') }}</option><option value="internet">{{ $t('map.ed_k_internet') }}</option><option value="firewall">{{ $t('map.ed_k_firewall') }}</option><option value="router">{{ $t('map.ed_k_router') }}</option><option value="server">{{ $t('map.ed_k_server') }}</option><option value="switch">{{ $t('map.ed_k_switch') }}</option><option value="ap">{{ $t('map.ed_k_ap') }}</option><option value="pc">{{ $t('map.ed_k_pc') }}</option><option value="laptop">{{ $t('map.ed_k_laptop') }}</option><option value="phone">{{ $t('map.ed_k_phone') }}</option><option value="printer">{{ $t('map.ed_k_printer') }}</option><option value="camera">{{ $t('map.ed_k_camera') }}</option><option value="storage">{{ $t('map.ed_k_storage') }}</option><option value="database">{{ $t('map.ed_k_database') }}</option><option value="ups">{{ $t('map.ed_k_ups') }}</option><option value="building">{{ $t('map.ed_k_building') }}</option><option value="loadbalancer">{{ $t('map.ed_k_loadbalancer') }}</option><option value="vpn">{{ $t('map.ed_k_vpn') }}</option><option value="users">{{ $t('map.ed_k_users') }}</option><option value="serverinfra">{{ $t('map.ed_k_serverinfra') }}</option><option value="other">{{ $t('map.ed_k_other') }}</option>
            </select></div>
        <div class="form-group"><label>{{ $t('map.ed_obj_name') }}</label><input class="form-control input-sm" id="nod-name" maxlength="128" placeholder="{{ $t('map.ed_obj_name_ph') }}"></div>
        <div class="form-group"><label>IP <span class="text-muted small">({{ $t('map.ed_optional') }})</span></label><input class="form-control input-sm" id="nod-ip" maxlength="15"></div>
        <div class="form-group"><label>{{ $t('map.ed_note') }}</label><textarea class="form-control input-sm" id="nod-note" rows="2" maxlength="1000"></textarea></div>
        <div class="text-danger" id="nod-err"></div>
        <div style="margin-top: 10px; display: flex; justify-content: space-between">
            <button class="btn btn-danger" id="nod-delete" style="visibility: hidden"><i class="fa fa-trash"></i> {{ $t('map.ed_obj_delete') }}</button>
            <span><button class="btn btn-default" id="nod-cancel">{{ $t('map.ed_cancel') }}</button>
            <button class="btn btn-primary" id="nod-save"><i class="fa fa-save"></i> {{ $t('map.ed_save') }}</button></span>
        </div>
    </div>
</div>
<div id="netmap-ddlg" class="panel panel-default" style="position: fixed; top: 60px; left: 50%; transform: translateX(-50%); width: 560px; max-width: 96vw; z-index: 1051; display: none">
    <div class="panel-heading"><button type="button" class="close" id="ndd-close">&times;</button><strong>{{ $t('map.ed_adddev') }}</strong></div>
    <div class="panel-body">
        <input class="form-control input-sm" id="ndd-filter" placeholder="{{ $t('map.ed_dev_filter') }}" style="margin-bottom: 6px">
        <div class="netmap-plist" id="ndd-list" style="height: 320px"></div>
        <div class="small text-muted" id="ndd-sum" style="margin-top: 6px"></div>
        <div style="margin-top: 10px; text-align: right">
            <button class="btn btn-default" id="ndd-cancel">{{ $t('map.ed_cancel') }}</button>
            <button class="btn btn-primary" id="ndd-save"><i class="fa fa-plus"></i> {{ $t('map.ed_adddev_go') }}</button>
        </div>
    </div>
</div>
@endif

<script src="{{ url('plugin/netmap-l2l3') }}?asset=vis&v={{ $version }}"></script>
<script src="{{ url('plugin/netmap-l2l3') }}?asset=picker&v={{ $version }}"></script>
<script src="{{ url('plugin/netmap-l2l3') }}?asset=export&v={{ $version }}"></script>
<script>
(function () {
    var URL = @js(url('plugin/netmap-l2l3')),
        CSRF = @js(csrf_token()),
        REFRESH = {{ (int) $settings['refresh_seconds'] }} * 1000,
        TXT = @js(['empty' => $t('map.empty'), 'l3' => $t('map.l3_todo'), 'saved' => $t('map.saved'), 'error' => $t('map.error'), 'updated' => $t('map.updated'), 'selected' => $t('map.selected'), 'copied' => $t('map.copied'), 'nothing_undo' => $t('map.nothing_undo'), 'added' => $t('map.added'), 'unhidden' => $t('map.unhidden'),
            'exp_wait' => $t('map.exp_wait'), 'exp_done' => $t('map.exp_done'), 'exp_empty' => $t('map.exp_empty'),
            'loc_devs' => $t('map.loc_devs'), 'loc_dbl_open' => $t('map.loc_dbl_open'), 'loc_link1' => $t('map.loc_link1'), 'loc_link2' => $t('map.loc_link2'), 'loc_link5' => $t('map.loc_link5'), 'loc_view' => $t('map.loc_view'), 'loc_all_open' => $t('map.loc_all_open'), 'loc_all_shut' => $t('map.loc_all_shut'), 'loc_only' => $t('map.loc_only'), 'loc_top' => $t('map.loc_top'), 'loc_collapsed' => $t('map.loc_collapsed'), 'loc_show' => $t('map.loc_show'), 'loc_delete' => $t('map.loc_delete'), 'loc_split' => $t('map.loc_split'), 'loc_split_q' => $t('map.loc_split_q'), 'loc_none' => $t('map.loc_none'), 'loc_confirm_del' => $t('map.loc_confirm_del'), 'loc_proposed' => $t('map.loc_proposed'), 'bun_default' => $t('map.bun_default'), 'hist_personal' => $t('map.hist_personal'), 'hist_loc' => $t('map.hist_loc'), 'hist_bun' => $t('map.hist_bun'), 'hist_grp' => $t('map.hist_grp'), 'hist_pos' => $t('map.hist_pos'), 'hist_lnk' => $t('map.hist_lnk'), 'hist_obj' => $t('map.hist_obj'), 'hist_restore' => $t('map.hist_restore'), 'hist_confirm' => $t('map.hist_confirm'), 'bun_dupport' => $t('map.bun_dupport'), 'bun_noport' => $t('map.bun_noport'), 'sel_blocks' => $t('map.sel_blocks'), 'unselect' => $t('map.unselect'), 'bun_lag' => $t('map.bun_lag'), 'lag_unknown' => $t('map.lag_unknown'), 'lag_bad' => $t('map.lag_bad'), 'lag_ok' => $t('map.lag_ok'), 'up_mark' => $t('map.up_mark'), 'impact_none' => $t('map.impact_none'), 'impact_wan' => $t('map.impact_wan'), 'impact_cut' => $t('map.impact_cut'), 'up_none_hint' => $t('map.up_none_hint'), 'loc_ask_in' => $t('map.loc_ask_in'), 'loc_ask_out' => $t('map.loc_ask_out'), 'bun_auto' => $t('map.bun_auto'), 'bun_auto_tip' => $t('map.bun_auto_tip'), 'bun_delall_q' => $t('map.bun_delall_q'), 'bun_dup' => $t('map.bun_dup'), 'bun_this' => $t('map.bun_this'), 'bun_none_sel' => $t('map.bun_none_sel'), 'bun_edit' => $t('map.bun_edit'), 'bun_new' => $t('map.bun_new'), 'bun_none' => $t('map.bun_none'), 'bun_confirm_del' => $t('map.bun_confirm_del'), 'loc_put' => $t('map.loc_put'), 'loc_show_frames' => $t('map.loc_show_frames'), 'loc_mark' => $t('map.loc_mark'), 'loc_newhere' => $t('map.loc_newhere'), 'loc_unassign' => $t('map.loc_unassign'), 'loc_l0' => $t('map.loc_l0'), 'loc_l1' => $t('map.loc_l1'), 'loc_l2' => $t('map.loc_l2'), 'loc_l3' => $t('map.loc_l3')]);
    var ED = @js(collect(['hide', 'unhide', 'confirm_del', 'confirm_rm', 'title_new', 'title_edit', 'speed', 'speed_member', 'err_nodes', 'err_ports', 'err_dup', 'edit', 'delete', 'err_lag', 'members', 'none_left', 'auto_label', 'hidden_tag', 'manual_tag', 'no_port', 'obj_new', 'obj_edit', 'confirm_obj', 'err_name', 'here_dev', 'here_obj', 'pick_dev', 'ports', 'pfind', 'pfind_ok', 'pfind_none', 'pfind_many', 'par_up', 'par_down', 'agg_hint', 'agg_noport', 'wan_sug', 'wan_ext', 'wan_hyb'])->mapWithKeys(fn ($k) => [$k => $t('map.ed_'.$k)])->all());
    var map = @js($settings['default_map']), showVlan = true, savedPos = {}, first = true, timer = null;

    var nodes = new vis.DataSet(), edges = new vis.DataSet();
    var network = new vis.Network(document.getElementById('netmap-canvas'), {nodes: nodes, edges: edges}, {
        physics: {enabled: false},
        interaction: {hover: true, tooltipDelay: 150, navigationButtons: false, multiselect: true},
        nodes: {font: {size: 13}, borderWidth: 2},
        edges: {smooth: false, font: {size: 11, align: 'horizontal', background: 'rgba(255,255,255,.9)', strokeWidth: 0}}
    });

    window.NetMapL2L3 = {network: network, nodes: nodes, edges: edges, get edges2() { return locEdges; }, get locs() { return locs; }, locFrames: function () { return locFrames(); }, openBun: function (id) { openBun(bunById(id)); }, get bundles() { return bundles; }, fit: function () { fitView(null, false); }};   // handle for debugging / browser tests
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
    function nm(n) { return n ? (n._name || n.label || '') : ''; }
    function cut(t, n) { return t.length > n ? t.substr(0, n - 1) + '…' : t; }
    var showModel = localStorage.getItem('netmap.model') !== '0';
    var nameHead = localStorage.getItem('netmap.namepos') === 'header';   // switch name in the dark header (next to the model) instead of under the box
    var showPorts = localStorage.getItem('netmap.ports') === '1', showOutside = localStorage.getItem('netmap.outside2') === '1';

    function tip(text) { var e = document.createElement('div'); e.style.whiteSpace = 'pre'; e.textContent = text; return e; }


    /** Front panel of a switch drawn from the real ports: two rows (odd/even) like a real box, SFP/QSFP ports bigger, LED = link state. */
    var lastPanelW = 0;
    function panelSvg(n, minW) {
        var P = n.panel, g1 = [], g10 = [], g40 = [];
        P.forEach(function (p) { (p[1] >= 40 ? g40 : p[1] >= 10 ? g10 : g1).push(p); });
        var cols = Math.ceil(g1.length / 2) + Math.ceil(g10.length / 2) + g40.length;
        var cw = Math.max(9, Math.min(16, Math.floor(340 / Math.max(1, cols + 2)))), ph = Math.round(cw * .72), gap = 3;
        var x = 14, top = 30, parts = [];
        function esc(t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;'); }
        function port(px, py, w, h, p, cls) {
            var edge = cls >= 40 ? '#e0954a' : cls >= 10 ? '#5aa0e6' : '#8b9099';
            parts.push('<rect x="' + px + '" y="' + py + '" width="' + w + '" height="' + h + '" rx="1.5" fill="' + (p[2] ? '#3fbf5a' : '#15181c') + '" stroke="' + edge + '" stroke-width="1.2"/>');
        }
        function block(list, cls, w) {
            var rows = cls >= 40 ? 1 : 2, c = Math.ceil(list.length / rows);
            list.forEach(function (p, i) {
                var col = cls >= 40 ? i : Math.floor(i / 2), row = cls >= 40 ? 0 : i % 2;
                port(x + col * (w + gap), top + row * (ph + gap) + (cls >= 40 ? (ph + gap) / 2 : 0), w, cls >= 40 ? ph + 2 : ph, p, cls);
            });
            x += c * (w + gap) + 8;
        }
        if (g1.length) block(g1, 1, cw);
        if (g10.length) block(g10, 10, cw);
        if (g40.length) block(g40, 40, Math.round(cw * 1.6));
        var name = n.label || '', model = (n.hardware || '').split(/\s+/)[0] || '';
        var head = nameHead ? name.length * 7.2 + (showModel && model ? 3 * 6.4 + model.length * 6.4 : 0) : (showModel ? model.length * 6.4 : 0);
        var W = Math.max(150, x + 6, Math.round(head + 30), nameHead ? 0 : Math.round(name.length * 7.6 + 6));
        lastPanelW = W; W = Math.max(W, minW || 0);
        var B = top + 2 * ph + gap + 12, H = nameHead ? B : B + 20, down = n.status === 'down';
        var title = nameHead ? '<tspan font-weight="bold">' + esc(name) + '</tspan>' + (showModel && model ? ' · ' + esc(model) : '') : (showModel ? esc(model) : '');
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' + W + '" height="' + H + '">' +
            // the name of the switch under the box, left aligned
            (nameHead ? '' : '<text x="2" y="' + (B + 15) + '" font-family="Arial,Helvetica,sans-serif" font-size="12.5" font-weight="bold" fill="#333">' + esc(name) + '</text>') +
            '<rect x="1" y="1" width="' + (W - 2) + '" height="' + (B - 2) + '" rx="4" fill="#2b2f36" stroke="' + (down ? '#d9534f' : '#8b9099') + '" stroke-width="' + (down ? 3 : 1.5) + '"/>' +
            '<rect x="1" y="1" width="' + (W - 2) + '" height="20" rx="4" fill="' + (n.kind === 'firewall' ? '#8e3b3b' : '#4a505a') + '"/>' +
            '<circle cx="11" cy="11" r="3.5" fill="' + (down ? '#d9534f' : '#3fbf5a') + '"/>' +
            '<text x="20" y="15" font-family="Arial,Helvetica,sans-serif" font-size="11" fill="#f1f3f5">' + title + '</text>' +
            parts.join('') + '</svg>';
        return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
    }

    /** Own objects (cloud, internet, ...): an icon (any width/height/colour) with the name under it, left aligned like the switches. */
    var OBJ_COLOR = {cloud: '#337ab7', internet: '#2e8b57', firewall: '#c0392b', router: '#337ab7', server: '#5b6470', switch: '#5b6470', ap: '#8e44ad', pc: '#5b6470', laptop: '#5b6470',
        phone: '#16a085', printer: '#5b6470', camera: '#d35400', storage: '#2c3e50', database: '#2c3e50', ups: '#e6a817', building: '#8a6d3b', loadbalancer: '#337ab7', vpn: '#2e8b57', users: '#337ab7', serverinfra: '#2c6e9e', other: '#777777'};
    function light(c) {   // pale fill from the line colour
        var n = parseInt(c.slice(1), 16), r = n >> 16, g = (n >> 8) & 255, b = n & 255, m = function (v) { return Math.round(v + (255 - v) * .86); };
        return 'rgb(' + m(r) + ',' + m(g) + ',' + m(b) + ')';
    }
    function objectSvg(n) {
        var name = n.label || '', S = n.color || OBJ_COLOR[n.kind] || '#777777', F = light(S);
        var iw = n.width || 96, ih = n.height || 68, fs = Math.min(22, Math.max(12.5, Math.round(iw / 12))), W = Math.max(iw + 4, Math.round(name.length * fs * .75 + 8)), H = ih + 12 + fs;
        var K = {
            cloud: '<path d="M22 60 a14 14 0 0 1 2-27.8 a19 19 0 0 1 36-6 a15 15 0 0 1 20 13.5 a11 11 0 0 1 -2 20.3 z" fill="F" stroke="S" stroke-width="2.5"/>',
            internet: '<circle cx="48" cy="34" r="30" fill="F" stroke="S" stroke-width="2.5"/><ellipse cx="48" cy="34" rx="13" ry="30" fill="none" stroke="S" stroke-width="2"/>' +
                '<path d="M18 34 h60 M22 19 h52 M22 49 h52" stroke="S" stroke-width="2" fill="none"/>',
            firewall: '<rect x="4" y="6" width="88" height="56" rx="3" fill="F" stroke="S" stroke-width="2.5"/>' +
                '<path d="M4 24.7 h88 M4 43.3 h88 M26 6 v18.7 M70 6 v18.7 M48 24.7 v18.6 M26 43.3 v18.7 M70 43.3 v18.7" stroke="S" stroke-width="2" fill="none"/>',
            router: '<ellipse cx="48" cy="34" rx="40" ry="28" fill="F" stroke="S" stroke-width="2.5"/>' +
                '<path d="M30 26 h32 l-6 -6 M66 42 h-32 l6 6" stroke="S" stroke-width="2.5" fill="none" stroke-linecap="round"/>',
            server: '<rect x="18" y="4" width="60" height="60" rx="3" fill="#2b2f36" stroke="S" stroke-width="2"/>' +
                '<path d="M24 22 h48 M24 40 h48" stroke="#8b9099" stroke-width="2"/><circle cx="66" cy="13" r="2.5" fill="#3fbf5a"/><circle cx="66" cy="31" r="2.5" fill="#3fbf5a"/><circle cx="66" cy="49" r="2.5" fill="#3fbf5a"/>',
            switch: '<rect x="4" y="16" width="88" height="36" rx="3" fill="#2b2f36" stroke="S" stroke-width="2"/>' +
                '<path d="M14 28 h8 M26 28 h8 M38 28 h8 M50 28 h8 M62 28 h8 M14 40 h8 M26 40 h8 M38 40 h8 M50 40 h8 M62 40 h8" stroke="#5aa0e6" stroke-width="6"/>',
            ap: '<rect x="18" y="40" width="60" height="22" rx="4" fill="F" stroke="S" stroke-width="2.5"/><circle cx="48" cy="34" r="3" fill="S"/>' +
                '<path d="M38 25 a14 14 0 0 1 20 0 M31 18 a24 24 0 0 1 34 0 M24 11 a34 34 0 0 1 48 0" stroke="S" stroke-width="2.5" fill="none" stroke-linecap="round"/><circle cx="28" cy="51" r="2.5" fill="#3fbf5a"/>',
            pc: '<rect x="14" y="4" width="68" height="44" rx="3" fill="F" stroke="S" stroke-width="2.5"/><rect x="20" y="10" width="56" height="32" fill="#fff" stroke="S" stroke-width="1"/>' +
                '<path d="M42 48 l-4 12 h20 l-4 -12 M30 62 h36" stroke="S" stroke-width="2.5" fill="none" stroke-linecap="round"/>',
            laptop: '<rect x="20" y="8" width="56" height="38" rx="3" fill="F" stroke="S" stroke-width="2.5"/><rect x="25" y="13" width="46" height="28" fill="#fff" stroke="S" stroke-width="1"/>' +
                '<path d="M10 52 h76 l-6 8 h-64 z" fill="F" stroke="S" stroke-width="2.5" stroke-linejoin="round"/>',
            phone: '<rect x="26" y="20" width="56" height="42" rx="5" fill="F" stroke="S" stroke-width="2.5"/><rect x="10" y="10" width="14" height="52" rx="6" fill="F" stroke="S" stroke-width="2.5"/>' +
                '<rect x="34" y="26" width="40" height="10" fill="#fff" stroke="S" stroke-width="1"/><path d="M36 44 h6 M47 44 h6 M58 44 h6 M36 52 h6 M47 52 h6 M58 52 h6" stroke="S" stroke-width="4"/>',
            printer: '<rect x="28" y="4" width="40" height="20" fill="#fff" stroke="S" stroke-width="2"/><rect x="10" y="22" width="76" height="28" rx="4" fill="F" stroke="S" stroke-width="2.5"/>' +
                '<rect x="26" y="40" width="44" height="24" fill="#fff" stroke="S" stroke-width="2"/><path d="M32 48 h32 M32 56 h24" stroke="S" stroke-width="1.5"/><circle cx="76" cy="30" r="2.5" fill="#3fbf5a"/>',
            camera: '<rect x="8" y="16" width="62" height="30" rx="5" fill="F" stroke="S" stroke-width="2.5"/><path d="M70 24 l18 -8 v30 l-18 -8 z" fill="F" stroke="S" stroke-width="2.5" stroke-linejoin="round"/>' +
                '<circle cx="24" cy="31" r="7" fill="#fff" stroke="S" stroke-width="2"/><path d="M38 46 v10 h-16 v8" stroke="S" stroke-width="2.5" fill="none"/>',
            storage: '<rect x="14" y="4" width="68" height="18" rx="3" fill="F" stroke="S" stroke-width="2.5"/><rect x="14" y="25" width="68" height="18" rx="3" fill="F" stroke="S" stroke-width="2.5"/>' +
                '<rect x="14" y="46" width="68" height="18" rx="3" fill="F" stroke="S" stroke-width="2.5"/><path d="M22 13 h30 M22 34 h30 M22 55 h30" stroke="S" stroke-width="2"/>' +
                '<circle cx="72" cy="13" r="2.5" fill="#3fbf5a"/><circle cx="72" cy="34" r="2.5" fill="#3fbf5a"/><circle cx="72" cy="55" r="2.5" fill="#3fbf5a"/>',
            database: '<path d="M18 12 v44 a30 9 0 0 0 60 0 v-44" fill="F" stroke="S" stroke-width="2.5"/><ellipse cx="48" cy="12" rx="30" ry="9" fill="F" stroke="S" stroke-width="2.5"/>' +
                '<path d="M18 27 a30 9 0 0 0 60 0 M18 42 a30 9 0 0 0 60 0" stroke="S" stroke-width="2" fill="none"/>',
            ups: '<rect x="20" y="4" width="56" height="60" rx="4" fill="F" stroke="S" stroke-width="2.5"/><path d="M52 12 l-14 24 h12 l-6 20 l18 -28 h-12 z" fill="S"/>',
            building: '<path d="M10 64 v-44 l24 -14 v58 M34 64 v-48 h52 v48 M4 64 h88" fill="F" stroke="S" stroke-width="2.5" stroke-linejoin="round"/>' +
                '<path d="M18 26 h8 M18 38 h8 M18 50 h8 M44 26 h8 M60 26 h8 M76 26 h4 M44 38 h8 M60 38 h8 M76 38 h4 M44 50 h8 M60 50 h8 M76 50 h4" stroke="S" stroke-width="4"/>',
            loadbalancer: '<rect x="4" y="18" width="88" height="32" rx="16" fill="F" stroke="S" stroke-width="2.5"/>' +
                '<path d="M20 34 h18 M38 34 l20 -9 h14 M38 34 h34 M38 34 l20 9 h14 M66 21 l6 4 l-6 4 M66 30 l6 4 l-6 4 M66 39 l6 4 l-6 4" stroke="S" stroke-width="2.2" fill="none" stroke-linecap="round"/>',
            vpn: '<path d="M4 22 h88 v24 h-88 z" fill="F" stroke="S" stroke-width="2.5"/><path d="M4 30 h88 M4 38 h88" stroke="S" stroke-width="1" stroke-dasharray="4 4"/>' +
                '<rect x="38" y="30" width="20" height="16" rx="2" fill="#fff" stroke="S" stroke-width="2.5"/><path d="M42 30 v-5 a6 6 0 0 1 12 0 v5" stroke="S" stroke-width="2.5" fill="none"/>',
            users: '<circle cx="34" cy="20" r="11" fill="F" stroke="S" stroke-width="2.5"/><path d="M12 62 v-6 a22 18 0 0 1 44 0 v6 z" fill="F" stroke="S" stroke-width="2.5"/>' +
                '<circle cx="64" cy="24" r="9" fill="F" stroke="S" stroke-width="2.5"/><path d="M58 40 a20 16 0 0 1 26 16 v6 h-24" fill="F" stroke="S" stroke-width="2.5"/>',
            serverinfra: '<rect x="30" y="10" width="46" height="54" rx="3" fill="F" stroke="S" stroke-width="2" stroke-opacity=".55"/>' +
                '<rect x="12" y="4" width="46" height="60" rx="3" fill="#2b2f36" stroke="S" stroke-width="2.5"/>' +
                '<rect x="17" y="10" width="36" height="9" rx="1.5" fill="#3a4049" stroke="#8b9099" stroke-width="1"/><rect x="17" y="22" width="36" height="9" rx="1.5" fill="#3a4049" stroke="#8b9099" stroke-width="1"/>' +
                '<rect x="17" y="34" width="36" height="9" rx="1.5" fill="#3a4049" stroke="#8b9099" stroke-width="1"/><rect x="17" y="46" width="36" height="9" rx="1.5" fill="#3a4049" stroke="#8b9099" stroke-width="1"/>' +
                '<circle cx="47" cy="14.5" r="2" fill="#3fbf5a"/><circle cx="47" cy="26.5" r="2" fill="#3fbf5a"/><circle cx="47" cy="38.5" r="2" fill="#3fbf5a"/><circle cx="47" cy="50.5" r="2" fill="#e6a817"/>' +
                '<path d="M21 14.5 h14 M21 26.5 h14 M21 38.5 h14 M21 50.5 h14" stroke="#8b9099" stroke-width="1.5"/>' +
                '<path d="M64 24 l5 -5 h8 l5 5 v8 l-5 5 h-8 l-5 -5 z" fill="#fff" stroke="S" stroke-width="2"/><circle cx="73" cy="28" r="3.5" fill="none" stroke="S" stroke-width="2"/>' +
                '<path d="M64 52 h18 M68 58 h10" stroke="S" stroke-width="2.5" stroke-linecap="round"/>',
            other: '<rect x="4" y="4" width="88" height="60" rx="8" fill="F" stroke="S" stroke-width="2.5"/>'
        };
        var ic = (K[n.kind] || K.other).replace(/="S"/g, '="' + S + '"').replace(/="F"/g, '="' + F + '"')
            .replace(/<(path|rect|circle|ellipse)/g, '<$1 vector-effect="non-scaling-stroke"');   // lines keep their width when stretched
        var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' + W + '" height="' + H + '">' +
            // icon in the middle, the name centred under it (stays under the icon however big it gets)
            '<g transform="translate(' + ((W - iw) / 2) + ',2) scale(' + (iw / 96) + ',' + (ih / 68) + ')">' + ic + '</g>' +
            '<text x="' + (W / 2) + '" y="' + (H - 6) + '" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="' + fs + '" font-weight="bold" fill="#333">' + String(name).replace(/&/g, '&amp;').replace(/</g, '&lt;') + '</text></svg>';
        return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
    }
    function genericPanel() {   // no port list known: a plain 24 x 1G + 4 x 10G switch
        var a = []; for (var i = 1; i <= 24; i++) a.push(['p' + i, 1, 0]); for (i = 25; i <= 28; i++) a.push(['p' + i, 10, 0]);
        return a;
    }
    function toNode(n) {
        var grey = n.group !== 'selected', stub = n.kind === 'stub', down = n.status === 'down';
        var bg = grey ? '#e6e6e6' : down ? '#f2dede' : '#dff0d8', bd = grey ? '#aaa' : down ? '#d9534f' : '#5cb85c';
        if (n.own) {   // own object drawn by hand
            return {id: n.id, label: '', _name: n.label, hidden: false, _group: 'selected', shape: 'image', image: objectSvg(n), title: tip(n.title), _dev: null, _kind: n.kind,
                    _own: n.manual_id, _raw: n, shapeProperties: {useImageSize: true},
                    chosen: {node: function (v) { v.shadow = true; v.shadowColor = '#337ab7'; v.shadowSize = 14; v.shadowX = 0; v.shadowY = 0; }}};
        }
        if ((n.kind === 'switch' || (n.kind === 'firewall' && n.panel && n.panel.length)) && n.group === 'selected') {
            if (!n.panel || !n.panel.length) { n = Object.assign({}, n, {panel: genericPanel()}); }
            return {id: n.id, label: '', _name: n.label, hidden: false, _group: n.group, shape: 'image', image: panelSvg(n), _pn: n, _w: lastPanelW, _minW: 0, title: tip(n.title), _dev: n.device_id, _kind: n.kind,
                    shapeProperties: {useImageSize: true, borderDashes: false},
                    chosen: {node: function (v) { v.shadow = true; v.shadowColor = '#337ab7'; v.shadowSize = 14; v.shadowX = 0; v.shadowY = 0; }}};
        }
        return {id: n.id, label: cut(n.label, 26), _name: n.label, hidden: !showOutside && (n.group === 'outside' || n.group === 'unknown'), _baseHidden: !showOutside && (n.group === 'outside' || n.group === 'unknown'), _group: n.group, shape: SHAPE[n.kind] || 'box', size: stub ? 8 : undefined, title: tip(n.title), margin: 8,
                color: {background: bg, border: bd, highlight: {background: bg, border: '#337ab7'}},
                shapeProperties: {borderDashes: grey ? [4, 4] : false}, _dev: n.device_id, _kind: n.kind};
    }
    // ---------- look of the links (per user): shape, bend, width, colour, dashes, arrows, label, hidden ----------
    var styles = {}, groups = [], locs = [], bundles = [], uplinks = {}, autoBend = {}, showHidden = localStorage.getItem('netmap.showhidden') === '1';
    var DASH = {solid: false, dashed: [8, 6], dotted: [2, 4]};
    function defWidth(e) { return (e.kind === 'lag' ? 4 : 1) + (e.util || 0) * 5; }
    function hex(c) { return /^#[0-9a-f]{3}$/i.test(c) ? '#' + c[1] + c[1] + c[2] + c[2] + c[3] + c[3] : c; }
    function defColor(e) { return hex(e.source === 'manual' ? '#7a5cc7' : utilColor(e.util)); }
    function wanTag(e) { var w = (styles[e.id] || {}).wan; return w === 'ext' ? 'WAN' : w === 'hyb' ? 'WAN · VLAN' : ''; }
    function autoLabel(e) {
        return (wanTag(e) ? wanTag(e) + '\n' : '') + (showPorts ? shortPort(e.from_port) + ' ↔ ' + shortPort(e.to_port) + (e.speed ? '\n' : '') : (e.kind === 'lag' ? shortPort(e.from_port) + ' ×' + e.members + '\n' : '')) + speedShort(e.speed);
    }
    var vertSet = {};
    function toEdge(e) {
        var st = styles[e.id] || {}, hid = !!st.hidden;
        var shape = st.shape || (autoBend[e.id] ? 'arc' : 'straight');
        var bend = st.bend !== undefined ? st.bend : (autoBend[e.id] || 0);
        var color = hid ? '#bbbbbb' : (st.color || defColor(e)), width = st.width || defWidth(e);
        var vert = (!st.shape || st.shape === 'straight') && !!vertSet[e.id];   // devices one under another: drawn by hand as a straight vertical line
        var elbow = shape === 'elbow_h' || shape === 'elbow_v' || vert, arr = st.arrows || 'none';
        var dash = st.dash ? DASH[st.dash] : (e.kind === 'stub' || hid ? [5, 5] : false);
        var label = st.nolabel ? '' : (st.label || autoLabel(e)) + (hid ? ' ' + ED.hidden_tag : '');
        var t = (e.from_port || '?') + ' ↔ ' + (e.to_port || '?') + '\n' + (e.source === 'manual' ? ED.manual_tag : e.protocol.toUpperCase()) +
                '\n' + human(e.speed) + (e.util !== null ? ' · ' + Math.round(e.util * 100) + ' %' : '') +
                (e.source === 'manual' ? (e.note ? '\n' + e.note : '') : '\nin ' + human(e.in_bps) + ' / out ' + human(e.out_bps));
        var clear = 'rgba(0,0,0,0)';
        return {id: e.id, from: e.from, to: e.to, label: vert ? ' ' : label, font: vert ? {color: 'rgba(0,0,0,0)', strokeWidth: 0, background: 'rgba(0,0,0,0)'} : {color: '#343434', strokeWidth: 0, background: 'rgba(255,255,255,.9)'}, _vlabel: label, _vert: vert, title: tip(t), width: width, hidden: hid && !showHidden, _baseHidden: hid && !showHidden, dashes: dash,
                smooth: shape === 'arc' && bend ? {enabled: true, type: bend > 0 ? 'curvedCW' : 'curvedCCW', roundness: Math.abs(bend)} : {enabled: false},
                arrows: {to: {enabled: !elbow && (arr === 'to' || arr === 'both'), scaleFactor: .7}, from: {enabled: !elbow && (arr === 'from' || arr === 'both'), scaleFactor: .7}},
                color: elbow ? {color: clear, highlight: clear, hover: clear} : {color: color, highlight: '#337ab7', hover: '#337ab7'},
                _raw: e, _shape: shape, _bend: bend, _color: color, _arrows: arr, _port: e.from_port_id || e.to_port_id, _dev: e.from_port_id ? e.from : e.to};
    }
    /** Several links between the same two devices: spread them into arcs so they never lie on top of each other. */
    function spread(list) {
        autoBend = {}; var pairs = {};
        list.forEach(function (e) { var k = e.from < e.to ? e.from + '|' + e.to : e.to + '|' + e.from; (pairs[k] = pairs[k] || []).push(e); });
        Object.keys(pairs).forEach(function (k) {
            var l = pairs[k]; if (l.length < 2) return;
            l.sort(function (a, b) { return a.id < b.id ? -1 : 1; });
            var steps = l.length % 2 ? [0, .25, -.25, .45, -.45, .65, -.65, .8, -.8] : [.2, -.2, .4, -.4, .6, -.6, .8, -.8];
            l.forEach(function (e, i) { var b = steps[i] || 0; autoBend[e.id] = e.from > e.to ? -b : b; });
        });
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
        var r1 = Math.max(280, 150 * inner.length), r2 = r1 + 320;
        inner.forEach(function (o, i) { var a = 2 * Math.PI * i / Math.max(1, inner.length) - Math.PI / 2; o.x = Math.round(r1 * Math.cos(a)); o.y = Math.round(r1 * Math.sin(a)); });
        outer.forEach(function (o, i) { var a = 2 * Math.PI * (i + .5) / Math.max(1, outer.length) - Math.PI / 2; o.x = Math.round(r2 * Math.cos(a)); o.y = Math.round(r2 * Math.sin(a)); });
    }

    var dropAt = null, dropIds = null;   // where the next added devices/objects go (canvas point), set by the add dialogs
    window.netmapDropAt = function (pt, ids) { dropAt = pt; dropIds = {}; ids.forEach(function (i) { dropIds[i] = 1; }); };
    function freeSpot(x, y, skip) {   // first place at/under (x, y) that does not touch another node
        var boxes = nodes.getIds().filter(function (id) { return id !== skip && !nodes.get(id).hidden; })
            .map(function (id) { try { return network.getBoundingBox(id); } catch (e) { return null; } }).filter(Boolean);
        for (var k = 0; k < 60; k++) {
            var yy = y + k * 60, hit = boxes.some(function (b) { return x > b.left - 200 && x < b.right + 200 && yy > b.top - 90 && yy < b.bottom + 90; });
            if (!hit) return {x: x, y: yy};
        }
        return {x: x, y: y};
    }
    // a device almost completely covered by a bigger one is lost for the user: move it next to it, to a free spot
    function rescue() {
        var list = nodes.get().filter(function (n) { return !n.hidden && n._group === 'selected'; }), moved = [];
        var box = {}; list.forEach(function (n) { try { box[n.id] = network.getBoundingBox(n.id); } catch (e) {} });
        function area(b) { return Math.max(1, (b.right - b.left) * (b.bottom - b.top)); }
        list.forEach(function (n) {
            var a = box[n.id]; if (!a) return;
            var hid = list.some(function (o) {
                var b = box[o.id]; if (o.id === n.id || !b || moved.indexOf(o.id) >= 0 || area(b) < area(a)) return false;
                var w = Math.min(a.right, b.right) - Math.max(a.left, b.left), h = Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top);
                return w > 0 && h > 0 && w * h > area(a) * .5;
            });
            if (!hid) return;
            var f = freeSpot((a.left + a.right) / 2, a.bottom + 40, n.id);
            network.moveNode(n.id, f.x, f.y); box[n.id] = network.getBoundingBox(n.id); moved.push(n.id);
        });
        if (moved.length) { saveLayoutSoon(); msg(TXT.unhidden + ': ' + moved.map(function (id) { return nm(nodes.get(id)); }).join(', '), 'success'); }
    }
    /** Grouped devices stay one under another with the LEFT edges aligned, whatever their picture width is now
     *  (the model line, the name position or the port count change the width, so the saved centres no longer line up). */
    function tidyGroups() {
        var moved = false;
        groups.forEach(function (g) {
            var ids = g.filter(function (i) { var n = nodes.get(i); return n && !n.hidden; }); if (ids.length < 2) return;
            var pos = network.getPositions(ids), bb = {}, left = Infinity;
            ids.forEach(function (i) { bb[i] = network.getBoundingBox(i); left = Math.min(left, bb[i].left); });
            ids.forEach(function (i) {
                var dx = left - bb[i].left; if (Math.abs(dx) < 1) return;
                network.moveNode(i, Math.round(pos[i].x + dx), Math.round(pos[i].y)); moved = true;
            });
        });
        if (moved) { saveLayoutSoon(); network.redraw(); }
    }
    var rescueTimer = null;
    function apply(g) {
        clearTimeout(rescueTimer); rescueTimer = setTimeout(function () { tidyGroups(); rescue(); }, 1200);   // after the pictures got their real size
        var ids = {}, fresh = [];
        g.nodes.forEach(function (n) {
            ids[n.id] = 1;
            var o = toNode(n);
            if (dropIds && dropIds[n.id] && nodes.get(n.id)) nodes.remove(n.id);   // was a (hidden) grey neighbour: move it to the new place
            if (!nodes.get(n.id)) {
                var p = dropIds && dropIds[n.id] ? null : savedPos[n.id];   // just added: an old saved position (maybe under another device) does not count
                if (p) { o.x = p.x; o.y = p.y; } else { fresh.push(o); }
                if (p) nodes.add(o);
            } else { nodes.update(o); }
        });
        if (fresh.length) {
            // new devices/objects must never hide: put them where the user asked (right click) or in the middle of the view,
            // one under another, away from everything that is already on the map
            var had = nodes.length > 0, mine = [], rest = [];
            fresh.forEach(function (o) { ((dropIds && dropIds[o.id]) || (had && o._group === 'selected') ? mine : rest).push(o); });
            if (rest.length) place(rest);
            if (mine.length) {
                var at = dropAt || network.getViewPosition(), y = at.y;
                mine.forEach(function (o) { var f = freeSpot(at.x, y); o.x = f.x; o.y = f.y; y = f.y + 120; });
            }
            nodes.add(fresh);
            if (mine.length && (had || dropIds)) {
                dropAt = null; dropIds = null;
                network.selectNodes(mine.map(function (o) { return o.id; }));
                var vis = mine.map(function (o) { return network.canvasToDOM({x: o.x, y: o.y}); }), cw = canvasEl.clientWidth, ch = canvasEl.clientHeight;
                if (vis.some(function (d) { return d.x < 40 || d.y < 40 || d.x > cw - 40 || d.y > ch - 40; }) || network.getScale() < .35) network.focus(mine[0].id, {scale: Math.max(network.getScale(), .6), animation: true});
                msg(TXT.added + ': ' + mine.map(nm).join(', '), 'success');
                saveLayoutSoon(); updAlign();
            }
        }
        nodes.getIds().forEach(function (id) { if (!ids[id]) nodes.remove(id); });

        var eids = {};
        spread(g.edges);
        g.edges.forEach(function (e) { eids[e.id] = 1; edges.update(toEdge(e)); });
        edges.getIds().forEach(function (id) { if (!eids[id]) edges.remove(id); });
        document.getElementById('netmap-vlan-wrap').style.display = g.show_vlan ? '' : 'none';
        showVlan = !!g.show_vlan;
        fillDevices();
        applyLoc();
    }

    // list of the devices on the map: choose one -> side panel with its ports and port-channels
    function fillDevices() {
        var sel = document.getElementById('netmap-dev'), cur = sel.value;
        var list = nodes.get().filter(function (n) { return n._group === 'selected' && n._dev; })
            .sort(function (a, b) { return nm(a).localeCompare(nm(b)); });
        sel.innerHTML = '<option value="">' + @js($t('map.pick_device')) + '</option>';
        list.forEach(function (n) {
            var o = document.createElement('option'); o.value = n.id; o.textContent = nm(n); sel.appendChild(o);
        });
        sel.value = cur;
    }

    function load(fresh) {
        return fetch(URL + '?api=graph&map=' + map + (fresh ? '&fresh=1' : ''), {credentials: 'same-origin', headers: {Accept: 'application/json'}})
            .then(function (r) { return r.json(); })
            .then(function (g) {
                if (g.error) { msg(TXT.error + ': ' + g.error); return; }
                if (g.note === 'l3_todo') { nodes.clear(); edges.clear(); msg(TXT.l3); return; }
                msg(g.nodes.length ? '' : TXT.empty);
                var hadPositions = Object.keys(savedPos).length > 0;
                lastGraph = g; apply(g);
                if (first) { first = false; setTimeout(function () { fitView(null, false); }, 300); }
                document.getElementById('netmap-updated').textContent = TXT.updated + ' ' + new Date(g.generated * 1000).toLocaleTimeString();
            })
            .catch(function (e) { msg(TXT.error + ': ' + e); });
    }

    function start() {
        first = true; nodes.clear(); edges.clear();
        fetch(URL + '?api=layout&map=' + map, {credentials: 'same-origin', headers: {Accept: 'application/json'}})
            .then(function (r) { return r.json(); })
            .then(function (d) { layoutHash = JSON.stringify(d); savedPos = d.positions || {}; styles = d.styles || {}; groups = d.groups || []; locs = d.locations || []; bundles = d.bundles || []; uplinks = d.uplinks || {}; })
            .catch(function () { savedPos = {}; })
            .then(function () { load(false); });
        clearInterval(timer);
        timer = setInterval(function () { load(false); }, REFRESH);
        clearInterval(syncTimer);
        syncTimer = setInterval(syncLayout, 20000);
    }
    // ---- one shared map: what another editor saved shows up here by itself (not while I am dragging or have an unsaved change) ----
    var layoutHash = '', syncTimer = null, lastLocal = 0, pointerDown = false;
    document.addEventListener('pointerdown', function () { pointerDown = true; }, true);
    document.addEventListener('pointerup', function () { pointerDown = false; }, true);
    var lastWheel = 0; document.getElementById('netmap-canvas').addEventListener('wheel', function () { lastWheel = Date.now(); }, {passive: true});
    function syncLayout() {
        if (pointerDown || Date.now() - lastLocal < 8000 || Date.now() - lastWheel < 5000 || document.hidden) return;
        fetch(URL + '?api=layout&map=' + map, {credentials: 'same-origin', headers: {Accept: 'application/json'}}).then(function (r) { return r.json(); }).then(function (d) {
            var h = JSON.stringify(d); if (h === layoutHash || pointerDown || Date.now() - lastLocal < 8000) return;
            layoutHash = h; savedPos = d.positions || {}; styles = d.styles || {}; groups = d.groups || []; locs = d.locations || []; bundles = d.bundles || []; uplinks = d.uplinks || {};
            Object.keys(savedPos).forEach(function (id) { if (nodes.get(id)) network.moveNode(id, savedPos[id].x, savedPos[id].y); });
            edges.get().forEach(function (e) { if (!e._agg && e._raw) edges.update(Object.assign(toEdge(e._raw), {hidden: e.hidden})); });
            applyLoc(); network.redraw(); updAlign(); closeEdge();
        }).catch(function () {});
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
    var cbModel = document.getElementById('netmap-model'); cbModel.checked = showModel;
    var selName = document.getElementById('netmap-namepos'); selName.value = nameHead ? 'header' : 'below';
    selName.onchange = function () { nameHead = selName.value === 'header'; localStorage.setItem('netmap.namepos', selName.value); rerender(); };
    cbModel.onchange = function () { showModel = cbModel.checked; localStorage.setItem('netmap.model', showModel ? '1' : '0'); rerender(); };
    cbPorts.onchange = function () { showPorts = cbPorts.checked; localStorage.setItem('netmap.ports', showPorts ? '1' : '0'); rerender(); };
    cbOut.onchange = function () { showOutside = cbOut.checked; localStorage.setItem('netmap.outside2', showOutside ? '1' : '0'); rerender(); };
    document.getElementById('netmap-auto').onclick = function () {
        // one-time automatic arrangement (physics runs shortly, then stops so nothing moves any more)
        network.setOptions({physics: {enabled: true, solver: 'forceAtlas2Based', forceAtlas2Based: {springLength: 230, gravitationalConstant: -90, avoidOverlap: 0.6}}});
        network.stabilize(300);
        setTimeout(function () { network.setOptions({physics: {enabled: false}}); fitView(null, true); }, 2500);
    };
    document.getElementById('netmap-fit').onclick = function () { fitView(null, true); };
    /** Like network.fit(), but the frames of the locations / groups (with the names above the devices) fit in too. */
    function fitView(ids, anim) {
        var list = (ids || nodes.getIds()).filter(function (id) { var n = nodes.get(id); return n && !n.hidden; });
        if (!list.length) return;
        var x1 = Infinity, y1 = Infinity, x2 = -Infinity, y2 = -Infinity, inSet = {};
        function grow(a, b, c, d) { x1 = Math.min(x1, a); y1 = Math.min(y1, b); x2 = Math.max(x2, c); y2 = Math.max(y2, d); }
        list.forEach(function (id) { inSet[id] = 1; var bb = network.getBoundingBox(id); grow(bb.left, bb.top, bb.right, bb.bottom); });
        (window.netmapLocFrames ? window.netmapLocFrames() : []).forEach(function (f) { if (f.ids.some(function (id) { return inSet[id]; })) grow(f.x, f.y, f.x + f.w, f.y + f.h); });
        list.forEach(function (id) { if (groupOf(id) >= 0) { var bb = network.getBoundingBox(id); grow(bb.left - 16, bb.top - 16, bb.right + 16, bb.bottom + 16); } });
        var el = document.getElementById('netmap-canvas'), k = Math.min(el.clientWidth / (x2 - x1 + 60), el.clientHeight / (y2 - y1 + 60), 1.5);
        network.moveTo({position: {x: (x1 + x2) / 2, y: (y1 + y2) / 2}, scale: k, animation: anim ? {duration: 400} : false});
    }
    document.getElementById('netmap-refresh').onclick = function () { load(true); };
    document.getElementById('netmap-save').onclick = function () {
        post({action: 'save_layout', positions: JSON.stringify(network.getPositions())}).then(function (r) {
            if (r.ok) { savedPos = network.getPositions(); msg(TXT.saved, 'success'); } else msg(TXT.error);
        });
    };
    // ---------- Undo: snapshots of positions, link look and groups (Ctrl+Z) ----------
    var undoStack = [];
    function remember() {
        undoStack.push({pos: network.getPositions(), styles: JSON.parse(JSON.stringify(styles)), groups: JSON.parse(JSON.stringify(groups)), locs: JSON.parse(JSON.stringify(locs)), bundles: JSON.parse(JSON.stringify(bundles)), uplinks: JSON.parse(JSON.stringify(uplinks))});
        if (undoStack.length > 60) undoStack.shift();
    }
    function undo() {
        var u = undoStack.pop();
        if (!u) { msg(TXT.nothing_undo); setTimeout(function () { msg(''); }, 1500); return; }
        styles = u.styles; groups = u.groups; locs = u.locs || locs; bundles = u.bundles || bundles; uplinks = u.uplinks || uplinks;
        Object.keys(u.pos).forEach(function (id) { if (nodes.get(id)) network.moveNode(id, u.pos[id].x, u.pos[id].y); });
        rerender(); network.redraw();
        post({action: 'save_layout', positions: JSON.stringify(network.getPositions())}).then(function (r) { if (r.ok) savedPos = network.getPositions(); });
        if (window.netmapSaveStyles) window.netmapSaveStyles();
    }
    document.getElementById('netmap-undo').onclick = undo;
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && !e.shiftKey && (e.key === 'z' || e.key === 'Z') && !/INPUT|TEXTAREA|SELECT/.test(e.target.tagName || '')) { e.preventDefault(); undo(); }
    });
    var devDragFrom = {};
    network.on('dragStart', function (p) { if (p.nodes.length) { if (ADMIN && showLoc && p.nodes.some(function (i) { return /^[dm]:/.test(i); })) freezeBoxes(); remember(); devDragFrom = network.getPositions(p.nodes.concat(network.getSelectedNodes())); } });
    document.getElementById('netmap-vlan').onchange = function () { /* VLAN layer is filled in with the config parsers (phase 2b) */ };

    var PT = @js($pickerT), ADMIN = @js($canEdit), side = document.getElementById('netmap-side');
    if (!ADMIN) {   // a viewer cannot change the shared map
        network.setOptions({interaction: {dragNodes: false}});
        var alignBar = document.getElementById('netmap-align'); if (alignBar) alignBar.style.display = 'none';
    }
    // ---- backups: every change of the shared map is kept; any state (also an old personal layout) can be put back ----
    var $ = function (id) { return document.getElementById(id); };   // (the shared helper is defined further down)
    function escH(t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
    function getJsonH(q) { return fetch(URL + q, {credentials: 'same-origin', headers: {Accept: 'application/json'}}).then(function (r) { return r.json(); }); }
    if (ADMIN && $('netmap-histbtn')) {
        $('netmap-histbtn').onclick = function () { window.location.href = URL + '?tab=backups'; };
        var oldHist = function () {
            var box = $('netmap-hist'); box.style.display = ''; $('nh-body').textContent = '…';
            getJsonH('?api=history&map=' + map).then(function (r) {
                $('nh-body').innerHTML = '<table class="table table-condensed" style="margin:0"><tbody>' + (r.items || []).map(function (h) {
                    return '<tr><td>' + escH(h.at) + '</td><td>' + escH(h.kind === 'personal' ? TXT.hist_personal + ': ' + h.who : h.who) + '</td><td>' + h.loc + ' ' + escH(TXT.hist_loc) + ', ' + h.bun + ' ' + escH(TXT.hist_bun) + ', ' + h.grp + ' ' + escH(TXT.hist_grp) + ', ' + h.pos + ' ' + escH(TXT.hist_pos) + (h.lnk !== null && h.lnk !== undefined ? ', ' + h.lnk + ' ' + escH(TXT.hist_lnk) + ', ' + h.obj + ' ' + escH(TXT.hist_obj) : '') + '</td><td><button class="btn btn-default btn-xs nh-restore" data-id="' + escH(h.id) + '"><i class="fa fa-undo"></i> ' + escH(TXT.hist_restore) + '</button></td></tr>';
                }).join('') + '</tbody></table>' || '';
            }).catch(function () { $('nh-body').textContent = TXT.error; });
        };
        $('nh-close').onclick = function () { $('netmap-hist').style.display = 'none'; };
        $('nh-body').onclick = function (e) {
            var b = e.target.closest ? e.target.closest('.nh-restore') : null; if (!b || !confirm(TXT.hist_confirm)) return;
            post({action: 'restore_history', id: b.getAttribute('data-id')}).then(function (r) { if (r.ok) location.reload(); else msg(TXT.error); }).catch(function () { msg(TXT.error); });
        };
    }
    function openSide(n) {
        document.getElementById('netmap-side-title').textContent = nm(n);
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
        }
    });
    network.on('doubleClick', function (p) {
        if (p.nodes.length) { var n = nodes.get(p.nodes[0]); if (n && n._dev) window.location.href = @js(url('device')) + '/' + n._dev; }
        else if (p.edges.length) {
            var e = edges.get(p.edges[0]);
            if (e && e._port) window.location.href = @js(url('device')) + '/device=' + e._dev.replace('d:', '') + '/tab=port/port=' + e._port + '/';
        }
    });


    // ---------- selecting several nodes, aligning, snapping ----------
    var canvasEl = document.getElementById('netmap-canvas'), band = document.createElement('div'), bx = 0, by = 0, banding = false;
    band.style.cssText = 'position:absolute;border:1px dashed #337ab7;background:rgba(51,122,183,.12);display:none;z-index:4;pointer-events:none';
    canvasEl.style.position = 'relative'; canvasEl.appendChild(band);
    function bandRect(e) {
        var r = canvasEl.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top;
        return {x1: Math.min(bx, x), x2: Math.max(bx, x), y1: Math.min(by, y), y2: Math.max(by, y)};
    }
    canvasEl.addEventListener('contextmenu', function (e) { e.preventDefault(); });
    canvasEl.addEventListener('mousedown', function (e) {   // hold the RIGHT button (or Shift + left) and drag = rectangle selection
        if (!(e.button === 2 || (e.shiftKey && e.button === 0))) return;
        var r = canvasEl.getBoundingClientRect(); bx = e.clientX - r.left; by = e.clientY - r.top; banding = true;
        band.style.display = 'block'; band.style.left = bx + 'px'; band.style.top = by + 'px'; band.style.width = '0'; band.style.height = '0';
        e.stopPropagation(); e.preventDefault();
    }, true);
    document.addEventListener('mousemove', function (e) {
        if (!banding) return;
        var b = bandRect(e); band.style.left = b.x1 + 'px'; band.style.top = b.y1 + 'px'; band.style.width = (b.x2 - b.x1) + 'px'; band.style.height = (b.y2 - b.y1) + 'px';
    });
    var ctx = document.createElement('div');
    ctx.className = 'dropdown-menu'; ctx.style.cssText = 'position:absolute;display:none;z-index:6;min-width:200px';
    canvasEl.appendChild(ctx);
    function hideCtx() { ctx.style.display = 'none'; }
    document.addEventListener('mousedown', function (e) { if (!ctx.contains(e.target)) hideCtx(); }, true);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') hideCtx(); });
    function showCtx(dx, dy, nid) {   // right click: on a device = put it into a location; on an empty place = add a device / object right there
        var at = network.DOMtoCanvas({x: dx, y: dy}), items = nid ? (window.netmapNodeCtx ? window.netmapNodeCtx(nid) : []) : (window.netmapCtxItems ? window.netmapCtxItems(at) : []);
        if (!items.length) return;
        ctx.innerHTML = ''; items.forEach(function (it) {
            var li = document.createElement('li'), a = document.createElement('a');
            a.href = '#'; a.innerHTML = '<i class="fa ' + it.icon + ' fa-fw"></i> ' + it.text;
            a.onclick = function (ev) { ev.preventDefault(); hideCtx(); it.run(); };
            li.appendChild(a); ctx.appendChild(li);
        });
        ctx.style.left = dx + 'px'; ctx.style.top = dy + 'px'; ctx.style.display = 'block';
    }
    document.addEventListener('mouseup', function (e) {
        if (!banding) return;
        banding = false; band.style.display = 'none';
        var b = bandRect(e), pos = network.getPositions();
        if (b.x2 - b.x1 < 5 && b.y2 - b.y1 < 5) {   // a click, not a rectangle
            var hitN = network.getNodeAt({x: b.x1, y: b.y1});
            if (e.button === 2 && hitN !== undefined) showCtx(b.x1, b.y1, hitN);
            else if (e.button === 2 && !network.getEdgeAt({x: b.x1, y: b.y1})) showCtx(b.x1, b.y1);
            return;
        }
        var ids = Object.keys(pos).filter(function (id) {
            var d = network.canvasToDOM(pos[id]), n = nodes.get(id);
            return n && !n.hidden && d.x >= b.x1 && d.x <= b.x2 && d.y >= b.y1 && d.y <= b.y2;
        });
        network.selectNodes(ids); updAlign();
    });

    function selStubs() { return network.getSelectedNodes().filter(function (id) { return String(id).indexOf('p:') === 0; }); }
    function dropStubs() {
        var ids = selStubs().map(function (id) { return parseInt(String(id).slice(2), 10); });
        if (!ids.length) return;
        post({action: 'drop_ports', ids: JSON.stringify(ids)}).then(function (r) { if (r.ok) load(true); else msg(TXT.error); }).catch(function () { msg(TXT.error); });
    }
    document.getElementById('netmap-del').onclick = dropStubs;
    function updAlign() {
        var n = network.getSelectedNodes().length, nu = n ? units().length : 0;   // a group counts as one block
        document.querySelectorAll('.netmap-al').forEach(function (b) { b.disabled = nu < 2; });
        document.querySelectorAll('.netmap-al3').forEach(function (b) { b.disabled = nu < 3; });
        document.getElementById('netmap-del').disabled = !selStubs().length;
        if (window.netmapEditorButtons) window.netmapEditorButtons();
        var U = n ? units() : [];
        var selBox = document.getElementById('netmap-selinfo'), esc2 = function (t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); };
        if (!n) selBox.innerHTML = '';
        else {   // exactly what is selected: every block with the names of its devices, plus the button to clear it
            selBox.innerHTML = '<strong>' + esc2(TXT.selected) + ': ' + n + '</strong>' + (U.length > 1 || (U[0] && U[0].ids.length > 1) ? ' · ' + esc2(TXT.sel_blocks) + ': ' + U.length : '') + ' &nbsp;' +
                U.map(function (u, i) {
                    return '<span style="display:inline-block;margin:1px 3px;padding:1px 6px;border:1px dashed #e67e22;border-radius:3px;background:#fff">' + (U.length > 1 ? '<b>' + (i + 1) + '</b> ' : '') +
                        u.ids.map(function (x) { return esc2(nm(nodes.get(x) || {}) || x); }).join(' + ') + '</span>';
                }).join('') +
                ' <button type="button" class="btn btn-default btn-xs" id="netmap-unsel"><i class="fa fa-times"></i> ' + esc2(TXT.unselect) + '</button>';
            document.getElementById('netmap-unsel').onclick = function () { network.unselectAll(); updAlign(); network.redraw(); };
        }
        var pb = document.getElementById('netmap-bundle'); if (pb) { pb.classList.toggle('btn-primary', U.length === 2); pb.classList.toggle('btn-default', U.length !== 2); }
    }
    network.on('afterDrawing', function (ctx) {   // every selected block (a group counts as ONE block) gets a numbered dashed frame, so it is clear what a port-channel would connect
        var ids = network.getSelectedNodes(); if (!ids.length) return;
        var U = units(); if (U.length < 2 && !(U[0] && U[0].ids.length > 1)) return;
        U.forEach(function (u, i) {
            ctx.save(); ctx.strokeStyle = '#e67e22'; ctx.lineWidth = 2.4; ctx.setLineDash([8, 5]);
            ctx.strokeRect(u.box.left - 8, u.box.top - 8, u.w + 16, u.h + 16); ctx.setLineDash([]);
            ctx.fillStyle = '#e67e22'; ctx.beginPath(); ctx.arc(u.box.left - 8, u.box.top - 8, 11, 0, 2 * Math.PI); ctx.fill();
            ctx.fillStyle = '#fff'; ctx.font = 'bold 13px Arial'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText(String(i + 1), u.box.left - 8, u.box.top - 8); ctx.restore();
        });
    });
    network.on('select', updAlign); network.on('deselectNode', updAlign); network.on('deselectEdge', updAlign);

    var saveTimer = null;
    function saveLayoutSoon() {
        if (!ADMIN) return;   // viewers only look
        lastLocal = Date.now();
        clearTimeout(saveTimer);
        saveTimer = setTimeout(function () {
            post({action: 'save_layout', positions: JSON.stringify(network.getPositions())}).then(function (r) {
                if (r.ok) { savedPos = network.getPositions(); msg(TXT.saved, 'success'); } else msg(TXT.error);
            }).catch(function () { msg(TXT.error); });
        }, 700);
    }
    function sel() { var ids = network.getSelectedNodes(); return {ids: ids, pos: network.getPositions(ids)}; }
    function size(id) {   // real size of a node on the canvas (front panels are wide)
        var b = network.getBoundingBox(id);
        return b ? {w: b.right - b.left, h: b.bottom - b.top} : {w: 120, h: 40};
    }
    /** The selection as blocks: a grouped device brings its whole group (moved as one piece, the inside stays as it is). */
    function boxOf(ids) {
        var box = {left: Infinity, top: Infinity, right: -Infinity, bottom: -Infinity};
        ids.forEach(function (x) { var n = nodes.get(x); if (!n || n.hidden) return; var bb = network.getBoundingBox(x); if (bb) { box.left = Math.min(box.left, bb.left); box.top = Math.min(box.top, bb.top); box.right = Math.max(box.right, bb.right); box.bottom = Math.max(box.bottom, bb.bottom); } });
        return box;
    }
    function unitOf(ids, box) { return {ids: ids, box: box, cx: (box.left + box.right) / 2, cy: (box.top + box.bottom) / 2, w: box.right - box.left, h: box.bottom - box.top}; }
    /** Locations that are selected as a whole (all their devices): the top-most ones; each is one block with its frame. */
    function locUnits(sel, done) {
        var out = [], S = {}; sel.forEach(function (id) { S[id] = 1; });
        if (typeof locSorted !== 'function' || !locs.length) return out;
        var taken = {}, frames = {}; (window.netmapLocFrames ? window.netmapLocFrames() : []).forEach(function (f) { frames[f.id] = f; });
        locSorted().forEach(function (l) {
            if (locChain(l).some(function (x) { return taken[x.id]; })) return;
            var all = locAll(l).filter(function (id) { return nodes.get(id); }); if (!all.length) return;
            var ok = all.every(function (id) {
                if (S[id]) return true;
                var r = nodes.get(id).hidden && locRep(id); return !!(r && S['l:' + r.id]);
            });
            if (!ok) return;
            taken[l.id] = 1;
            var ids = all.slice(), vis = [];
            all.forEach(function (id) { var r = locRep(id); if (r && ids.indexOf('l:' + r.id) < 0 && nodes.get('l:' + r.id)) ids.push('l:' + r.id); });
            ids.forEach(function (id) { var n = nodes.get(id); if (n && !n.hidden) vis.push(id); });
            var box = boxOf(vis), f = frames[l.id];
            if (f) { box.left = Math.min(box.left, f.x); box.top = Math.min(box.top, f.y); box.right = Math.max(box.right, f.x + f.w); box.bottom = Math.max(box.bottom, f.y + f.h); }
            if (box.left === Infinity) return;
            ids.forEach(function (x) { done[x] = 1; });
            out.push(unitOf(ids, box));
        });
        return out;
    }
    function units() {
        var ids = network.getSelectedNodes(), done = {}, out = locUnits(ids, done);
        ids.forEach(function (id) {
            if (done[id]) return;
            var gi = typeof groupOf === 'function' ? groupOf(id) : -1;
            var all = gi >= 0 ? groups[gi].filter(function (x) { return nodes.get(x); }) : [id];
            var members = gi >= 0 && all.every(function (x) { return ids.indexOf(x) >= 0; }) ? all : [id];   // a group is ONE block only when all of it is selected; one picked device is a block of its own
            members.forEach(function (x) { done[x] = 1; });
            var box = {left: Infinity, top: Infinity, right: -Infinity, bottom: -Infinity};
            members.forEach(function (x) { var bb = network.getBoundingBox(x); if (bb) { box.left = Math.min(box.left, bb.left); box.top = Math.min(box.top, bb.top); box.right = Math.max(box.right, bb.right); box.bottom = Math.max(box.bottom, bb.bottom); } });
            out.push({ids: members, box: box, cx: (box.left + box.right) / 2, cy: (box.top + box.bottom) / 2, w: box.right - box.left, h: box.bottom - box.top});
        });
        return out;
    }
    function shift(u, dx, dy) {
        var pos = network.getPositions(u.ids);
        u.ids.forEach(function (i) { network.moveNode(i, Math.round(pos[i].x + dx), Math.round(pos[i].y + dy)); });
    }
    function align(axis) {   // axis 'y' = same height (horizontal row), 'x' = same column; groups move as one block
        var U = units(); if (U.length < 2) return;
        remember();
        var c = axis === 'y' ? 'cy' : 'cx', oc = axis === 'y' ? 'cx' : 'cy', dim = axis === 'y' ? 'w' : 'h', pad = axis === 'y' ? 60 : 50;   // room for the group frames
        var v = U.reduce(function (s, u) { return s + u[c]; }, 0) / U.length;
        U.sort(function (a, b) { return a[oc] - b[oc]; });
        var last = null, lastSize = 0;
        U.forEach(function (u) {   // keep the order along the other axis, never let two blocks overlap
            var o = u[oc];
            if (last !== null && o < last + (lastSize + u[dim]) / 2 + pad) o = last + (lastSize + u[dim]) / 2 + pad;
            last = o; lastSize = u[dim];
            shift(u, axis === 'y' ? o - u.cx : v - u.cx, axis === 'y' ? v - u.cy : o - u.cy);
        });
        network.redraw();
        saveLayoutSoon();
    }
    function distribute(axis) {   // equal gaps between the blocks
        var U = units(); if (U.length < 3) return;
        remember();
        var c = axis === 'x' ? 'cx' : 'cy';
        U.sort(function (a, b) { return a[c] - b[c]; });
        var lo = U[0][c], hi = U[U.length - 1][c], step = (hi - lo) / (U.length - 1);
        U.forEach(function (u, k) { var d = lo + step * k - u[c]; shift(u, axis === 'x' ? d : 0, axis === 'x' ? 0 : d); });
        network.redraw();
        saveLayoutSoon();
    }
    document.getElementById('netmap-al-h').onclick = function () { align('y'); };
    document.getElementById('netmap-al-v').onclick = function () { align('x'); };
    document.getElementById('netmap-di-h').onclick = function () { distribute('x'); };
    document.getElementById('netmap-di-v').onclick = function () { distribute('y'); };

    // the layout is remembered automatically: saved shortly after a node was moved (optionally snapped to a grid)
    network.on('dragEnd', function (p) {
        if (!p.nodes.length) return;
        if (snap.checked) {
            var ids = network.getSelectedNodes().length ? network.getSelectedNodes() : p.nodes, pos = network.getPositions(ids);
            ids.forEach(function (i) { network.moveNode(i, Math.round(pos[i].x / 20) * 20, Math.round(pos[i].y / 20) * 20); });
        }
        saveLayoutSoon();
    });
    var snap = document.getElementById('netmap-snap'); snap.checked = localStorage.getItem('netmap.snap') === '1';
    snap.onchange = function () { localStorage.setItem('netmap.snap', snap.checked ? '1' : '0'); };

    // ======================= EDITOR: look of links, bend handle, elbows, groups, manual links, devices =======================
    var $ = function (id) { return document.getElementById(id); };
    var stylesTimer = null;
    function saveStylesSoon() {
        if (!ADMIN) return;
        lastLocal = Date.now();
        clearTimeout(stylesTimer);
        stylesTimer = setTimeout(function () {
            post({action: 'save_styles', styles: JSON.stringify({edges: styles, groups: groups, locations: locs, bundles: bundles, uplinks: uplinks})}).then(function (r) { if (!r.ok) msg(TXT.error); }).catch(function () { msg(TXT.error); });
        }, 600);
    }
    window.netmapSaveStyles = function () { saveStylesSoon(); };
    function redrawEdge(id) { var o = edges.get(id); if (o) edges.update(toEdge(o._raw)); }
    function devNode(id) { var n = nodes.get(id); return n && (n._dev || n._own) && n._group === 'selected' ? n : null; }   // device or own object
    function selDevices() { return network.getSelectedNodes().filter(function (id) { return devNode(id); }); }
    function selReal() { return selDevices().filter(function (id) { return nodes.get(id)._dev; }); }
    function selOwn() { return selDevices().filter(function (id) { return nodes.get(id)._own; }); }
    function groupOf(id) { for (var i = 0; i < groups.length; i++) if (groups[i].indexOf(id) >= 0) return i; return -1; }

    // ---- panel with the look of one link ----
    var curEdge = null, panel = $('netmap-edge');
    function openEdge(id) {
        var o = edges.get(id); if (!o) return;
        curEdge = id;
        var e = o._raw, st = styles[id] || {};
        $('netmap-edge-title').textContent = shortPort(e.from_port) + ' ↔ ' + shortPort(e.to_port) + (e.source === 'manual' ? ' · ' + ED.manual_tag : '');
        $('ne-shape').value = o._shape;
        $('ne-bend-wrap').style.display = o._shape === 'arc' || o._shape === 'straight' ? '' : 'none';
        $('ne-bend').value = Math.round((o._bend || 0) * 100);
        $('ne-width').value = st.width || defWidth(e); $('ne-width-v').textContent = $('ne-width').value;
        $('ne-color').value = st.color || defColor(e);
        $('ne-dash').value = st.dash || (e.kind === 'stub' ? 'dashed' : 'solid');
        $('ne-arrows').value = st.arrows || 'none'; $('ne-wan').value = st.wan || '';
        $('ne-label').value = st.label || ''; $('ne-label').placeholder = autoLabel(e).replace(/\n/g, ' ') || ED.auto_label;
        $('ne-nolabel').checked = !!st.nolabel;
        $('ne-hide').innerHTML = '<i class="fa fa-eye' + (st.hidden ? '' : '-slash') + '"></i> ' + (st.hidden ? ED.unhide : ED.hide);
        fillEdgeBun(o); fillEdgeUp(o); fillEdgePorts(o);
        var manual = e.source === 'manual';
        if ($('ne-edit')) { $('ne-edit').style.display = manual ? '' : 'none'; $('ne-delete').style.display = manual ? '' : 'none'; }
        panel.style.display = '';
    }
    // ---- ports of the selected link: shown and (manual links) chosen here; the port is found by the description that names the other end ----
    var nePorts = {a: [], b: []};
    function parentSide(o) {   // 'a' / 'b' = which end of the link is superior; '' = unknown. Chosen by hand, else the end whose uplink (AGG) port this is is the subordinate one
        var st = styles[o.id] || {}; if (st.par === 'a' || st.par === 'b') return st.par;
        var r = o._raw || {}, ua = isUp(o.from, r.from_port), ub = isUp(o.to, r.to_port);
        return ua && !ub ? 'b' : ub && !ua ? 'a' : '';
    }
    function showPar(o) {
        var p = parentSide(o), na = nm(nodes.get(o.from)), nb = nm(nodes.get(o.to));
        $('ne-pa-name').textContent = na + (p === 'a' ? ' — ' + ED.par_up : p === 'b' ? ' — ' + ED.par_down : '');
        $('ne-pb-name').textContent = nb + (p === 'b' ? ' — ' + ED.par_up : p === 'a' ? ' — ' + ED.par_down : '');
        $('ne-par').innerHTML = p === 'a' ? '<i class="fa fa-arrow-down"></i> ⇅' : p === 'b' ? '<i class="fa fa-arrow-up"></i> ⇅' : '⇅ ?';
        $('ne-par-auto').style.display = (styles[o.id] || {}).par ? '' : 'none';
        $('ne-ra').style.order = p === 'b' ? 3 : 1; $('ne-rb').style.order = p === 'b' ? 1 : 3;   // the superior device is always the upper row
    }
    $('ne-par').onclick = function () { var o = edges.get(curEdge); if (!o) return; var p = parentSide(o), was = aggOn(o); setStyle({par: p === 'a' ? 'b' : 'a'}); if (was) setAgg(o, true); showPar(o); };
    $('ne-par-auto').onclick = function (ev) { ev.preventDefault(); var o = edges.get(curEdge); if (!o) return; setStyle({par: null}); showPar(o); fillEdgeUp(o); };
    function portsOf(nodeId) {
        var n = nodes.get(nodeId); if (!n || !n._dev) return Promise.resolve({ports: [], lags: []});
        if (bunPortCache[n._dev]) return Promise.resolve(bunPortCache[n._dev]);
        return getJsonH('?api=portnames&device=' + n._dev).then(function (r) { bunPortCache[n._dev] = r; return r; }).catch(function () { return {ports: [], lags: []}; });
    }
    function usedPorts(nodeId, exceptEdge) {
        var u = {}; edges.get().forEach(function (x) {
            if (x.id === exceptEdge || !x._raw) return;
            if (x.from === nodeId && x._raw.from_port) u[portKey(x._raw.from_port)] = 1;
            if (x.to === nodeId && x._raw.to_port) u[portKey(x._raw.to_port)] = 1;
        });
        return u;
    }
    function nameHit(desc, other) {   // does a port description name the device on the other end?
        var d = String(desc || '').toLowerCase(), t = String(other || '').toLowerCase().trim(); if (!d || !t) return false;
        return d.indexOf(t) >= 0 || (t.indexOf('.') > 0 && d.indexOf(t.split('.')[0]) >= 0);
    }
    function fillEdgePorts(o) {
        var e = o._raw, manual = e.source === 'manual', can = manual && ADMIN, id = o.id;
        var side = [['a', o.from, o.to, e.from_port], ['b', o.to, o.from, e.to_port]];
        $('ne-perr').textContent = '';
        $('ne-pinfo').textContent = (e.speed ? speedShort(e.speed) : '') + (e.protocol ? ' · ' + String(e.protocol).toUpperCase() : manual ? ' · ' + ED.manual_tag : '');
        $('ne-pbtns').style.display = can ? '' : 'none';
        Promise.all(side.map(function (x) { return portsOf(x[1]); })).then(function (res) {
            if (curEdge !== id) return;
            side.forEach(function (x, i) {
                var k = x[0], inp = $('ne-p' + k), all = (res[i].ports || []).concat(res[i].lags || []), other = nm(nodes.get(x[2])), used = usedPorts(x[1], id);
                inp.value = x[3] || ''; inp.readOnly = !can; inp.placeholder = can ? TXT.port_ph || '' : '';
                nePorts[k] = all;
                var hits = all.filter(function (p) { return nameHit(p.d, other); }), rest = all.filter(function (p) { return !nameHit(p.d, other); });
                $('ne-p' + k + '-list').innerHTML = hits.concat(rest).filter(function (p) { return !used[portKey(p.n)] || portKey(p.n) === portKey(x[3]); }).map(function (p) { return '<option value="' + lesc(p.n) + '">' + lesc(p.n + (p.d ? ' – ' + p.d : '') + (nameHit(p.d, other) ? ' ★' : '')) + '</option>'; }).join('');
                showPortDesc(k);
            });
            showPar(o); wanSuggest(o);
            if (can && (!e.from_port || !e.to_port)) autoPorts(o, true);
        });
    }
    function wanOnPort(nodeId, port) {   // '' / 'ext' / 'hyb': does the config of that device name this port as its WAN interface
        var n = nodes.get(nodeId), r = n && n._dev && lagMemCache[n._dev]; if (!r || !port) return '';
        var k = portKey(port), hit = '';
        (r.wan || []).forEach(function (w) { var b = String(w).split('.')[0]; if (portKey(w) === k) hit = String(w).indexOf('.') > 0 ? 'hyb' : 'ext'; else if (b === k && String(w).indexOf('.') > 0) hit = 'hyb'; });
        return hit;
    }
    function wanSuggest(o) {   // the config says the port of this link is the WAN interface: offer to mark the link as external
        var box = $('ne-wansug'); box.innerHTML = ''; if (!ADMIN || (styles[o.id] || {}).wan) return;
        var need = [o.from, o.to].filter(function (n) { var x = nodes.get(n); return x && x._dev && !lagMemCache[x._dev]; });
        Promise.all(need.map(function (n) { var d = nodes.get(n)._dev; return getJsonH('?api=lagmembers&device=' + d).then(function (r) { lagMemCache[d] = r; }).catch(function () {}); })).then(function () {
            if (curEdge !== o.id) return;
            var r = o._raw, t = wanOnPort(o.from, r.from_port) || wanOnPort(o.to, r.to_port); if (!t) return;
            box.innerHTML = '<span class="text-info"><i class="fa fa-info-circle"></i> ' + lesc(ED.wan_sug) + '</span> <button class="btn btn-default btn-xs" id="ne-wansug-ok">' + lesc(t === 'hyb' ? ED.wan_hyb : ED.wan_ext) + '</button>';
            $('ne-wansug-ok').onclick = function () { setStyle({wan: t}); $('ne-wan').value = t; box.innerHTML = ''; };
        });
    }
    function showPortDesc(k) {
        var v = portKey($('ne-p' + k).value), p = nePorts[k].filter(function (x) { return portKey(x.n) === v; })[0];
        $('ne-p' + k + '-desc').textContent = p ? [p.d, p.s ? speedShort(p.s) : '', p.u ? 'up' : 'down'].filter(Boolean).join(' · ') : '';
    }
    function autoPorts(o, quiet) {   // the port whose description contains the name of the device on the other end (and is not used by another link)
        var out = [], any = false;
        [['a', o.from, o.to], ['b', o.to, o.from]].forEach(function (x) {
            var inp = $('ne-p' + x[0]), used = usedPorts(x[1], o.id);
            if (inp.value.trim() && quiet) return;
            var c = nePorts[x[0]].filter(function (p) { return nameHit(p.d, nm(nodes.get(x[2]))) && !used[portKey(p.n)]; });
            if (c.length === 1) { inp.value = c[0].n; any = true; } else if (c.length > 1) out.push(nm(nodes.get(x[1])) + ': ' + c.map(function (p) { return p.n; }).join(', '));
            showPortDesc(x[0]);
        });
        $('ne-perr').className = 'small ' + (any && !out.length ? 'text-success' : 'text-muted');
        $('ne-perr').textContent = out.length ? ED.pfind_many + ' ' + out.join(' | ') : any ? ED.pfind_ok : quiet ? '' : ED.pfind_none;
    }
    ['a', 'b'].forEach(function (k) {
        $('ne-p' + k).addEventListener('input', function () { showPortDesc(k); });
        $('ne-p' + k).addEventListener('change', function () { showPortDesc(k); });
    });
    $('ne-pfind').onclick = function () { var o = edges.get(curEdge); if (o) autoPorts(o, false); };
    $('ne-psave').onclick = function () {
        var o = edges.get(curEdge); if (!o || !o._raw || o._raw.source !== 'manual') return; var r = o._raw;
        var link = {a_node: o.from, b_node: o.to, kind: r.kind === 'lag' ? 'lag' : 'link', note: r.note || '', a_port: $('ne-pa').value.trim(), b_port: $('ne-pb').value.trim(), label: r.kind === 'lag' ? r.from_port : '', a_ports: r.a_ports || [], b_ports: r.b_ports || [], speed: r.speed || ''};
        var id = curEdge;
        post({action: 'add_link', id: r.manual_id || '', link: JSON.stringify(link)}).then(function (x) {
            if (!x.ok) { $('ne-perr').className = 'small text-danger'; $('ne-perr').textContent = ED['err_' + x.error] || TXT.error; return; }
            msg(TXT.saved, 'success');
            load(true).then(function () { if (edges.get(id)) { network.selectEdges([id]); openEdge(id); } if (window.netmapBunRefresh) window.netmapBunRefresh(); });
        }).catch(function () { $('ne-perr').className = 'small text-danger'; $('ne-perr').textContent = TXT.error; });
    };
    // ---- uplink (AGG) port of a switch: when it fails nothing behind it works ----
    function isUp(node, port) { return !!(uplinks[node] && port && String(uplinks[node]).toLowerCase() === String(port).toLowerCase()); }
    function upEdgeOf(node) {
        var r = null;
        edges.get().forEach(function (e) { if (r || e._agg || !e._raw) return; if ((e.from === node && isUp(node, e._raw.from_port)) || (e.to === node && isUp(node, e._raw.to_port))) r = e; });
        return r;
    }
    function aggOn(o) { var r = o._raw || {}; return isUp(o.from, r.from_port) || isUp(o.to, r.to_port); }
    function setAgg(o, on) {   // the link is an AGG (uplink) link: the subordinate end's port is its uplink; if the superior end fails, the subordinate one fails too
        var r = o._raw || {}; remember();
        delete uplinks[o.from]; delete uplinks[o.to];
        if (on) {
            var p = parentSide(o) || 'a', child = p === 'a' ? [o.to, r.to_port] : [o.from, r.from_port];
            var n = nodes.get(child[0]); if (!n || !n._dev || !child[1]) { $('ne-perr').className = 'small text-danger'; $('ne-perr').textContent = ED.agg_noport; return false; }
            uplinks[child[0]] = child[1];
            if (!(styles[o.id] || {}).par) setStyle({par: p});
        }
        saveStylesSoon(); network.redraw(); return true;
    }
    function fillEdgeUp(o) {
        var box = $('ne-agg'), e = o._raw;
        if (!ADMIN) { box.innerHTML = aggOn(o) ? '<span class="label label-warning">▲ AGG</span>' : ''; return; }
        box.innerHTML = '<label style="font-weight:bold"><input type="checkbox" id="ne-aggc"' + (aggOn(o) ? ' checked' : '') + '> <span class="label label-warning">▲ AGG</span> <span class="small text-muted" style="font-weight:normal">' + lesc(ED.agg_hint) + '</span></label>';
        $('ne-aggc').onchange = function () { if (!setAgg(o, this.checked)) this.checked = false; showPar(o); };
    }
    function impactOf(start) {   // devices that stop working when `start` devices lose their uplink: everything whose uplink leads into the cut
        var cut = {}; start.forEach(function (i) { cut[i] = 1; });
        for (var again = true; again;) {
            again = false;
            Object.keys(uplinks).forEach(function (y) {
                if (cut[y]) return; var e = upEdgeOf(y); if (!e) return;
                var z = e.from === y ? e.to : e.from; if (cut[z]) { cut[y] = 1; again = true; }
            });
        }
        return Object.keys(cut);
    }
    function showImpact(start, label) {
        var ids = impactOf(start).filter(function (i) { return nodes.get(i); });
        network.selectNodes(ids); updAlign();
        var lost = ids.filter(function (i) { return start.indexOf(i) < 0; });
        msg(label + ': ' + (ids.length ? TXT.impact_cut.replace(':n', ids.length) + ' ' + ids.map(function (i) { return nm(nodes.get(i)); }).join(', ') : TXT.impact_none));
    }
    $('ne-impact').onclick = function () {
        var o = edges.get(curEdge); if (!o) return;
        var start = [o.from, o.to].filter(function (n) { return isUp(n, n === o.from ? o._raw.from_port : o._raw.to_port); });
        var wst = styles[o.id] || {};
        if (!start.length && wst.wan) {   // WAN link: the device that takes the Internet / provider line through it loses it
            var wd = [o.from, o.to].filter(function (n) { return wanOnPort(n, n === o.from ? o._raw.from_port : o._raw.to_port); });
            if (!wd.length) wd = [o.from, o.to].filter(function (n) { return (nodes.get(n) || {})._kind === 'firewall'; });
            if (!wd.length) { var ps = parentSide(o); wd = ps ? [ps === 'a' ? o.to : o.from] : [o.from, o.to]; }
            msg(TXT.impact_wan.replace(':dev', wd.map(function (n) { return nm(nodes.get(n)); }).join(', ')).replace(':label', wst.label || (wst.wan === 'hyb' ? 'WAN · VLAN' : 'WAN')));
            return;
        }
        if (!start.length) { msg(TXT.impact_none); return; }
        showImpact(start, shortPort(o._raw.from_port) + ' ↔ ' + shortPort(o._raw.to_port));
    };
    $('netmap-side-impact').onclick = function () { var id = network.getSelectedNodes()[0]; if (id) showImpact([id], nm(nodes.get(id))); };
    network.on('afterDrawing', function (ctx) {   // orange tag "AGG" at the uplink port of a switch
        Object.keys(uplinks).forEach(function (nid) {
            var n = nodes.get(nid); if (!n || n.hidden) return; var e = upEdgeOf(nid); if (!e || e.hidden) return;
            var oid = e.from === nid ? e.to : e.from, on = nodes.get(oid); if (!on || on.hidden) return;
            var pos = network.getPositions([nid, oid]), b = network.getBoundingBox(nid), cx = pos[nid].x, cy = pos[nid].y, dx = pos[oid].x - cx, dy = pos[oid].y - cy; if (!dx && !dy) return;
            var tx = dx > 0 ? (b.right - cx) / dx : dx < 0 ? (b.left - cx) / dx : Infinity, ty = dy > 0 ? (b.bottom - cy) / dy : dy < 0 ? (b.top - cy) / dy : Infinity, t = Math.min(tx, ty), len = Math.sqrt(dx * dx + dy * dy);
            var px = cx + dx * t + dx / len * 18, py = cy + dy * t + dy / len * 18;
            ctx.save(); ctx.font = 'bold 11px Arial'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            var w = ctx.measureText('▲ AGG').width + 10; ctx.fillStyle = '#e67e22'; ctx.fillRect(px - w / 2, py - 8, w, 16); ctx.fillStyle = '#fff'; ctx.fillText('▲ AGG', px, py); ctx.restore();
        });
    });
    function fillEdgeBun(o) {   // which port-channel does this physical link belong to (and put it into one)
        var sel = $('ne-bun'), cur = bunOfEdge(o.id), html = '<option value="">' + lesc(TXT.bun_none_sel) + '</option>';
        bundles.forEach(function (b) {
            var fa = b.a.indexOf(o.from) >= 0, ta = b.a.indexOf(o.to) >= 0, fb = b.b.indexOf(o.from) >= 0, tb = b.b.indexOf(o.to) >= 0;
            if (!((fa && tb) || (fb && ta))) return;   // the link must run between the two sides of the bundle
            html += '<option value="' + lesc(b.id) + '"' + (cur === b ? ' selected' : '') + '>' + lesc(b.name || TXT.bun_default) + ' (' + lesc(sideName(b.a)) + ' ⇄ ' + lesc(sideName(b.b)) + ')</option>';
        });
        sel.innerHTML = html;
        var isSrc = bundles.some(function (b) { return b.src === o.id; });
        $('ne-mkbun').style.display = (isSrc || cur) ? 'none' : '';
    }
    $('ne-mkbun').onclick = function () {   // this (logical) link IS a port-channel: physical links can be added to it afterwards
        if (!curEdge) return; var o = edges.get(curEdge); if (!o) return; var st = styles[curEdge] || {}, r = o._raw || {};
        remember();
        var b = {id: newBunId(), name: st.label || (shortPort(r.from_port) === shortPort(r.to_port) ? shortPort(r.from_port) : ''), a: [o.from], b: [o.to], members: [], color: st.color || null, open: false, src: curEdge};
        bundles.push(b); st = Object.assign({}, st, {hidden: true}); styles[curEdge] = st; redrawEdge(curEdge);
        closeEdge(); curBun = b.id; saveBun(); openBun(b);
    };
    $('ne-bun').onchange = function () {
        if (!curEdge) return;
        remember(); bundles.forEach(function (b) { b.members = b.members.filter(function (m) { return m !== curEdge; }); });
        var b = this.value ? bunById(this.value) : null; if (b) b.members.push(curEdge);
        saveBun();
    };
    function closeEdge() { curEdge = null; panel.style.display = 'none'; }
    var lastRemember = 0;
    function setStyle(patch) {
        if (!curEdge) return;
        if (Date.now() - lastRemember > 1500) remember();   // one undo step per burst of changes (sliders)
        lastRemember = Date.now();
        var st = Object.assign({}, styles[curEdge] || {}, patch);
        Object.keys(st).forEach(function (k) { if (st[k] === null || st[k] === undefined || st[k] === false || st[k] === '') delete st[k]; });
        if (Object.keys(st).length) styles[curEdge] = st; else delete styles[curEdge];
        redrawEdge(curEdge); network.redraw(); saveStylesSoon();
    }
    $('netmap-edge-close').onclick = function () { network.unselectAll(); closeEdge(); updAlign(); };
    $('ne-shape').onchange = function () {
        var v = this.value, o = edges.get(curEdge);
        setStyle({shape: v, bend: v === 'arc' ? ((o && o._bend) || .3) : null});
        openEdge(curEdge);
    };
    $('ne-bend').oninput = function () { setStyle({shape: 'arc', bend: this.value / 100}); $('ne-shape').value = 'arc'; };
    $('ne-flip').onclick = function () {   // the arc to the other side
        var o = edges.get(curEdge); if (!o) return;
        var b = o._shape === 'arc' && o._bend ? -o._bend : -.3;
        setStyle({shape: 'arc', bend: b}); openEdge(curEdge);
    };
    $('ne-width').oninput = function () { $('ne-width-v').textContent = this.value; setStyle({width: parseFloat(this.value)}); };
    $('ne-color').oninput = function () { setStyle({color: this.value}); };
    $('ne-color-auto').onclick = function () { setStyle({color: null}); openEdge(curEdge); };
    $('ne-dash').onchange = function () { setStyle({dash: this.value}); };
    $('ne-arrows').onchange = function () { setStyle({arrows: this.value === 'none' ? null : this.value}); };
    $('ne-wan').onchange = function () { setStyle({wan: this.value || null}); };
    $('ne-label').oninput = function () { setStyle({label: this.value}); };
    $('ne-nolabel').onchange = function () { setStyle({nolabel: this.checked}); };
    $('ne-reset').onclick = function () { var h = (styles[curEdge] || {}).hidden; delete styles[curEdge]; setStyle({hidden: h}); openEdge(curEdge); };
    $('ne-hide').onclick = function () {
        var h = !(styles[curEdge] || {}).hidden; setStyle({hidden: h});
        if (h && !showHidden) { network.unselectAll(); closeEdge(); updAlign(); } else openEdge(curEdge);
    };
    var cbHidden = $('netmap-showhidden'); cbHidden.checked = showHidden;
    cbHidden.onchange = function () { showHidden = cbHidden.checked; localStorage.setItem('netmap.showhidden', showHidden ? '1' : '0'); rerender(); };

    // ---- bend handle: drag the middle of a straight line or an arc ----
    function viaMid(a, b, bend) {   // the same geometry as vis-network curvedCW / curvedCCW
        if (!bend) return {x: (a.x + b.x) / 2, y: (a.y + b.y) / 2};
        var g = Math.abs(bend), C = b.x - a.x, I = a.y - b.y, L = Math.sqrt(C * C + I * I), f = .5 * g + .5;
        var ang = Math.atan2(I, C) + (bend > 0 ? f : .5 * -g + .5) * Math.PI;
        var v = {x: a.x + f * L * Math.sin(ang), y: a.y + f * L * Math.cos(ang)};
        return {x: .25 * a.x + .5 * v.x + .25 * b.x, y: .25 * a.y + .5 * v.y + .25 * b.y};
    }
    function handlePos() {
        var o = curEdge && edges.get(curEdge);
        if (!o || o.hidden || o._vert || (o._shape !== 'arc' && o._shape !== 'straight')) return null;
        var p = network.getPositions([o.from, o.to]);
        return p[o.from] && p[o.to] ? {o: o, a: p[o.from], b: p[o.to], m: viaMid(p[o.from], p[o.to], o._shape === 'arc' ? o._bend : 0)} : null;
    }
    network.on('afterDrawing', function (ctx) {
        var h = handlePos(); if (!h) return;
        var r = 7 / network.getScale();
        ctx.save(); ctx.beginPath(); ctx.arc(h.m.x, h.m.y, r, 0, 2 * Math.PI);
        ctx.fillStyle = '#fff'; ctx.fill(); ctx.lineWidth = 2.5 / network.getScale(); ctx.strokeStyle = '#337ab7'; ctx.stroke(); ctx.restore();
    });
    var bending = false;
    function domPoint(e) { var r = canvasEl.getBoundingClientRect(); return {x: e.clientX - r.left, y: e.clientY - r.top}; }
    function grab(e) {
        if (e.button !== 0 || e.shiftKey) return;
        var h = handlePos(); if (!h) return;
        var d = network.canvasToDOM(h.m), m = domPoint(e);
        if (Math.abs(d.x - m.x) > 10 || Math.abs(d.y - m.y) > 10) return;
        bending = true; remember(); e.stopPropagation(); e.preventDefault();
    }
    canvasEl.addEventListener('pointerdown', grab, true);
    canvasEl.addEventListener('mousedown', function (e) { if (bending) { e.stopPropagation(); e.preventDefault(); } }, true);
    document.addEventListener('pointermove', function (e) {
        if (!bending) return;
        var h = handlePos(); if (!h) return;
        var c = network.DOMtoCanvas(domPoint(e)), best = 0, bd = Infinity;
        for (var b = -1; b <= 1.0001; b += .02) {
            var m = viaMid(h.a, h.b, Math.abs(b) < .01 ? 0 : b), dd = (m.x - c.x) * (m.x - c.x) + (m.y - c.y) * (m.y - c.y);
            if (dd < bd) { bd = dd; best = Math.abs(b) < .01 ? 0 : Math.round(b * 100) / 100; }
        }
        var st = Object.assign({}, styles[curEdge] || {}, {shape: best ? 'arc' : 'straight'}); if (best) st.bend = best; else delete st.bend;
        styles[curEdge] = st; redrawEdge(curEdge);
        $('ne-shape').value = st.shape; $('ne-bend').value = Math.round(best * 100);
    });
    document.addEventListener('pointerup', function () { if (bending) { bending = false; saveStylesSoon(); } });

    // ---- elbow lines (right angles) are drawn here, under the nodes; vis keeps an invisible line for clicking ----
    function arrowHead(ctx, from, to, size) {
        var a = Math.atan2(to.y - from.y, to.x - from.x), m = {x: (from.x + to.x) / 2, y: (from.y + to.y) / 2};
        ctx.beginPath(); ctx.moveTo(m.x + size * Math.cos(a), m.y + size * Math.sin(a));
        ctx.lineTo(m.x + size * Math.cos(a + 2.5), m.y + size * Math.sin(a + 2.5)); ctx.lineTo(m.x + size * Math.cos(a - 2.5), m.y + size * Math.sin(a - 2.5));
        ctx.closePath(); ctx.fill();
    }
    // ---- links between devices standing one under another: straight vertical lines, side by side from left to right ----
    var vertLines = [];
    function vertical() {
        var out = {}, pairs = {}, lines = [];
        edges.get({filter: function (o) { var sh = styles[o.id] && styles[o.id].shape; return !o.hidden && !o._agg && (!sh || sh === 'straight'); }}).forEach(function (o) {
            var na = nodes.get(o.from), nb = nodes.get(o.to); if (!na || !nb || na.hidden || nb.hidden || o.from === o.to) return;
            var a, b; try { a = network.getBoundingBox(o.from); b = network.getBoundingBox(o.to); } catch (x) { return; }
            var up = a.bottom <= b.top ? [o.from, a, o.to, b] : b.bottom <= a.top ? [o.to, b, o.from, a] : null; if (!up) return;
            var lo = Math.max(up[1].left, up[3].left) + 12, hi = Math.min(up[1].right, up[3].right) - 12; if (hi - lo < 20) return;
            var k = up[0] + '|' + up[2]; (pairs[k] = pairs[k] || {lo: lo, hi: hi, top: up[1].bottom, bot: up[3].top, l: []}).l.push(o);
        });
        Object.keys(pairs).forEach(function (k) {
            var P = pairs[k];
            P.l.sort(function (x, y) { return String(x._raw.from_port || '').localeCompare(String(y._raw.from_port || ''), undefined, {numeric: true}) || String(x.id).localeCompare(String(y.id)); });
            var step = Math.min(34, (P.hi - P.lo - 10) / Math.max(1, P.l.length)), k = 0;   // from the left edge, one next to another
            P.l.forEach(function (o) {   // a line moved by the user (vx 0..1) stays where it was put
                var vx = styles[o.id] && styles[o.id].vx, x = vx !== undefined ? P.lo + vx * (P.hi - P.lo) : P.lo + 10 + (k++) * step;
                out[o.id] = 1; lines.push({o: o, x: x, y1: P.top, y2: P.bot, lo: P.lo, hi: P.hi});
            });
        });
        vertLines = lines;
        var ch = Object.keys(out).filter(function (id) { return !vertSet[id]; }).concat(Object.keys(vertSet).filter(function (id) { return !out[id]; }));
        if (ch.length) {   // only when the set changes: switch those vis lines to invisible / back
            vertSet = out;
            setTimeout(function () { edges.update(ch.map(function (id) { var o = edges.get(id); if (!o) return null; var t = toEdge(o._raw); t.hidden = o.hidden; return t; }).filter(Boolean)); }, 0);   // keep it hidden when a location / port-channel hides it
        }
    }
    // grab a vertical line with the left mouse button and drag it left / right
    var vdrag = null;
    function vertAt(e) {
        var r = canvasEl.getBoundingClientRect(), c = network.DOMtoCanvas({x: e.clientX - r.left, y: e.clientY - r.top}), tol = 7 / network.getScale();
        return vertLines.filter(function (v) { return vertSet[v.o.id] && Math.abs(c.x - v.x) < tol + v.o.width / 2 && c.y > v.y1 && c.y < v.y2; })[0];
    }
    canvasEl.addEventListener('pointerdown', function (e) {
        if (e.button !== 0 || e.shiftKey || e.ctrlKey || e.metaKey) return;
        var v = vertAt(e); if (!v) return;
        vdrag = {id: v.o.id, moved: false}; remember();
        network.unselectAll(); network.selectEdges([v.o.id]); network.body.emitter.emit('select', {nodes: [], edges: [v.o.id]});
        e.stopPropagation(); e.preventDefault();
    }, true);
    canvasEl.addEventListener('mousedown', function (e) { if (vdrag) { e.stopPropagation(); e.preventDefault(); } }, true);
    canvasEl.addEventListener('pointermove', function (e) { if (!vdrag) canvasEl.style.cursor = vertAt(e) ? 'ew-resize' : ''; });
    document.addEventListener('pointermove', function (e) {
        if (!vdrag) return;
        var v = vertLines.filter(function (l) { return l.o.id === vdrag.id; })[0]; if (!v) return;
        var r = canvasEl.getBoundingClientRect(), c = network.DOMtoCanvas({x: e.clientX - r.left, y: e.clientY - r.top});
        styles[vdrag.id] = Object.assign({}, styles[vdrag.id] || {}, {vx: Math.round(Math.max(0, Math.min(1, (c.x - v.lo) / Math.max(1, v.hi - v.lo))) * 10000) / 10000});
        vdrag.moved = true; network.redraw();
    });
    document.addEventListener('pointerup', function () { if (vdrag) { if (vdrag.moved) saveStylesSoon(); vdrag = null; } });
    network.on('click', function (p) {   // a click on a hand-drawn vertical line selects that link
        if (p.nodes.length) return;
        var c = p.pointer.canvas, tol = 6 / network.getScale();
        var hit = vertLines.filter(function (v) { return Math.abs(c.x - v.x) < tol + v.o.width / 2 && c.y > v.y1 && c.y < v.y2; })[0];
        if (hit && (!p.edges.length || p.edges[0] !== hit.o.id)) { network.unselectAll(); network.selectEdges([hit.o.id]); network.body.emitter.emit('select', {nodes: [], edges: [hit.o.id]}); }
    });
    network.on('beforeDrawing', function (ctx) {
        vertical();
        var selE = network.getSelectedEdges();
        vertLines.forEach(function (v) {
            if (!vertSet[v.o.id]) return;
            var o = v.o, col = selE.indexOf(o.id) >= 0 ? '#337ab7' : o._color;
            ctx.save(); ctx.strokeStyle = col; ctx.fillStyle = col; ctx.lineWidth = o.width; ctx.setLineDash(o.dashes || []);
            ctx.beginPath(); ctx.moveTo(v.x, v.y1); ctx.lineTo(v.x, v.y2); ctx.stroke(); ctx.setLineDash([]);
            var sz = 6 + o.width * 1.5, top = o.from === v.o.from && network.getBoundingBox(o.from).bottom <= v.y1 + 1;
            var A = {x: v.x, y: v.y1}, B = {x: v.x, y: v.y2}, F = top ? A : B, T = top ? B : A;
            if (o._arrows === 'to' || o._arrows === 'both') arrowHead(ctx, F, T, sz);
            if (o._arrows === 'from' || o._arrows === 'both') arrowHead(ctx, T, F, sz);
            if (o._vlabel) {
                ctx.font = 'bold 11px Arial'; ctx.textBaseline = 'middle';
                var ls = String(o._vlabel).split('\n'), w = Math.max.apply(null, ls.map(function (l) { return ctx.measureText(l).width; })), my = (v.y1 + v.y2) / 2;
                ctx.fillStyle = 'rgba(255,255,255,.85)'; ctx.fillRect(v.x + 4, my - ls.length * 7, w + 4, ls.length * 14);
                ctx.fillStyle = '#333'; ls.forEach(function (l, i) { ctx.fillText(l, v.x + 6, my - (ls.length - 1) * 7 + i * 14); });
            }
            ctx.restore();
        });
        edges.get({filter: function (o) { return (o._shape === 'elbow_h' || o._shape === 'elbow_v') && !o.hidden; }}).forEach(function (o) {
            var p = network.getPositions([o.from, o.to]), a = p[o.from], b = p[o.to]; if (!a || !b) return;
            var pts = o._shape === 'elbow_h' ? [a, {x: (a.x + b.x) / 2, y: a.y}, {x: (a.x + b.x) / 2, y: b.y}, b] : [a, {x: a.x, y: (a.y + b.y) / 2}, {x: b.x, y: (a.y + b.y) / 2}, b];
            var col = selE.indexOf(o.id) >= 0 ? '#337ab7' : o._color;
            ctx.save(); ctx.strokeStyle = col; ctx.fillStyle = col; ctx.lineWidth = o.width; ctx.setLineDash(o.dashes || []);
            ctx.beginPath(); ctx.moveTo(pts[0].x, pts[0].y); for (var i = 1; i < 4; i++) ctx.lineTo(pts[i].x, pts[i].y); ctx.stroke();
            ctx.setLineDash([]);
            var sz = 6 + o.width * 1.5;
            var segs = [[pts[0], pts[1]], [pts[1], pts[2]], [pts[2], pts[3]]].filter(function (q) { return Math.abs(q[0].x - q[1].x) + Math.abs(q[0].y - q[1].y) > 1; });
            if (segs.length) {   // arrows on the first / last real segment (a segment can be empty when the devices are aligned)
                var last = segs[segs.length - 1], firstS = segs[0];
                if (o._arrows === 'to' || o._arrows === 'both') arrowHead(ctx, last[0], last[1], sz);
                if (o._arrows === 'from' || o._arrows === 'both') arrowHead(ctx, firstS[1], firstS[0], sz);
            }
            ctx.restore();
        });
        // frames around grouped devices
        groups.forEach(function (g) {
            var x1 = Infinity, y1 = Infinity, x2 = -Infinity, y2 = -Infinity;
            g.forEach(function (id) { var bb = nodes.get(id) && network.getBoundingBox(id); if (bb) { x1 = Math.min(x1, bb.left); y1 = Math.min(y1, bb.top); x2 = Math.max(x2, bb.right); y2 = Math.max(y2, bb.bottom); } });
            if (x1 === Infinity) return;
            ctx.save(); ctx.strokeStyle = '#337ab7'; ctx.lineWidth = 1.5; ctx.setLineDash([6, 4]); ctx.fillStyle = 'rgba(51,122,183,.05)';
            ctx.beginPath(); ctx.rect(x1 - 14, y1 - 14, x2 - x1 + 28, y2 - y1 + 28); ctx.fill(); ctx.stroke(); ctx.restore();
        });
    });

    // ---- groups: devices that move together (e.g. a pair of core switches), stacked and aligned to the left ----
    canvasEl.addEventListener('pointerdown', function (e) {   // before vis starts dragging: select the whole group
        if (e.button !== 0 || bending || vdrag || e.shiftKey) return;   // a vertical link grabbed first is not a click on the group
        var pt = domPoint(e), id = network.getNodeAt(pt);
        if (id !== undefined) return;   // a click on a device selects just that device, also inside a group
        if (network.getEdgeAt(pt) !== undefined) return;
        var c = network.DOMtoCanvas(pt), hit = null;   // an empty spot inside the frame of a group = the whole group
        groups.forEach(function (g, gi) {
            var x1 = Infinity, y1 = Infinity, x2 = -Infinity, y2 = -Infinity;
            g.forEach(function (i) { var bb = nodes.get(i) && !nodes.get(i).hidden && network.getBoundingBox(i); if (bb) { x1 = Math.min(x1, bb.left); y1 = Math.min(y1, bb.top); x2 = Math.max(x2, bb.right); y2 = Math.max(y2, bb.bottom); } });
            if (x1 !== Infinity && c.x >= x1 - 14 && c.x <= x2 + 14 && c.y >= y1 - 14 && c.y <= y2 + 14) hit = gi;
        });
        if (hit === null) return;
        var ids = groups[hit].filter(function (x) { return nodes.get(x) && !nodes.get(x).hidden; });
        var add = e.ctrlKey || e.metaKey;   // Ctrl + click on the group frame ADDS the group to what is selected, a plain click selects only the group
        var cur = network.getSelectedNodes();
        network.selectNodes(add ? cur.filter(function (x) { return ids.indexOf(x) < 0; }).concat(ids) : ids); updAlign();
        gdrag = {ids: ids, last: c, moved: false}; e.stopPropagation(); e.preventDefault();
    }, true);
    var gdrag = null;
    document.addEventListener('pointermove', function (e) {
        if (!gdrag) return;
        var c = network.DOMtoCanvas(domPoint(e)), dx = c.x - gdrag.last.x, dy = c.y - gdrag.last.y;
        if (!gdrag.moved && Math.abs(dx) + Math.abs(dy) < 3) return;
        if (!gdrag.moved && ADMIN) { remember(); devDragFrom = network.getPositions(gdrag.ids); if (showLoc) freezeBoxes(); }
        gdrag.moved = true;
        if (ADMIN) { var pos = network.getPositions(gdrag.ids); gdrag.ids.forEach(function (i) { network.moveNode(i, pos[i].x + dx, pos[i].y + dy); }); }
        gdrag.last = c;
    });
    document.addEventListener('pointerup', function () {
        if (!gdrag) return; var g = gdrag; gdrag = null;
        if (g.moved && ADMIN) { network.body.emitter.emit('dragEnd', {nodes: g.ids}); saveLayoutSoon(); }   // the location questions ("add to / remove from the location?") run as for a normal drag
    });
    $('netmap-group').onclick = function () {
        var ids = selDevices(); if (ids.length < 2) return;
        remember();
        groups = groups.map(function (g) { return g.filter(function (x) { return ids.indexOf(x) < 0; }); }).filter(function (g) { return g.length > 1; });
        var pos = network.getPositions(ids);
        ids.sort(function (a, b) { return pos[a].y - pos[b].y; });
        var left = Math.min.apply(null, ids.map(function (i) { var bb = network.getBoundingBox(i); return bb.left; })), y = null;
        ids.forEach(function (i) {   // one under the other, left edges aligned
            var sz = size(i), bb = network.getBoundingBox(i), cx = left + (pos[i].x - bb.left);
            y = y === null ? pos[i].y : y + 26;
            var cy = y + (pos[i].y - bb.top);
            network.moveNode(i, Math.round(cx), Math.round(cy));
            y = cy + (bb.bottom - pos[i].y);
        });
        groups.push(ids); network.redraw(); saveStylesSoon(); saveLayoutSoon(); updAlign();
    };
    $('netmap-ungroup').onclick = function () {
        var ids = network.getSelectedNodes();
        remember();
        groups = groups.filter(function (g) { return !g.some(function (x) { return ids.indexOf(x) >= 0; }); });
        network.redraw(); saveStylesSoon(); updAlign();
    };

    // ======================= LOCATIONS: Lokalita > Budova/objekt > Miesto (3 levels), frames, collapse, LibreNMS proposal =======================
    function lesc(t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
    var LOC_COLORS = ['#8a6d3b', '#2e8b57', '#8e44ad', '#d35400'], LOC_LEVEL = [TXT.loc_l0, TXT.loc_l1, TXT.loc_l2, TXT.loc_l3];
    function locById(id) { for (var i = 0; i < locs.length; i++) if (locs[i].id === id) return locs[i]; return null; }
    function locDepth(l) { var d = 0, p = l.parent; while (p && d < 5) { d++; var q = locById(p); p = q ? q.parent : null; } return d; }
    function locOf(nid) { for (var i = 0; i < locs.length; i++) if (locs[i].members.indexOf(nid) >= 0) return locs[i]; return null; }
    function locChain(l) { var c = []; while (l && c.length < 5) { c.unshift(l); l = l.parent ? locById(l.parent) : null; } return c; }   // root first
    function locKids(id) { return locs.filter(function (l) { return l.parent === id; }); }
    function locAll(l) { var out = l.members.slice(); locKids(l.id).forEach(function (k) { out = out.concat(locAll(k)); }); return out; }
    function locPath(l) { return locChain(l).map(function (x) { return x.name; }).join(' › '); }
    function locColor(l) { return l.color || LOC_COLORS[locDepth(l) % 4]; }
    var showLoc = localStorage.getItem('netmap.locshow') !== '0', markLoc = localStorage.getItem('netmap.locmark') === '1';
    function locTop(nid) { var l = locOf(nid); return l ? locChain(l)[0].id : null; }
    function locRep(nid) {   // the top-most collapsed location the node is in (the node is drawn as that location)
        if (!showLoc) return null;
        var l = locOf(nid); if (!l) return null;
        var c = locChain(l); for (var i = 0; i < c.length; i++) if (c[i].collapsed) return c[i];
        return null;
    }
    function locOpen(l) { return !locChain(l).some(function (x) { return x.collapsed; }); }
    function locSorted() {   // tree order: parent, its children, ...
        var out = []; function walk(p) { locs.filter(function (l) { return (l.parent || null) === p; }).sort(function (a, b) { return a.name.localeCompare(b.name); }).forEach(function (l) { out.push(l); walk(l.id); }); }
        walk(null); return out;
    }
    function saveLoc() { saveStylesSoon(); applyLoc(); network.redraw(); fillLocView(); if (locDlg.style.display !== 'none') drawLocDlg(); }

    /** Collapsed locations: members hidden, one building node instead, links to the rest of the map merged into one line "N links". */
    /** All devices from LibreNMS are drawn with the same width (the widest one); own objects keep their size. */
    function equalizeRacks() {
        var all = nodes.get({filter: function (n) { return n._pn; }}), w = 0, upd = [];
        all.forEach(function (n) { w = Math.max(w, n._w); });
        all.forEach(function (n) {
            var cur = Math.max(n._w, n._minW || 0);
            if (cur === w) return;
            upd.push({id: n.id, image: panelSvg(n._pn, w), _minW: w});
        });
        if (upd.length) nodes.update(upd);
    }

    function applyLoc() {
        equalizeRacks();
        var upd = [], repOf = {}, eupd = [];
        nodes.get().forEach(function (n) {
            if (n._loc) return;
            var r = locRep(n.id), want = r ? true : !!n._baseHidden;
            if (r) repOf[n.id] = r.id;
            if (!!n.hidden !== want) upd.push({id: n.id, hidden: want});
        });
        if (upd.length) {
            nodes.update(upd);
            var hid = network.getSelectedNodes().filter(function (id) { return nodes.get(id) && nodes.get(id).hidden; });   // hidden things must not stay selected
            if (hid.length) { network.selectNodes(network.getSelectedNodes().filter(function (id) { return hid.indexOf(id) < 0; })); setTimeout(updAlign, 0); }
        }
        var reps = {}, have = {};
        Object.keys(repOf).forEach(function (id) { (reps[repOf[id]] = reps[repOf[id]] || []).push(id); });
        Object.keys(reps).forEach(function (lid) {
            var l = locById(lid), ids = reps[lid], pos = network.getPositions(ids), cx = 0, cy = 0, nid = 'l:' + lid;
            ids.forEach(function (i) { cx += pos[i].x; cy += pos[i].y; });
            have[nid] = 1;
            var o = {id: nid, label: '', _name: l.name, _loc: lid, _members: ids, _group: 'selected', hidden: false, shape: 'image', shapeProperties: {useImageSize: true},
                image: objectSvg({kind: 'building', label: l.name + ' (' + ids.length + ')', color: locColor(l), width: 110, height: 78}),
                title: tip(locPath(l) + '\n' + ids.length + ' ' + TXT.loc_devs + '\n' + TXT.loc_dbl_open),
                chosen: {node: function (v) { v.shadow = true; v.shadowColor = '#337ab7'; v.shadowSize = 14; v.shadowX = 0; v.shadowY = 0; }}};
            if (nodes.get(nid)) nodes.update(o); else { o.x = Math.round(cx / ids.length); o.y = Math.round(cy / ids.length); nodes.add(o); }
        });
        nodes.get({filter: function (n) { return n._loc && !have[n.id]; }}).forEach(function (n) { nodes.remove(n.id); });
        var agg = {}, haveE = {};
        edges.get().forEach(function (e) {
            if (e._agg) return;
            if (markLoc && !e._baseHidden && e._shape !== undefined) {   // links between two different sites (top level locations): orange and thicker
                var ta = locTop(e.from), tb = locTop(e.to);
                if (ta && tb && ta !== tb) {
                    var mk = {id: e.id, _color: '#e67e22', width: Math.max(e.width || 1, 3) + 1};
                    if (e._shape !== 'elbow_h' && e._shape !== 'elbow_v' && !e._vert) mk.color = {color: '#e67e22', highlight: '#337ab7', hover: '#337ab7'};
                    eupd.push(mk);
                }
            }
            var a = repOf[e.from] ? 'l:' + repOf[e.from] : e.from, b = repOf[e.to] ? 'l:' + repOf[e.to] : e.to, col = a !== e.from || b !== e.to;
            var bb = bunOfEdge(e.id), want = col ? true : (!!e._baseHidden || !!(bb && !bb.open && bundleVisible(bb)));
            if (!!e.hidden !== want) eupd.push({id: e.id, hidden: want});
            if (col && a !== b && !e._baseHidden && !nodes.get(a).hidden && !nodes.get(b).hidden) {
                var k = a < b ? a + '|' + b : b + '|' + a; agg[k] = agg[k] || {a: a, b: b, n: 0, sp: 0}; agg[k].n++; agg[k].sp += (e._raw && e._raw.speed) || 0;
            }
        });
        if (eupd.length) edges.update(eupd);
        Object.keys(agg).forEach(function (k) {
            var g = agg[k], id = 'x:' + k, lab = g.n + ' ' + (g.n === 1 ? TXT.loc_link1 : g.n < 5 ? TXT.loc_link2 : TXT.loc_link5) + (g.sp ? '\n' + speedShort(g.sp) : '');
            haveE[id] = 1;
            edges.update({id: id, from: g.a, to: g.b, _agg: true, label: lab, _vlabel: lab, width: Math.min(12, 2 + g.n), color: {color: '#555555', highlight: '#337ab7', hover: '#337ab7'},
                smooth: {enabled: false}, dashes: false, hidden: false, font: {color: '#333', strokeWidth: 0, background: 'rgba(255,255,255,.9)', bold: true},
                title: tip(lab.replace('\n', ' · ')), _raw: {id: id, from_port: '', to_port: '', speed: g.sp, kind: 'agg', source: 'agg', protocol: ''}, _color: '#555555', _shape: 'straight', _arrows: 'none'});
        });
        edges.get({filter: function (e) { return e._agg && !haveE[e.id]; }}).forEach(function (e) { edges.remove(e.id); });
    }

    /** Frames of the open locations (outer ones bigger), with the name; also used by the export. */
    var locHits = [];
    function locFrames() {
        var out = []; if (!showLoc) return out;
        locSorted().forEach(function (l) {
            if (!locOpen(l)) return;
            var ids = locAll(l).filter(function (id) { var n = nodes.get(id); return n && !n.hidden; });
            if (!ids.length) return;
            var x1 = Infinity, y1 = Infinity, x2 = -Infinity, y2 = -Infinity;
            ids.forEach(function (id) { var bb = network.getBoundingBox(id); x1 = Math.min(x1, bb.left); y1 = Math.min(y1, bb.top); x2 = Math.max(x2, bb.right); y2 = Math.max(y2, bb.bottom); });
            var d = locDepth(l), pad = 16 + 20 * (3 - Math.min(3, d)), top = pad + 24;
            var au = {x: x1 - pad, y: y1 - top, w: x2 - x1 + 2 * pad, h: y2 - y1 + pad + top}, bx = l.box, fx = au.x, fy = au.y, fx2 = au.x + au.w, fy2 = au.y + au.h;
            if (bx) { fx = Math.min(x1 - 4, bx.x); fy = Math.min(y1 - 28, bx.y); fx2 = Math.max(x2 + 4, bx.x + bx.w); fy2 = Math.max(y2 + 4, bx.y + bx.h); }   // only a device really outside the box enlarges it   // the saved size: devices moving inside it do not stretch the frame
            out.push({id: l.id, title: l.name, color: locColor(l), depth: d, ids: ids, x: fx, y: fy, w: fx2 - fx, h: fy2 - fy, auto: au});
        });
        // a parent always contains the (enlarged) frames of its sub-locations
        out.slice().sort(function (a, b) { return b.depth - a.depth; }).forEach(function (k) {
            var l = locById(k.id), par = l && l.parent ? out.filter(function (f) { return f.id === l.parent; })[0] : null;
            if (!par) return;
            var x1 = Math.min(par.x, k.x - 8), y1 = Math.min(par.y, k.y - 30), x2 = Math.max(par.x + par.w, k.x + k.w + 8), y2 = Math.max(par.y + par.h, k.y + k.h + 8);
            par.x = x1; par.y = y1; par.w = x2 - x1; par.h = y2 - y1;
        });
        return out;
    }
    network.on('beforeDrawing', function (ctx) {
        locHits = [];
        locFrames().forEach(function (f) {
            ctx.save(); ctx.strokeStyle = f.color; ctx.lineWidth = 2.2 - f.depth * .5; ctx.globalAlpha = 1; ctx.fillStyle = f.color;
            ctx.globalAlpha = .045; ctx.fillRect(f.x, f.y, f.w, f.h); ctx.globalAlpha = 1;
            ctx.beginPath(); ctx.rect(f.x, f.y, f.w, f.h); ctx.stroke();
            ctx.font = 'bold ' + (16 - f.depth * 1.5) + 'px Arial'; ctx.textBaseline = 'middle';
            var tw = ctx.measureText(f.title).width + 30;
            ctx.globalAlpha = .22; ctx.fillStyle = f.color; ctx.fillRect(f.x, f.y, f.w, 24); ctx.globalAlpha = 1;   // the whole top band is the handle
            ctx.fillStyle = f.color; ctx.fillRect(f.x, f.y, tw, 24);
            ctx.fillStyle = '#ffffff'; ctx.fillText('▾ ' + f.title, f.x + 7, f.y + 12.5); ctx.restore();
            locHits.push({id: f.id, x: f.x, y: f.y, w: f.w, h: 24, ids: f.ids});
        });
    });
    var locEdges = [], rgrow = null;
    function locHit(e) {
        var r = canvasEl.getBoundingClientRect(), c = network.DOMtoCanvas({x: e.clientX - r.left, y: e.clientY - r.top});
        for (var i = locHits.length - 1; i >= 0; i--) { var h = locHits[i]; if (c.x >= h.x && c.x <= h.x + h.w && c.y >= h.y && c.y <= h.y + h.h) return {h: h, c: c}; }
        return null;
    }
    // drag a location by its name = move everything in it; double click on the name = collapse it
    var ldrag = null;
    function rectHit(a, b, m) { return a.x < b.x + b.w + m && a.x + a.w + m > b.x && a.y < b.y + b.h + m && a.y + a.h + m > b.y; }
    function locBlocked(d, dx, dy) {
        var me = null, frames = locFrames(), kin = {}; frames.forEach(function (f) { if (f.id === d.id) me = f; });
        if (!me) return false;
        var l = locById(d.id); locChain(l).forEach(function (a) { kin[a.id] = 1; });   // itself and its parents
        (function walk(x) { kin[x.id] = 1; locKids(x.id).forEach(walk); })(l);          // and its sub-locations
        var moved = {x: me.x + dx, y: me.y + dy, w: me.w, h: me.h}, mine = {}; d.ids.forEach(function (i) { mine[i] = 1; });
        if (frames.some(function (f) { return !kin[f.id] && rectHit(moved, {x: f.x, y: f.y, w: f.w, h: f.h}, 4); })) return true;
        return nodes.get().some(function (n) {
            if (n.hidden || mine[n.id]) return false;
            var b; try { b = network.getBoundingBox(n.id); } catch (e) { return false; }
            return rectHit(moved, {x: b.left, y: b.top, w: b.right - b.left, h: b.bottom - b.top}, 4);
        });
    }
    // frame size: hold the right mouse button on the frame (its name band or border) and turn the wheel
    function frameAt(e) {
        var r = canvasEl.getBoundingClientRect(), c = network.DOMtoCanvas({x: e.clientX - r.left, y: e.clientY - r.top}), tol = 10 / (network.getScale() || 1), best = null;
        locFrames().forEach(function (f) {
            var inb = c.x >= f.x - tol && c.x <= f.x + f.w + tol && c.y >= f.y - tol && c.y <= f.y + f.h + tol, inner = c.x > f.x + tol && c.x < f.x + f.w - tol && c.y > f.y + 24 && c.y < f.y + f.h - tol;
            if (inb && !inner && (!best || f.depth >= best.depth)) best = f;
        });
        return best;
    }
    function freezeBoxes() {   // the frames keep their size from now on (until the user changes it)
        locFrames().forEach(function (f) { var l = locById(f.id); if (l && !l.box) l.box = {x: Math.round(f.x), y: Math.round(f.y), w: Math.round(f.w), h: Math.round(f.h)}; });
    }
    function shiftBoxes(id, dx, dy) {
        var l = locById(id); if (!l) return;
        (function walk(x) { if (x.box) { x.box.x += dx; x.box.y += dy; } locKids(x.id).forEach(walk); })(l);
    }
    function growFrame(id, d) {
        freezeBoxes();
        var l = locById(id), f = locFrames().filter(function (x) { return x.id === id; })[0]; if (!l || !f) return;
        var b = l.box || {x: f.x, y: f.y, w: f.w, h: f.h}, au = f.auto;
        var nx = b.x - d, ny = b.y - d, nx2 = b.x + b.w + d, ny2 = b.y + b.h + d;
        if (d < 0) { nx = Math.min(nx, au.x); ny = Math.min(ny, au.y); nx2 = Math.max(nx2, au.x + au.w); ny2 = Math.max(ny2, au.y + au.h); }
        l.box = {x: Math.round(nx), y: Math.round(ny), w: Math.round(nx2 - nx), h: Math.round(ny2 - ny)};
        network.redraw();
    }
    canvasEl.addEventListener('pointerdown', function (e) {
        if (e.button === 2 && ADMIN) { var f = frameAt(e); if (f) { remember(); rgrow = {id: f.id, moved: false}; e.stopPropagation(); e.preventDefault(); } return; }
        if (e.button !== 0 || vdrag) return;
        var t = locHit(e); if (!t) return;
        freezeBoxes(); ldrag = {id: t.h.id, ids: t.h.ids, last: t.c, moved: false}; remember(); network.selectNodes(t.h.ids); updAlign();
        e.stopPropagation(); e.preventDefault();
    }, true);
    canvasEl.addEventListener('mousedown', function (e) { if (ldrag) { e.stopPropagation(); e.preventDefault(); } }, true);
    canvasEl.addEventListener('wheel', function (e) {
        if (!rgrow) return;
        var l = locById(rgrow.id), old = l.box ? {x: l.box.x, y: l.box.y, w: l.box.w, h: l.box.h} : null, d = e.deltaY < 0 ? 20 : -20;
        growFrame(rgrow.id, d);
        var me = locFrames().filter(function (f) { return f.id === rgrow.id; })[0];
        if (d > 0 && me && locFrames().some(function (f) { return f.id !== me.id && !locChain(locById(f.id)).some(function (a) { return a.id === me.id; }) && !locChain(l).some(function (a) { return a.id === f.id; }) && rectHit(me, f, 4); })) l.box = old;
        rgrow.moved = true; network.redraw(); e.preventDefault(); e.stopPropagation(); lastWheel = Date.now();
    }, {capture: true, passive: false});
    canvasEl.addEventListener('contextmenu', function (e) { if (rgrow || (ADMIN && frameAt(e))) e.preventDefault(); });
    document.addEventListener('pointerup', function (e) { if (rgrow && e.button === 2) { if (rgrow.moved) saveLoc(); rgrow = null; } });
    function nodeUnder(e) { var r = canvasEl.getBoundingClientRect(); return network.getNodeAt({x: e.clientX - r.left, y: e.clientY - r.top}) !== undefined; }
    canvasEl.addEventListener('pointermove', function (e) { if (!ldrag && !vdrag) { var t = locHit(e); if (t) canvasEl.style.cursor = 'move'; } });
    document.addEventListener('pointermove', function (e) {
        if (!ldrag) return;
        var r = canvasEl.getBoundingClientRect(), c = network.DOMtoCanvas({x: e.clientX - r.left, y: e.clientY - r.top}), dx = c.x - ldrag.last.x, dy = c.y - ldrag.last.y;
        var pos = network.getPositions(ldrag.ids);
        // a location can neither overlap another location nor run over a device that is not in it (so nothing is absorbed by accident):
        // try the whole step, then only sideways, then only up/down; when blocked it simply stays where it is
        var step = [[dx, dy], [dx, 0], [0, dy]].filter(function (d) { return (d[0] || d[1]) && !locBlocked(ldrag, d[0], d[1]); })[0];
        if (step) { ldrag.ids.forEach(function (id) { network.moveNode(id, pos[id].x + step[0], pos[id].y + step[1]); }); ldrag.moved = true; shiftBoxes(ldrag.id, step[0], step[1]); }
        ldrag.last = c;
    });
    document.addEventListener('pointerup', function () { if (ldrag) { if (ldrag.moved) { saveLayoutSoon(); saveStylesSoon(); } ldrag = null; } });
    canvasEl.addEventListener('dblclick', function (e) {
        var t = locHit(e); if (!t) return;
        var l = locById(t.h.id); if (!l) return;
        remember(); l.collapsed = true; network.unselectAll(); saveLoc();
    });
    // collapsed location: double click opens it, dragging it moves its devices along
    network.on('doubleClick', function (p) {
        if (!p.nodes.length) return;
        var n = nodes.get(p.nodes[0]); if (!n || !n._loc) return;
        var l = locById(n._loc); if (!l) return;
        remember(); locChain(l).forEach(function (x) { x.collapsed = false; }); saveLoc();
    });
    // a device dragged into a location frame: "add it to the location?"; dragged far out of its location: "take it out?" (No = it jumps back)
    network.on('dragEnd', function (p) {
        if (!showLoc || !locs.length || !p.nodes.length) return;
        var sel = network.getSelectedNodes(), ids = (sel.length ? sel : p.nodes).filter(function (id) { return /^[dm]:/.test(id) && nodes.get(id) && !nodes.get(id).hidden && devDragFrom[id]; });
        if (!ids.length) return;
        var moved = {}; ids.forEach(function (i) { moved[i] = 1; });
        var pos = network.getPositions(ids), enter = {}, leave = {}, frames = locFrames();
        ids.forEach(function (id) {
            var cur = locOf(id), pt = pos[id];
            if (cur) {
                var rest = locAll(cur).filter(function (x) { return !moved[x] && nodes.get(x) && !nodes.get(x).hidden; });
                if (!rest.length) return;   // the whole location was moved
                var x1 = Infinity, y1 = Infinity, x2 = -Infinity, y2 = -Infinity;
                rest.forEach(function (x) { var b = network.getBoundingBox(x); x1 = Math.min(x1, b.left); y1 = Math.min(y1, b.top); x2 = Math.max(x2, b.right); y2 = Math.max(y2, b.bottom); });
                var bx = cur.box;   // the saved frame (it does not stretch while a device moves inside it)
                if (bx ? (pt.x < bx.x || pt.x > bx.x + bx.w || pt.y < bx.y || pt.y > bx.y + bx.h) : (pt.x < x1 - 16 || pt.x > x2 + 16 || pt.y < y1 - 40 || pt.y > y2 + 16)) (leave[cur.id] = leave[cur.id] || []).push(id);
                return;
            }
            var best = null;   // the deepest open location whose frame the device now stands in
            frames.forEach(function (f) { if (pt.x > f.x && pt.x < f.x + f.w && pt.y > f.y && pt.y < f.y + f.h && (!best || f.depth >= best.depth)) best = f; });
            if (best) (enter[best.id] = enter[best.id] || []).push(id);
        });
        var back = function (list) { list.forEach(function (id) { if (devDragFrom[id]) network.moveNode(id, devDragFrom[id].x, devDragFrom[id].y); }); };
        var names = function (list) { return list.map(function (i) { return nm(nodes.get(i)); }).join(', '); };
        var changed = false;
        Object.keys(leave).forEach(function (lid) {
            if (confirm(TXT.loc_ask_out.replace('%d', names(leave[lid])).replace('%l', locById(lid).name))) { locById(lid).members = locById(lid).members.filter(function (m) { return leave[lid].indexOf(m) < 0; }); delete locById(lid).box; changed = true; }
            else back(leave[lid]);
        });
        Object.keys(enter).forEach(function (lid) {
            if (confirm(TXT.loc_ask_in.replace('%d', names(enter[lid])).replace('%l', locById(lid).name))) {
                locs.forEach(function (l) { l.members = l.members.filter(function (m) { return enter[lid].indexOf(m) < 0; }); });
                locById(lid).members = locById(lid).members.concat(enter[lid]); changed = true;
            } else back(enter[lid]);
        });
        if (changed) saveLoc(); else { network.redraw(); saveStylesSoon(); }
        saveLayoutSoon();
    });
    var locDragFrom = {};
    network.on('dragStart', function (p) { locDragFrom = network.getPositions(p.nodes.filter(function (id) { return String(id).indexOf('l:') === 0; })); });
    network.on('dragEnd', function (p) {
        Object.keys(locDragFrom).forEach(function (id) {
            var n = nodes.get(id); if (!n) return;
            var to = network.getPositions([id])[id], dx = to.x - locDragFrom[id].x, dy = to.y - locDragFrom[id].y, pos = network.getPositions(n._members);
            n._members.forEach(function (m) { if (pos[m]) network.moveNode(m, pos[m].x + dx, pos[m].y + dy); }); shiftBoxes(n._loc, dx, dy);
        });
        if (Object.keys(locDragFrom).length) saveLayoutSoon();
        locDragFrom = {};
    });

    // ---- toolbar: Locations dialog + what to show (all open / all collapsed / only one location) ----
    var locView = $('netmap-locview'), locDlg = $('netmap-loc');
    function fillLocView() {
        locView.innerHTML = '<option value="">' + lesc(TXT.loc_view) + '</option><option value="_open">' + lesc(TXT.loc_all_open) + '</option><option value="_shut">' + lesc(TXT.loc_all_shut) + '</option>' +
            locSorted().map(function (l) { return '<option value="' + l.id + '">' + lesc(TXT.loc_only + ': ' + locPath(l)) + '</option>'; }).join('');
        locView.disabled = !locs.length;
    }
    var cbShow = $('netmap-locshow'), cbMark = $('netmap-locmark'); cbShow.checked = showLoc; cbMark.checked = markLoc;
    cbShow.onchange = function () { showLoc = cbShow.checked; localStorage.setItem('netmap.locshow', showLoc ? '1' : '0'); rerender(); network.redraw(); };
    cbMark.onchange = function () { markLoc = cbMark.checked; localStorage.setItem('netmap.locmark', markLoc ? '1' : '0'); rerender(); network.redraw(); };
    locView.onchange = function () {
        var v = locView.value; if (!v) return;
        remember();
        if (v === '_open') locs.forEach(function (l) { l.collapsed = false; });
        else if (v === '_shut') locs.forEach(function (l) { l.collapsed = !l.parent; });   // top level collapsed = everything in it collapsed
        else {   // only this location open: its parents and everything inside it open, all other top-level ones collapsed
            var t = locById(v), keep = {};
            locChain(t).forEach(function (x) { keep[x.id] = 1; });
            (function walk(id) { keep[id] = 1; locKids(id).forEach(function (k) { walk(k.id); }); })(t.id);
            locs.forEach(function (l) { l.collapsed = !keep[l.id]; });
            setTimeout(function () { var f = locFrames().filter(function (x) { return x.id === v; })[0]; if (f) fitView(f.ids, true); }, 50);
        }
        locView.value = ''; saveLoc();
    };
    $('netmap-loc-btn').onclick = function () { locDlg.style.display = locDlg.style.display === 'none' ? '' : 'none'; drawLocDlg(); };
    $('nl-close').onclick = function () { locDlg.style.display = 'none'; };
    function selForLoc() {   // selected devices / objects; a group comes whole; a collapsed location = its devices
        var out = [];
        network.getSelectedNodes().forEach(function (id) {
            var n = nodes.get(id); if (!n) return;
            if (n._loc) { out = out.concat(n._members); return; }
            if (!(n._dev || n._own) || n._group !== 'selected') return;
            var gi = groupOf(id); out = out.concat(gi >= 0 ? groups[gi] : [id]);
        });
        return out.filter(function (x, i) { return out.indexOf(x) === i; });
    }
    function newLocId() { var m = 0; locs.forEach(function (l) { m = Math.max(m, parseInt(l.id.slice(1), 10) || 0); }); return 'l' + (m + 1); }
    function parentOptions(skip) {
        return '<option value="">' + lesc(TXT.loc_top) + '</option>' + locSorted().filter(function (l) { return locDepth(l) < 3 && l.id !== skip && (!skip || locChain(l).every(function (x) { return x.id !== skip; })); })
            .map(function (l) { return '<option value="' + l.id + '">' + lesc(locPath(l)) + '</option>'; }).join('');
    }
    function drawLocDlg() {
        var sel = selForLoc();
        $('nl-sel').textContent = sel.length;
        $('nl-target').innerHTML = locSorted().map(function (l) { return '<option value="' + l.id + '">' + lesc(locPath(l)) + '</option>'; }).join('');
        $('nl-assign').disabled = !sel.length || !locs.length; $('nl-unassign').disabled = !sel.length;
        var rows = locSorted().map(function (l) {
            var d = locDepth(l), n = locAll(l).length;
            return '<tr data-id="' + l.id + '"><td style="padding-left:' + (6 + d * 22) + 'px">' + (d ? '└ ' : '') +
                '<input class="form-control input-sm nl-name" value="' + lesc(l.name) + '" style="display:inline-block;width:200px"></td>' +
                '<td class="small text-muted">' + lesc(LOC_LEVEL[Math.min(3, d)]) + '</td>' +
                '<td><select class="form-control input-sm nl-par">' + parentOptions(l.id) + '</select></td>' +
                '<td><input type="color" class="nl-col" value="' + locColor(l) + '" style="width:36px;height:26px;padding:0;border:0"></td>' +
                '<td class="text-center">' + n + '</td>' +
                '<td><label class="small" style="font-weight:normal"><input type="checkbox" class="nl-shut"' + (l.collapsed ? ' checked' : '') + '> ' + lesc(TXT.loc_collapsed) + '</label></td>' +
                '<td><button class="btn btn-default btn-xs nl-fit" title="' + lesc(TXT.loc_show) + '"><i class="fa fa-search"></i></button> ' +
                (locKids(l.id).length > 1 ? '<button class="btn btn-default btn-xs nl-split" title="' + lesc(TXT.loc_split) + '"><i class="fa fa-expand"></i></button> ' : '') +
                '<button class="btn btn-danger btn-xs nl-del" title="' + lesc(TXT.loc_delete) + '"><i class="fa fa-trash"></i></button></td></tr>';
        }).join('');
        $('nl-list').innerHTML = rows || '<tr><td class="text-muted">' + lesc(TXT.loc_none) + '</td></tr>';
        Array.prototype.forEach.call($('nl-list').querySelectorAll('tr[data-id]'), function (tr) {
            var l = locById(tr.getAttribute('data-id'));
            tr.querySelector('.nl-par').value = l.parent || '';
            tr.querySelector('.nl-name').onchange = function () { if (this.value.trim()) { remember(); l.name = this.value.trim().slice(0, 80); saveLoc(); } };
            tr.querySelector('.nl-par').onchange = function () { remember(); l.parent = this.value || null; saveLoc(); };
            tr.querySelector('.nl-col').onchange = function () { remember(); l.color = this.value; saveLoc(); };
            tr.querySelector('.nl-shut').onchange = function () { remember(); l.collapsed = this.checked; saveLoc(); };
            tr.querySelector('.nl-fit').onclick = function () {
                locChain(l).forEach(function (x) { x.collapsed = false; }); saveLoc();
                var ids = locAll(l).filter(function (id) { return nodes.get(id); }); if (ids.length) fitView(ids, true);
            };
            var sp = tr.querySelector('.nl-split');
            if (sp) sp.onclick = function () {   // every sub-location becomes a location of its own (own frame), named after its former parent
                if (!confirm(TXT.loc_split_q.replace(':name', l.name))) return;
                remember();
                locKids(l.id).forEach(function (k) { k.name = (l.name + ' ' + k.name).slice(0, 80); k.parent = null; delete k.box; });
                delete l.box; saveLoc();
            };
            tr.querySelector('.nl-del').onclick = function () {
                if (!confirm(TXT.loc_confirm_del.replace(':name', l.name))) return;
                remember();
                var up = l.parent ? locById(l.parent) : null;
                locKids(l.id).forEach(function (k) { k.parent = l.parent; });
                if (up) up.members = up.members.concat(l.members);
                locs = locs.filter(function (x) { return x !== l; }); saveLoc();
            };
        });
    }
    function assign(ids, l) {
        locs.forEach(function (x) { x.members = x.members.filter(function (m) { return ids.indexOf(m) < 0; }); });
        if (l) l.members = l.members.concat(ids);
    }
    // Lokalita › Budova › Poschodie › Serverovna: fill what you need, existing names are reused, the selected go to the last one
    $('nl-add').onclick = function () {
        var names = [0, 1, 2, 3].map(function (i) { return $('nl-n' + i).value.trim().slice(0, 80); }).filter(Boolean);
        if (!names.length) { $('nl-n0').focus(); return; }
        remember();
        var parent = null, l = null;
        names.forEach(function (name) {
            l = locs.filter(function (x) { return (x.parent || null) === parent && x.name.toLowerCase() === name.toLowerCase(); })[0];
            if (!l) { l = {id: newLocId(), name: name, parent: parent, color: null, collapsed: false, members: []}; locs.push(l); }
            parent = l.id;
        });
        var ids = selForLoc(); if (ids.length && $('nl-withsel').checked) assign(ids, l);
        [1, 2, 3].forEach(function (i) { $('nl-n' + i).value = ''; });   // the site stays filled: next building / floor of the same site is quick
        saveLoc();
    };
    $('nl-assign').onclick = function () { var l = locById($('nl-target').value), ids = selForLoc(); if (!l || !ids.length) return; remember(); assign(ids, l); saveLoc(); };
    $('nl-unassign').onclick = function () { var ids = selForLoc(); if (!ids.length) return; remember(); assign(ids, null); saveLoc(); };
    $('nl-librenms').onclick = function () {   // LibreNMS "Location" of every device -> top level locations (only devices not in a location yet)
        fetch(URL + '?api=locations', {credentials: 'same-origin', headers: {Accept: 'application/json'}}).then(function (r) { return r.json(); }).then(function (r) {
            var m = r.locations || {}, made = 0, put = 0;
            remember();
            Object.keys(m).forEach(function (id) {
                if (!nodes.get(id) || locOf(id)) return;
                var name = String(m[id]).slice(0, 80), l = locs.filter(function (x) { return !x.parent && x.name === name; })[0];
                if (!l) { l = {id: newLocId(), name: name, parent: null, color: null, collapsed: false, members: []}; locs.push(l); made++; }
                var gi = groupOf(id); (gi >= 0 ? groups[gi] : [id]).forEach(function (x) { if (!locOf(x)) { l.members.push(x); put++; } });
            });
            saveLoc(); msg(TXT.loc_proposed.replace(':n', put).replace(':l', made), put ? 'success' : 'info');
        }).catch(function () { msg(TXT.error); });
    };
    network.on('select', function () { if (locDlg.style.display !== 'none') drawLocDlg(); });
    network.on('deselectNode', function () { if (locDlg.style.display !== 'none') drawLocDlg(); });
    fillLocView();
    window.netmapLocFrames = locFrames;
    // right click on a device: the menu to put it (the whole group, or all selected) into a location
    window.netmapNodeCtx = function (nid) {
        var n = nodes.get(nid); if (!n || n._loc || !(n._dev || n._own)) return [];
        if (network.getSelectedNodes().indexOf(nid) < 0) { network.selectNodes([nid]); updAlign(); }
        var ids = selForLoc(); if (!ids.length) return [];
        var items = locSorted().map(function (l) {
            return {icon: 'fa-sign-in', text: TXT.loc_put + ' ' + lesc(locPath(l)), run: function () { remember(); assign(ids, l); saveLoc(); }};
        });
        items.push({icon: 'fa-plus', text: TXT.loc_newhere, run: function () { locDlg.style.display = ''; drawLocDlg(); $('nl-n0').focus(); }});
        if (ids.some(function (x) { return locOf(x); })) items.push({icon: 'fa-sign-out', text: TXT.loc_unassign, run: function () { remember(); assign(ids, null); saveLoc(); }});
        return items;
    };

    $('netmap-ungroup1').onclick = function () {   // take only the selected devices out of their group, the others stay together
        var ids = selDevices(); if (!ids.length) return;
        remember();
        groups = groups.map(function (g) { return g.filter(function (x) { return ids.indexOf(x) < 0; }); }).filter(function (g) { return g.length > 1; });
        network.redraw(); saveStylesSoon(); updAlign();
    };

    // ======================= PORT-CHANNEL BUNDLES: a logical link between two devices / two groups that collects physical links =======================
    var curBun = null, bunDlg = null;   // curBun = selected bundle id; bunDlg = {id, a, b} while the panel is open
    function bunById(id) { for (var i = 0; i < bundles.length; i++) if (bundles[i].id === id) return bundles[i]; return null; }
    function bunOfEdge(eid) { for (var i = 0; i < bundles.length; i++) if (bundles[i].members.indexOf(eid) >= 0) return bundles[i]; return null; }
    function newBunId() { var m = 0; bundles.forEach(function (b) { m = Math.max(m, parseInt(b.id.slice(1), 10) || 0); }); return 'b' + (m + 1); }
    function bundleVisible(b) { return !!(sideBox(b.a) && sideBox(b.b)); }   // when a side is not on the map the member links stay visible
    function saveBun() { saveStylesSoon(); applyLoc(); network.redraw(); }
    function sideBox(ids) {   // box of one side; a collapsed location stands for its devices
        var list = [], seen = {};
        ids.forEach(function (id) {
            var n = nodes.get(id); if (!n) return;
            var r = n.hidden ? locRep(id) : null, t = r ? 'l:' + r.id : id;
            if (!seen[t] && nodes.get(t) && !nodes.get(t).hidden) { seen[t] = 1; list.push(t); }
        });
        if (!list.length) return null;
        var b = boxOf(list), pad = list.length > 1 ? 16 : 0;
        return {left: b.left - pad, top: b.top - pad, right: b.right + pad, bottom: b.bottom + pad};
    }
    function rayPt(b, c, d) {   // where the ray from the centre c in direction d leaves the box b
        var hx = (b.right - b.left) / 2, hy = (b.bottom - b.top) / 2, t = Math.min(Math.abs(d.x) > 1e-6 ? hx / Math.abs(d.x) : Infinity, Math.abs(d.y) > 1e-6 ? hy / Math.abs(d.y) : Infinity);
        return {x: c.x + d.x * t, y: c.y + d.y * t};
    }
    function clampIn(b, p) { return {x: Math.max(b.left, Math.min(b.right, p.x)), y: Math.max(b.top, Math.min(b.bottom, p.y))}; }
    function rayExit(b, p, d) {   // leave the box b from the inner point p in direction d
        var tx = d.x > 1e-6 ? (b.right - p.x) / d.x : d.x < -1e-6 ? (b.left - p.x) / d.x : Infinity, ty = d.y > 1e-6 ? (b.bottom - p.y) / d.y : d.y < -1e-6 ? (b.top - p.y) / d.y : Infinity, t = Math.max(0, Math.min(tx, ty));
        return {x: p.x + d.x * t, y: p.y + d.y * t};
    }
    function edgeMid(b, c, d, side) {   // middle of the side of box b (the chosen one, else the one the ray from its centre c in direction d crosses)
        var hx = (b.right - b.left) / 2, hy = (b.bottom - b.top) / 2;
        if (side === 'top') return {x: c.x, y: b.top}; if (side === 'bottom') return {x: c.x, y: b.bottom};
        if (side === 'left') return {x: b.left, y: c.y}; if (side === 'right') return {x: b.right, y: c.y};
        if (Math.abs(d.x) * hy > Math.abs(d.y) * hx) return {x: d.x > 0 ? b.right : b.left, y: c.y};
        return {x: c.x, y: d.y > 0 ? b.bottom : b.top};
    }
    /** The bundles as lines (used for drawing, clicking and the export). */
    function bundleLines() {
        var out = [], pair = {};
        bundles.forEach(function (b) {
            var A = sideBox(b.a), B = sideBox(b.b); if (!A || !B) return;
            var ca = {x: (A.left + A.right) / 2, y: (A.top + A.bottom) / 2}, cb = {x: (B.left + B.right) / 2, y: (B.top + B.bottom) / 2};
            var dx = cb.x - ca.x, dy = cb.y - ca.y, L = Math.sqrt(dx * dx + dy * dy); if (L < 10) return;
            var k = (A.left + '|' + A.top + '|' + B.left + '|' + B.top), k2 = (B.left + '|' + B.top + '|' + A.left + '|' + A.top), key = k < k2 ? k : k2, i = pair[key] = (pair[key] || 0) + 1;
            var d = {x: dx / L, y: dy / L}, off = (i - 1) * 16, nx = -d.y * off, ny = d.x * off;
            var oa = clampIn(A, {x: ca.x + (b.dx || 0), y: ca.y + (b.dy || 0)}), ob = clampIn(B, {x: cb.x + (b.dx || 0), y: cb.y + (b.dy || 0)});
            var p1 = rayExit(A, oa, d), p2 = rayExit(B, ob, {x: -d.x, y: -d.y}), n = 0, sp = 0;
            var each = {};
            b.members.forEach(function (m) { var e = edges.get(m); if (e && !e._agg) { n++; var v = (e._raw && e._raw.speed) || 0; sp += v; each[v] = 1; } });
            var se = b.src && edges.get(b.src); if (se && !n) sp += (se._raw && se._raw.speed) || 0; else if (se) sp = sp || ((se._raw && se._raw.speed) || 0);
            if (b.edge) { p1 = edgeMid(A, ca, d, b.sa); p2 = edgeMid(B, cb, {x: -d.x, y: -d.y}, b.sb); }   // option: the line ends in the middle of the box side facing the other end
            p1 = {x: p1.x + nx, y: p1.y + ny}; p2 = {x: p2.x + nx, y: p2.y + ny};
            var mid0 = {x: (p1.x + p2.x) / 2, y: (p1.y + p2.y) / 2}, bd = b.bend || 0, Ln = Math.sqrt(Math.pow(p2.x - p1.x, 2) + Math.pow(p2.y - p1.y, 2)) || 1;
            var ctrl = bd ? {x: mid0.x - d.y * bd * Ln, y: mid0.y + d.x * bd * Ln} : null;   // control point of the quadratic curve
            out.push({b: b, p1: p1, p2: p2, ctrl: ctrl, mid: ctrl ? {x: (p1.x + 2 * ctrl.x + p2.x) / 4, y: (p1.y + 2 * ctrl.y + p2.y) / 4} : mid0, n: n, speed: sp, color: b.color || '#6f42c1', width: Math.min(14, 3 + n * 1.3),
                label: (b.name || TXT.bun_default) + (n ? ' ' + (Object.keys(each).length === 1 && sp && n > 1 ? n + '×' + speedShort(sp / n) : '×' + n) : '') + (sp ? (n > 1 ? ' = ' : ' · ') + speedShort(sp) : '')});
        });
        return out;
    }
    window.netmapBundleLines = bundleLines;
    network.on('afterDrawing', function (ctx) {
        bundleLines().forEach(function (l) {
            ctx.save(); ctx.lineCap = 'round';
            var path = function () { ctx.beginPath(); ctx.moveTo(l.p1.x, l.p1.y); if (l.ctrl) ctx.quadraticCurveTo(l.ctrl.x, l.ctrl.y, l.p2.x, l.p2.y); else ctx.lineTo(l.p2.x, l.p2.y); };
            if (curBun === l.b.id) { ctx.strokeStyle = '#337ab7'; ctx.lineWidth = l.width + 6; ctx.globalAlpha = .35; path(); ctx.stroke(); ctx.globalAlpha = 1; }
            ctx.strokeStyle = l.color; ctx.lineWidth = l.width; path(); ctx.stroke();
            ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 1; ctx.setLineDash([2, 6]); ctx.globalAlpha = .7; path(); ctx.stroke(); ctx.setLineDash([]); ctx.globalAlpha = 1;
            ctx.font = 'bold 12px Arial'; ctx.textBaseline = 'middle'; ctx.textAlign = 'center';
            var w = ctx.measureText(l.label).width + 12;
            ctx.fillStyle = 'rgba(255,255,255,.95)'; ctx.fillRect(l.mid.x - w / 2, l.mid.y - 10, w, 20);
            ctx.strokeStyle = l.color; ctx.lineWidth = 1.5; ctx.strokeRect(l.mid.x - w / 2, l.mid.y - 10, w, 20);
            ctx.fillStyle = '#333'; ctx.fillText(l.label, l.mid.x, l.mid.y + .5); ctx.restore();
        });
    });
    function bunAt(c) {
        var tol = 8 / network.getScale(), hit = null;
        bundleLines().forEach(function (l) {
            for (var i = 0; i <= 24; i++) {   // sample the (possibly curved) line
                var t = i / 24, u = 1 - t, q = l.ctrl || {x: (l.p1.x + l.p2.x) / 2, y: (l.p1.y + l.p2.y) / 2};
                var x = u * u * l.p1.x + 2 * u * t * q.x + t * t * l.p2.x, y = u * u * l.p1.y + 2 * u * t * q.y + t * t * l.p2.y;
                if (Math.sqrt((c.x - x) * (c.x - x) + (c.y - y) * (c.y - y)) < tol + l.width / 2) { hit = l.b; break; }
            }
        });
        return hit;
    }
    // drag the whole port-channel line left/right/up/down (the line stays inside the two blocks)
    var bdrag = null;
    function domC(e) { var r = canvasEl.getBoundingClientRect(); return network.DOMtoCanvas({x: e.clientX - r.left, y: e.clientY - r.top}); }
    canvasEl.addEventListener('pointerdown', function (e) {
        if (e.button !== 0 || e.shiftKey || e.ctrlKey || e.metaKey) return;
        var c = domC(e), b = bunAt(c); if (!b) return;
        remember(); bdrag = {b: b, x: c.x, y: c.y, dx: b.dx || 0, dy: b.dy || 0, moved: false};
        e.stopPropagation(); e.preventDefault();
    }, true);
    canvasEl.addEventListener('mousedown', function (e) { if (bdrag) { e.stopPropagation(); e.preventDefault(); } }, true);
    canvasEl.addEventListener('pointermove', function (e) { if (!bdrag && !vdrag) canvasEl.style.cursor = bunAt(domC(e)) ? 'move' : ''; });
    document.addEventListener('pointermove', function (e) {
        if (!bdrag) return; var c = domC(e);
        bdrag.b.dx = Math.round(bdrag.dx + c.x - bdrag.x); bdrag.b.dy = Math.round(bdrag.dy + c.y - bdrag.y); bdrag.moved = true; network.redraw();
    });
    document.addEventListener('pointerup', function () {
        if (!bdrag) return; var m = bdrag.moved, b = bdrag.b; bdrag = null;
        if (m) saveStylesSoon(); else { curBun = b.id; openBun(b); network.redraw(); }
    });
    network.on('click', function (p) {
        if (p.nodes.length) return;
        var b = bunAt(p.pointer.canvas);
        if (b) { network.unselectAll(); curBun = b.id; openBun(b); network.redraw(); }
        else if (curBun) { curBun = null; $('netmap-bun').style.display = 'none'; bunDlg = null; network.redraw(); }
    });
    network.on('doubleClick', function (p) { if (!p.nodes.length && bunAt(p.pointer.canvas)) { /* handled by click */ } });

    // ---- the panel: name, colour, which physical links belong to it ----
    function edgeLabel(e) {
        var a = nodes.get(e.from), b = nodes.get(e.to), r = e._raw || {};
        return nm(a || {}) + ' ' + shortPort(r.from_port || '') + ' ↔ ' + nm(b || {}) + ' ' + shortPort(r.to_port || '') + (r.speed ? ' · ' + speedShort(r.speed) : '');
    }
    function bunCandidates(A, B, cur) {
        var a = {}, z = {}; A.forEach(function (x) { a[x] = 1; }); B.forEach(function (x) { z[x] = 1; });
        return edges.get().filter(function (e) {
            if (e._agg || e._raw.kind === 'agg' || e.id.indexOf('e:s') === 0) return false;   // merged location lines and "?" stubs
            if (!((a[e.from] && z[e.to]) || (z[e.from] && a[e.to]))) return false;
            if (styles[e.id] && styles[e.id].hidden && !(cur && cur.members.indexOf(e.id) >= 0)) return false;   // hidden by the user = gone
            if (bundles.some(function (x) { return x.src === e.id; })) return false;   // the logical link itself is not a member
            var o = bunOfEdge(e.id); return !o || o === cur;
        });
    }
    function openBun(b) {   // edit an existing bundle
        bunDlg = {id: b.id, a: b.a, b: b.b};
        drawBun(b);
    }
    function drawBun(b) {
        var panel = $('netmap-bun'), cand = bunCandidates(bunDlg.a, bunDlg.b, b);
        $('nb-title').textContent = b ? TXT.bun_edit : TXT.bun_new;
        $('nb-name').value = b ? b.name : (bunDlg.name || '');
        $('nb-color').value = b && b.color ? b.color : '#6f42c1';
        $('nb-open').checked = b ? !!b.open : false;
        $('nb-edge').checked = b ? !!b.edge : false; drawSideSel(b);
        $('nb-bend').value = b ? Math.round((b.bend || 0) * 100) : 0;
        if ($('nb-na')) {
            var opt = function (ids) { return ids.map(function (i) { return '<option value="' + lesc(i) + '">' + lesc(nm(nodes.get(i) || {})) + '</option>'; }).join(''); };
            $('nb-na').innerHTML = opt(bunDlg.a); $('nb-nb').innerHTML = opt(bunDlg.b); fillBunPorts('a'); fillBunPorts('b');
        }
        fillBunLags(b);
        $('nb-delete').style.visibility = b ? 'visible' : 'hidden';
        $('nb-sides').textContent = sideName(bunDlg.a) + '  ⇄  ' + sideName(bunDlg.b);
        var have = {}; (b ? b.members : []).forEach(function (m) { have[m] = 1; });
        var seen = {}; edges.get().forEach(function (e) {   // one port = one cable: count how often every port is used
            if (e._agg || !e._raw) return;
            [[e.from, e._raw.from_port], [e.to, e._raw.to_port]].forEach(function (x) { if (x[1]) { var k = x[0] + '|' + String(x[1]).toLowerCase(); seen[k] = (seen[k] || 0) + 1; } });
        });
        var noPortWarn = function (e) {
            var r = e._raw; return r.source === 'manual' && (!r.from_port || !r.to_port) ? ' <span class="text-warning small"><i class="fa fa-exclamation-triangle"></i> ' + lesc(TXT.bun_noport) + '</span>' : '';
        };
        var dupWarn = function (e) {
            var r = e._raw, d = (r.from_port && seen[e.from + '|' + String(r.from_port).toLowerCase()] > 1) || (r.to_port && seen[e.to + '|' + String(r.to_port).toLowerCase()] > 1);
            return d ? ' <span class="text-danger small"><i class="fa fa-warning"></i> ' + lesc(TXT.bun_dupport) + '</span>' : '';
        };
        var rows = cand.map(function (e) {
            return '<label style="display:block;font-weight:normal"><input type="checkbox" class="nb-m" value="' + lesc(e.id) + '"' + ((b ? have[e.id] : true) ? ' checked' : '') + '> ' + lesc(edgeLabel(e)) +
                dupWarn(e) + noPortWarn(e) + (e._raw.source !== 'manual' ? ' <span class="text-muted small" title="' + lesc(TXT.bun_auto_tip) + '">(' + lesc(TXT.bun_auto) + ' · ' + lesc(e._raw.protocol || 'LibreNMS') +  (e._raw.kind === 'lag' ? ', Po' : '') + ')</span> <a href="#" class="nb-hide small text-danger" data-e="' + lesc(e.id) + '"><i class="fa fa-eye-slash"></i> ' + lesc(ED.hide) + '</a>' : '') + (e._raw.source === 'manual' ? ' <span class="text-muted small">(' + lesc(ED.manual_tag) + ')</span>' + (window.netmapEditLink ? ' <a href="#" class="nb-edit small" data-e="' + lesc(e.id) + '"><i class="fa fa-pencil"></i> ' + lesc(ED.edit) + '</a> <a href="#" class="nb-del small text-danger" data-e="' + lesc(e.id) + '"><i class="fa fa-trash"></i> ' + lesc(ED.delete) + '</a>' : '') : '') + '</label>';
        }).join('');
        $('nb-members').onclick = function (ev) {   // edit the port / speed of a manual link without leaving the panel
            var h = ev.target.closest ? ev.target.closest('.nb-hide') : null;
            if (h) { ev.preventDefault(); hideLinks([h.getAttribute('data-e')]); return; }
            var d = ev.target.closest ? ev.target.closest('.nb-del') : null;
            if (d) {   // delete the manual cable itself
                ev.preventDefault(); var oo = edges.get(d.getAttribute('data-e')); if (!oo || !oo._raw || !oo._raw.manual_id || !confirm(ED.confirm_del)) return;
                post({action: 'delete_link', id: oo._raw.manual_id}).then(function (r) {
                    if (!r.ok) { msg(TXT.error); return; }
                    remember(); bundles.forEach(function (b) { b.members = b.members.filter(function (m) { return m !== oo.id; }); });
                    edges.remove(oo.id); window.netmapBunRefresh(); saveBun();   // gone at once, the reload below only confirms it
                    load(true).then(function () { window.netmapBunRefresh(); });
                }).catch(function () { msg(TXT.error); });
                return;
            }
            var a = ev.target.closest ? ev.target.closest('.nb-edit') : null; if (!a) return; ev.preventDefault();
            var o = edges.get(a.getAttribute('data-e')); if (o && window.netmapEditLink) window.netmapEditLink(o.from, o.to, o._raw);
        };
        $('nb-members').innerHTML = rows || '<span class="text-muted">' + lesc(TXT.bun_none) + '</span>';
        panel.style.display = '';
    }
    function sideName(ids) { return ids.map(function (i) { return nm(nodes.get(i) || {}); }).join(' + '); }
    $('netmap-bundle').onclick = function () {
        var U = units(); if (U.length !== 2) return;
        var real = function (u) { return u.ids.filter(function (id) { var n = nodes.get(id); return n && (n._dev || n._own); }); };
        bunDlg = {id: null, a: real(U[0]), b: real(U[1])}; if (!bunDlg.a.length || !bunDlg.b.length) return;
        remember();   // the port-channel exists at once (the panel saves by itself); links between the sides are ticked
        var nb = {id: newBunId(), name: '', a: bunDlg.a, b: bunDlg.b, members: bunCandidates(bunDlg.a, bunDlg.b, null).map(function (e) { return e.id; }), color: null, open: false, bend: 0};
        bundles.push(nb); curBun = nb.id; saveBun(); openBun(nb);
    };
    $('nb-close').onclick = function () { $('netmap-bun').style.display = 'none'; bunDlg = null; curBun = null; network.redraw(); };
    // the logical port-channel interface (what the switch itself shows as a port; VLANs / IPs live on it) of every device of the bundle
    // port names differ between vendors (e1/1/53 / ethernet1/1/53 / ether3 / igb0): compare the number part and let the letters be an abbreviation of each other
    function portSame(a, b) {
        var x = String(a).toLowerCase().replace(/\s+/g, ''), y = String(b).toLowerCase().replace(/\s+/g, ''); if (x === y) return true;
        var ta = x.match(/(\d+(?:[\/:.]\d+)*)$/), tb = y.match(/(\d+(?:[\/:.]\d+)*)$/); if (!ta || !tb || ta[1] !== tb[1]) return false;
        var pa = x.slice(0, ta.index), pb = y.slice(0, tb.index); return pa === '' || pb === '' || pa.indexOf(pb) === 0 || pb.indexOf(pa) === 0;
    }
    var lagMemCache = {};
    function portKey(x) { return String(x || '').toLowerCase().replace(/\s+/g, ''); }
    function checkLag(b, nid) {   // never blocks: only tells whether LibreNMS / the config confirm that the cables are members of the typed port-channel
        var inp = document.querySelector('.nb-lag[data-n="' + nid + '"]'), n = nodes.get(nid); if (!inp || !n || !n._dev) return;
        var out = document.getElementById('nb-lagc-' + nid.replace(':', '')); if (!out) { out = document.createElement('div'); out.id = 'nb-lagc-' + nid.replace(':', ''); out.className = 'small'; inp.parentNode.parentNode.insertBefore(out, inp.parentNode.nextSibling); }
        var val = inp.value.trim(); if (!val) { out.innerHTML = ''; return; }
        var run = function (r) {
            var lag = (r.lags || []).filter(function (l) { return l.n.toLowerCase().replace(/\s+/g, '') === val.toLowerCase().replace(/\s+/g, ''); })[0];
            var ports = []; b.members.forEach(function (m) { var e = edges.get(m); if (!e || !e._raw) return; var p = e.from === nid ? e._raw.from_port : e.to === nid ? e._raw.to_port : ''; if (p && e._raw.kind !== 'lag') ports.push(p); });
            if (!lag || !lag.m.length) { out.innerHTML = '<span class="text-muted">' + lesc(TXT.lag_unknown) + '</span>'; return; }
            var bad = ports.filter(function (p) { return !lag.m.some(function (m) { return portSame(p, m); }); });
            out.innerHTML = !ports.length ? '' : bad.length ? '<span class="text-warning"><i class="fa fa-exclamation-triangle"></i> ' + lesc(TXT.lag_bad.replace(':ports', bad.join(', ')).replace(':lag', lag.n)) + '</span>'
                : '<span class="text-success"><i class="fa fa-check"></i> ' + lesc(TXT.lag_ok.replace(':lag', lag.n)) + '</span>';
        };
        if (lagMemCache[n._dev]) run(lagMemCache[n._dev]); else getJson('?api=lagmembers&device=' + n._dev).then(function (r) { lagMemCache[n._dev] = r; run(r); }).catch(function () {});
    }
    /** A device without a chosen port-channel: take the one whose members (LibreNMS ifStack / config) contain ALL the cables of the bundle on that device (only when exactly one fits). */
    function autoLags(list) {
        var need = {};
        list.forEach(function (b) { b.a.concat(b.b).forEach(function (i) { var n = nodes.get(i); if (n && n._dev && !(b.lag && b.lag[i]) && !lagMemCache[n._dev]) need[n._dev] = 1; }); });
        return Promise.all(Object.keys(need).map(function (d) { return getJson('?api=lagmembers&device=' + d).then(function (r) { lagMemCache[d] = r; }).catch(function () {}); })).then(function () {
            var changed = false;
            list.forEach(function (b) {
                b.lag = b.lag || {};
                b.a.concat(b.b).forEach(function (i) {
                    var n = nodes.get(i), r = n && n._dev && lagMemCache[n._dev]; if (!r || b.lag[i]) return;
                    var ports = []; b.members.forEach(function (m) { var e = edges.get(m); if (!e || !e._raw || e._raw.kind === 'lag') return; var p = e.from === i ? e._raw.from_port : e.to === i ? e._raw.to_port : ''; if (p) ports.push(p); });
                    if (!ports.length) return;
                    var fit = (r.lags || []).filter(function (l) { return l.m.length && ports.every(function (p) { return l.m.some(function (m) { return portSame(p, m); }); }); });
                    if (fit.length === 1) { b.lag[i] = fit[0].n; changed = true; }
                });
            });
            if (changed && ADMIN) saveStylesSoon();
            return changed;
        });
    }
    function fillBunLags(b) {
        var box = $('nb-lags'); if (!box) return;
        if (!b) { box.innerHTML = ''; return; }
        b.lag = b.lag || {};
        var devs = b.a.concat(b.b).filter(function (i) { var n = nodes.get(i); return n && n._dev; });
        devs.forEach(function (i) {   // fill from the automatic port-channel links of the bundle
            if (b.lag[i]) return;
            b.members.forEach(function (m) { var e = edges.get(m); if (b.lag[i] || !e || !e._raw || e._raw.kind !== 'lag') return; var p = e.from === i ? e._raw.from_port : e.to === i ? e._raw.to_port : ''; if (p) b.lag[i] = p; });
        });
        if (!devs.every(function (i) { return b.lag[i]; })) autoLags([b]).then(function (ch) { if (ch && bunDlg && bunDlg.id === b.id) fillBunLags(b); });
        box.innerHTML = '<strong class="small">' + lesc(TXT.bun_lag) + ':</strong>' + devs.map(function (i) {
            return '<div class="form-inline" style="margin-top:3px"><span class="small" style="display:inline-block;width:150px">' + lesc(nm(nodes.get(i))) + '</span> <input class="form-control input-sm nb-lag" data-n="' + lesc(i) + '" list="nb-lagl-' + lesc(i.replace(':', '')) + '" value="' + lesc(b.lag[i] || '') + '" placeholder="Po…" style="width:190px"><datalist id="nb-lagl-' + lesc(i.replace(':', '')) + '"></datalist></div>';
        }).join('');
        devs.forEach(function (i) {
            var n = nodes.get(i), dl = document.getElementById('nb-lagl-' + i.replace(':', ''));
            var show = function (r) {   // port-channels known to LibreNMS + those found in the device config (e.g. pfSense lagg0)
                var have = {}, h = '';
                (r.lags || []).forEach(function (p) { have[portKey(p.n)] = 1; h += '<option value="' + lesc(p.n) + '">' + lesc(p.n + (p.d ? ' – ' + p.d : '')) + '</option>'; });
                ((lagMemCache[n._dev] || {}).lags || lagMemCache[n._dev] || []).forEach(function (l) { if (l && l.n && !have[portKey(l.n)]) { have[portKey(l.n)] = 1; h += '<option value="' + lesc(l.n) + '">' + lesc(l.n + ' – config') + '</option>'; } });
                dl.innerHTML = h;
            };
            var go = function () { if (bunPortCache[n._dev]) show(bunPortCache[n._dev]); else getJson('?api=portnames&device=' + n._dev).then(function (r) { bunPortCache[n._dev] = r; show(r); }).catch(function () {}); };
            if (lagMemCache[n._dev]) go(); else getJson('?api=lagmembers&device=' + n._dev).then(function (r) { lagMemCache[n._dev] = r; }).catch(function () {}).then(go);
        });
        devs.forEach(function (i) { checkLag(b, i); });
        Array.prototype.forEach.call(box.querySelectorAll('.nb-lag'), function (inp) {
            inp.onchange = function () { resolvePort(inp, 'nb-lagl-' + inp.getAttribute('data-n').replace(':', '')); var bb = bunDlg && bunDlg.id ? bunById(bunDlg.id) : null; if (!bb) return; bb.lag = bb.lag || {}; if (inp.value.trim()) bb.lag[inp.getAttribute('data-n')] = inp.value.trim(); else delete bb.lag[inp.getAttribute('data-n')]; persistBun(); checkLag(bb, inp.getAttribute('data-n')); };
        });
    }
    function drawSideSel(b) {   // a small rectangle per end: click an edge (it turns green) = the line ends in the middle of that edge
        var box = $('nb-sidesel'); if (!box) return;
        box.style.display = b && b.edge ? '' : 'none'; if (!b || !b.edge) return;
        var seg = {top: [4, 2, 52, 5], bottom: [4, 35, 52, 5], left: [2, 4, 5, 32], right: [53, 4, 5, 32]};
        box.innerHTML = [['a', 'sa', b.a], ['b', 'sb', b.b]].map(function (r) {
            var cur = b[r[1]] || '';
            return '<span style="display:inline-block;margin-right:18px;vertical-align:top"><span class="small" style="display:block">' + lesc(sideName(r[2])) + '</span><svg width="60" height="42" style="cursor:pointer"><rect x="7" y="7" width="46" height="28" fill="#2b2f38" stroke="none"/>' +
                Object.keys(seg).map(function (k) { var s = seg[k]; return '<rect data-k="' + r[1] + '|' + k + '" x="' + s[0] + '" y="' + s[1] + '" width="' + s[2] + '" height="' + s[3] + '" fill="' + (cur === k ? '#2ecc40' : '#c9ccd1') + '"/>'; }).join('') + '</svg></span>';
        }).join('');
        Array.prototype.forEach.call(box.querySelectorAll('rect[data-k]'), function (el) {
            el.onclick = function () { var kk = el.getAttribute('data-k').split('|'); b[kk[0]] = b[kk[0]] === kk[1] ? '' : kk[1]; drawSideSel(b); persistBun(); network.redraw(); };
        });
    }
    var bunStamp = 0, bunTimer = null;
    function persistBun() {   // every change in the panel is saved at once (no Save button)
        var b = bunDlg && bunDlg.id ? bunById(bunDlg.id) : null; if (!b) return;
        if (Date.now() - bunStamp > 1500) remember(); bunStamp = Date.now();
        b.name = $('nb-name').value.trim().slice(0, 80); b.open = $('nb-open').checked; b.edge = $('nb-edge').checked; drawSideSel(b);
        b.members = Array.prototype.slice.call(document.querySelectorAll('#nb-members .nb-m:checked')).map(function (c) { return c.value; });
        b.bend = (parseInt($('nb-bend').value, 10) || 0) / 100;
        b.color = $('nb-color').value === '#6f42c1' ? null : $('nb-color').value;
        saveBun();
    }
    $('nb-name').oninput = function () { clearTimeout(bunTimer); bunTimer = setTimeout(persistBun, 500); };
    ['nb-color', 'nb-open', 'nb-edge', 'nb-bend'].forEach(function (id) { $(id).onchange = persistBun; });
    $('nb-members').addEventListener('change', function (e) { if (e.target.classList && e.target.classList.contains('nb-m')) persistBun(); });
    window.netmapBunRefresh = function () { if (bunDlg && $('netmap-bun').style.display !== 'none') drawBun(bunDlg.id ? bunById(bunDlg.id) : null); };
    /** Typing in a port field searches the real LibreNMS ports by name AND description; one hit = the exact port name is filled in. */
    function resolvePort(input, listId) {
        var v = input.value.trim().toLowerCase(); if (!v) return;
        var opts = Array.prototype.slice.call(document.querySelectorAll('#' + listId + ' option'));
        if (opts.some(function (o) { return o.value.toLowerCase() === v; })) { input.value = opts.filter(function (o) { return o.value.toLowerCase() === v; })[0].value; return; }
        var hit = opts.filter(function (o) { return o.textContent.toLowerCase().indexOf(v) >= 0; });
        if (hit.length === 1) input.value = hit[0].value;
    }
    [['nb-npa', 'nb-la'], ['nb-npb', 'nb-lb'], ['nd-a-port', 'nd-a-list'], ['nd-b-port', 'nd-b-list']].forEach(function (x) {
        var el = $(x[0]); if (el) el.addEventListener('change', function () { resolvePort(el, x[1]); if (x[0].indexOf('nb-') === 0 && window.bunAutoSpeedNow) window.bunAutoSpeedNow(); });
    });
    var bunPortCache = {};
    function fillBunPorts(side) {   // suggest the real port names of the chosen device (from LibreNMS / Oxidized)
        var n = nodes.get($(side === 'a' ? 'nb-na' : 'nb-nb').value), dl = $(side === 'a' ? 'nb-la' : 'nb-lb');
        if (!n || !n._dev) { dl.innerHTML = ''; return; }
        var nid = n.id, taken = {};   // ports that already have a cable (any link on the map) are not offered again
        edges.get().forEach(function (e) {
            if (e._agg || !e._raw) return;
            if (e.from === nid && e._raw.from_port) taken[String(e._raw.from_port).toLowerCase().replace(/\s+/g, '')] = 1;
            if (e.to === nid && e._raw.to_port) taken[String(e._raw.to_port).toLowerCase().replace(/\s+/g, '')] = 1;
            (e._raw.a_ports || []).concat(e._raw.b_ports || []).forEach(function (x) { if (e.from === nid || e.to === nid) taken[String(x).toLowerCase().replace(/\s+/g, '')] = 1; });
        });
        var show = function (r) { dl.innerHTML = (r.ports || []).concat(r.lags || []).filter(function (p) { return !taken[p.n.toLowerCase().replace(/\s+/g, '')]; }).map(function (p) { return '<option value="' + lesc(p.n) + '">' + lesc(p.n + (p.d ? ' — ' + p.d : '') + (p.u ? ' (up)' : '')) + '</option>'; }).join(''); };
        if (bunPortCache[n._dev]) { show(bunPortCache[n._dev]); return; }
        getJson('?api=portnames&device=' + n._dev).then(function (r) { bunPortCache[n._dev] = r; show(r); }).catch(function () {});
    }
    function bunPortSpeed(sel, port) {   // speed of a port as LibreNMS knows it (bps) or 0
        var n = nodes.get($(sel).value), c = n && bunPortCache[n._dev], hit = 0;
        if (c && port) (c.ports || []).concat(c.lags || []).forEach(function (p) { if (p.n.toLowerCase() === port.trim().toLowerCase()) hit = p.s || 0; });
        return hit;
    }
    function bunAutoSpeed() {   // fill the speed field from the ports (smaller side), unless the user typed one
        var f = $('nb-nsp'); if (f.dataset.manual === '1') return;
        var v = [bunPortSpeed('nb-na', $('nb-npa').value), bunPortSpeed('nb-nb', $('nb-npb').value)].filter(Boolean);
        f.value = v.length ? Math.round(Math.min.apply(null, v) / 1e8) / 10 : '';
    }
    window.bunAutoSpeedNow = bunAutoSpeed;
    if ($('nb-nsp')) { $('nb-npa').oninput = $('nb-npb').oninput = $('nb-npa').onchange = $('nb-npb').onchange = bunAutoSpeed; $('nb-nsp').oninput = function () { this.dataset.manual = this.value ? '1' : ''; }; }
    if ($('nb-na')) { $('nb-na').onchange = function () { fillBunPorts('a'); }; $('nb-nb').onchange = function () { fillBunPorts('b'); }; }
    function hideLinks(ids, quiet) {   // automatic links come from LibreNMS and cannot be deleted: hide them (and take them out of the port-channel)
        if (!quiet) remember();
        ids.forEach(function (id) { styles[id] = Object.assign({}, styles[id] || {}, {hidden: true}); redrawEdge(id); });
        bundles.forEach(function (b) { b.members = b.members.filter(function (m) { return ids.indexOf(m) < 0; }); });
        saveBun(); window.netmapBunRefresh();
    }
    $('nb-all').onclick = function (e) { e.preventDefault(); document.querySelectorAll('#nb-members .nb-m').forEach(function (c) { c.checked = true; }); };
    $('nb-none').onclick = function (e) { e.preventDefault(); document.querySelectorAll('#nb-members .nb-m').forEach(function (c) { c.checked = false; }); };   // then "Save": nothing stays in the port-channel
    if ($('nb-delall')) $('nb-delall').onclick = function (e) {   // delete every manual cable of this port-channel (automatic ones cannot be deleted)
        e.preventDefault(); if (!bunDlg) return;
        var all = Array.prototype.slice.call(document.querySelectorAll('#nb-members .nb-m:checked')).map(function (c) { return edges.get(c.value); }).filter(Boolean);
        var list = all.filter(function (o) { return o._raw && o._raw.manual_id; }), auto = all.filter(function (o) { return !(o._raw && o._raw.manual_id); });
        if (!all.length || !confirm(TXT.bun_delall_q.replace('%n', list.length).replace('%a', auto.length))) return;
        remember();
        if (auto.length) hideLinks(auto.map(function (o) { return o.id; }), true);
        if (!list.length) return;
        Promise.all(list.map(function (o) { return post({action: 'delete_link', id: o._raw.manual_id}); })).then(function () {
            var ids = list.map(function (o) { return o.id; });
            bundles.forEach(function (b) { b.members = b.members.filter(function (m) { return ids.indexOf(m) < 0; }); });
            list.forEach(function (o) { edges.remove(o.id); }); window.netmapBunRefresh(); saveBun();
            load(true).then(function () { window.netmapBunRefresh(); });
        }).catch(function () { msg(TXT.error); });
    };
    $('nb-bend').oninput = function () {   // live preview of the curve
        var b = bunDlg && bunDlg.id ? bunById(bunDlg.id) : null; if (!b) return; b.bend = (parseInt(this.value, 10) || 0) / 100; network.redraw();
    };
    if ($('nb-nadd')) $('nb-nadd').onclick = function () {   // a new physical cable between the two sides, straight into this port-channel
        if (!bunDlg) return;
        var sp = parseFloat($('nb-nsp').value) || 0; if (!bunDlg.id) bunDlg.name = $('nb-name').value;
        var cn = function (x) { return String(x || '').toLowerCase().replace(/\s+/g, ''); }, used = function (node, port) {   // is this port already cabled? (no duplicate links)
            port = cn(port); return !!port && edges.get().some(function (e) { return !e._agg && ((e.from === node && cn(e._raw.from_port) === port) || (e.to === node && cn(e._raw.to_port) === port)); });
        };
        if (used($('nb-na').value, $('nb-npa').value) || used($('nb-nb').value, $('nb-npb').value)) { msg(TXT.bun_dup); return; }
        var link = {a_node: $('nb-na').value, b_node: $('nb-nb').value, kind: 'link', note: '', a_port: $('nb-npa').value, b_port: $('nb-npb').value, speed: sp ? sp * 1e9 : ''};
        post({action: 'add_link', id: '', link: JSON.stringify(link)}).then(function (r) {
            if (!r.ok) { msg(ED['err_' + r.error] || TXT.error); return; }
            var eid = 'e:m' + r.id, b = bunDlg.id ? bunById(bunDlg.id) : null;
            if (b) { remember(); b.members.push(eid); saveStylesSoon(); }
            $('nb-npa').value = ''; $('nb-npb').value = ''; $('nb-nsp').value = ''; $('nb-nsp').dataset.manual = '';
            load(true).then(function () { window.netmapBunRefresh(); });   // the new cable shows up in the list and on the map as soon as the map is reloaded
            
        }).catch(function () { msg(TXT.error); });
    };
    $('nb-delete').onclick = function () {
        if (!bunDlg || !bunDlg.id || !confirm(TXT.bun_confirm_del)) return;
        remember(); var gone = bunById(bunDlg.id); if (gone && gone.src && styles[gone.src]) { delete styles[gone.src].hidden; if (!Object.keys(styles[gone.src]).length) delete styles[gone.src]; redrawEdge(gone.src); }
        bundles = bundles.filter(function (b) { return b.id !== bunDlg.id; });
        $('netmap-bun').style.display = 'none'; bunDlg = null; curBun = null; saveBun();
    };

    // ---- buttons follow the selection ----
    window.netmapEditorButtons = function () {
        var n = network.getSelectedNodes(), e = network.getSelectedEdges(), devs = selDevices();
        if (!n.length && e.length === 1 && !(edges.get(e[0]) || {})._agg) openEdge(e[0]); else closeEdge();
        if (window.netmapObjPanel) window.netmapObjPanel(n.length === 1 && nodes.get(n[0]) && nodes.get(n[0])._own ? n[0] : null);
        $('netmap-group').disabled = devs.length < 2;
        $('netmap-ungroup').disabled = !n.some(function (x) { return groupOf(x) >= 0; });
        $('netmap-bundle').disabled = units().length !== 2;
        $('netmap-ungroup1').disabled = !devs.some(function (x) { return groupOf(x) >= 0; });
        if ($('netmap-addlink')) { $('netmap-addlink').disabled = !(devs.length >= 2 && units().length === 2 && units().every(function (u) { return u.ids.some(devNode); })); $('netmap-rmdev').disabled = !devs.length; }
    };

    // ---- Delete key: "?" points, a link (manual = delete, automatic = hide), devices off the map ----
    function deleteEdge(id) {
        var o = edges.get(id); if (!o || o._agg) return;
        if (o._raw.source === 'manual') {
            if (!ADMIN || !confirm(ED.confirm_del)) return;
            post({action: 'delete_link', id: o._raw.manual_id}).then(function (r) { if (r.ok) { closeEdge(); edges.remove(id); network.redraw(); load(true); } else msg(TXT.error); }).catch(function () { msg(TXT.error); });
        } else { curEdge = id; setStyle({hidden: true}); if (!showHidden) { network.unselectAll(); closeEdge(); updAlign(); } }
    }
    if ($('ne-delete')) $('ne-delete').onclick = function () { deleteEdge(curEdge); };
    function removeDevices() {
        var ids = selDevices(); if (!ids.length) return;
        if (!confirm(ED.confirm_rm.replace('%s', ids.map(function (i) { return nm(nodes.get(i)); }).join(', ')))) return;
        var real = selReal(), own = selOwn(), jobs = [];
        if (real.length) jobs.push(post({action: 'remove_devices', ids: JSON.stringify(real.map(function (i) { return nodes.get(i)._dev; }))}));
        own.forEach(function (i) { jobs.push(post({action: 'delete_node', id: nodes.get(i)._own})); });   // own object: deleted with its links
        Promise.all(jobs).then(function () { side.style.display = 'none'; network.unselectAll(); load(true); }).catch(function () { msg(TXT.error); });
    }
    if ($('netmap-rmdev')) $('netmap-rmdev').onclick = removeDevices;
    document.addEventListener('keydown', function (e) {
        var tg = e.target, typing = tg.tagName === 'TEXTAREA' || (tg.tagName === 'INPUT' && /^(text|search|number|)$/.test(tg.type || ''));
        if (!(e.key === 'Delete' || e.key === 'Backspace') || typing || dlgOpen()) return;
        var n = network.getSelectedNodes(), ed = network.getSelectedEdges();
        if (selStubs().length) { e.preventDefault(); dropStubs(); }
        else if (!n.length && ed.length === 1) { e.preventDefault(); deleteEdge(ed[0]); }
        else if (ADMIN && selDevices().length) { e.preventDefault(); removeDevices(); }
    });

    // ---- dialogs (admins) ----
    function dlgOpen() { return ['netmap-dlg', 'netmap-ddlg', 'netmap-odlg'].some(function (i) { return $(i) && $(i).style.display !== 'none'; }); }
    function showDlg(id, on) { $(id).style.display = on ? '' : 'none'; $('netmap-dlg-bg').style.display = on ? '' : 'none'; }
    function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
    function getJson(q) { return fetch(URL + q, {credentials: 'same-origin', headers: {Accept: 'application/json'}}).then(function (r) { return r.json(); }); }

    if (ADMIN) {
        // add / edit a manual link between two devices
        var dl = {a: null, b: null, id: 0, ports: {a: [], b: []}};
        function kind() { return document.querySelector('input[name="nd-kind"]:checked').value; }
        function setKind(k) {
            document.querySelector('input[name="nd-kind"][value="' + k + '"]').checked = true;
            $('nd-link').style.display = k === 'link' ? '' : 'none'; $('nd-lag').style.display = k === 'lag' ? '' : 'none';
            $('nd-speed-l').textContent = k === 'lag' ? ED.speed_member : ED.speed; sum();
        }
        document.querySelectorAll('input[name="nd-kind"]').forEach(function (r) { r.onchange = function () { setKind(kind()); }; });
        function members(side) {
            var l = Array.prototype.slice.call(document.querySelectorAll('#nd-' + side + '-members input:checked')).map(function (c) { return c.value; });
            $('nd-' + side + '-extra').value.split(/[\s,;]+/).forEach(function (x) { if (x && l.indexOf(x) < 0) l.push(x); });
            return l;
        }
        function sum() {
            if (kind() !== 'lag') { $('nd-sum').textContent = ''; return; }
            var n = Math.max(members('a').length, members('b').length), sp = parseFloat($('nd-speed').value) || 0;
            $('nd-sum').textContent = ($('nd-label').value || 'Po?') + ': ' + n + ' ' + ED.members + (sp ? ' × ' + speedShort(sp) + ' = ' + speedShort(n * sp) : '');
        }
        function fillList(side, ports, checked) {   // ports: [{n: name, d: description, u: link up}]
            var dot = function (p) { return '<span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: ' + (p.u ? '#3fbf5a' : '#ccc') + '"></span> '; };
            $('nd-' + side + '-list').innerHTML = ports.map(function (p) {
                return '<option value="' + esc(p.n) + '">' + esc(p.n + (p.d ? ' — ' + p.d : '') + (p.u ? ' (up)' : '')) + '</option>';
            }).join('');
            $('nd-' + side + '-members').innerHTML = ports.map(function (p) {
                return '<label title="' + esc(p.d) + '"><input type="checkbox" value="' + esc(p.n) + '"' + (checked.indexOf(p.n) >= 0 ? ' checked' : '') + '> ' + dot(p) + esc(p.n) +
                    (p.d ? ' <span class="text-muted">— ' + esc(p.d) + '</span>' : '') + '</label>';
            }).join('');
            $('nd-' + side + '-members').onchange = sum;
            var names = ports.map(function (p) { return p.n; });
            var extra = checked.filter(function (p) { return names.indexOf(p) < 0; });
            $('nd-' + side + '-extra').value = extra.join(', ');
        }
        ['a', 'b'].forEach(function (sd) {
            $('nd-' + sd + '-filter').oninput = function () {
                var q = this.value.toLowerCase();
                document.querySelectorAll('#nd-' + sd + '-members label').forEach(function (l) { l.style.display = l.textContent.toLowerCase().indexOf(q) >= 0 ? '' : 'none'; });
            };
            $('nd-' + sd + '-extra').oninput = sum;
        });
        $('nd-speed').onchange = sum; $('nd-label').oninput = sum;
        var PH = $('nd-a-port').placeholder;
        function openLink(aId, bId, raw) {
            var A = nodes.get(aId), B = nodes.get(bId); if (!A || !B) return;
            dl = {a: A, b: B, id: raw ? raw.manual_id : 0};
            $('nd-title').textContent = (raw ? ED.title_edit : ED.title_new) + ': ' + nm(A) + ' ↔ ' + nm(B);
            ['nd-a-name1', 'nd-a-name2'].forEach(function (i) { $(i).textContent = nm(A); });
            ['nd-b-name1', 'nd-b-name2'].forEach(function (i) { $(i).textContent = nm(B); });
            $('nd-err').textContent = ''; $('nd-a-filter').value = ''; $('nd-b-filter').value = '';
            $('nd-a-port').value = raw && raw.kind !== 'lag' ? raw.from_port : ''; $('nd-b-port').value = raw && raw.kind !== 'lag' ? raw.to_port : '';
            $('nd-label').value = raw && raw.kind === 'lag' ? raw.from_port : '';
            $('nd-note').value = raw ? raw.note || '' : '';
            var n = raw && raw.kind === 'lag' ? Math.max(raw.members, 1) : 1, sp = raw && raw.speed ? raw.speed / n : 0;
            $('nd-speed').value = '';
            Array.prototype.forEach.call($('nd-speed').options, function (o) { if (o.value && Math.abs(parseFloat(o.value) - sp) < 1) $('nd-speed').value = o.value; });
            setKind(raw && raw.kind === 'lag' ? 'lag' : 'link');
            fillList('a', [], raw ? raw.a_ports || [] : []); fillList('b', [], raw ? raw.b_ports || [] : []);
            showDlg('netmap-dlg', true);
            $('nd-a-port').placeholder = A._own ? ED.no_port : PH; $('nd-b-port').placeholder = B._own ? ED.no_port : PH;
            var none = Promise.resolve({ports: [], lags: []});
            Promise.all([A._dev ? getJson('?api=portnames&device=' + A._dev) : none, B._dev ? getJson('?api=portnames&device=' + B._dev) : none]).then(function (r) {
                fillList('a', (r[0].ports || []).concat(r[0].lags || []), raw ? raw.a_ports || [] : []);
                fillList('b', (r[1].ports || []).concat(r[1].lags || []), raw ? raw.b_ports || [] : []);
                sum();
            }).catch(function () { $('nd-err').textContent = TXT.error; });
        }
        window.netmapEditLink = openLink;
        var linkQ = [];   // a group has several devices: the link goes to ALL of them, one dialog after another
        function nextLink() { var q = linkQ.shift(); if (q) openLink(q[0], q[1], null); }
        $('netmap-addlink').onclick = function () {
            var U = units(); if (U.length !== 2) return;
            var d0 = U[0].ids.filter(devNode), d1 = U[1].ids.filter(devNode);
            if (!d0.length || !d1.length) return;
            linkQ = [];
            d0.forEach(function (a) { d1.forEach(function (b) { linkQ.push([a, b]); }); });
            nextLink();
        };
        if ($('ne-edit')) $('ne-edit').onclick = function () { var o = edges.get(curEdge); if (o) openLink(o.from, o.to, o._raw); };
        $('nd-close').onclick = $('nd-cancel').onclick = function () { linkQ = []; showDlg('netmap-dlg', false); };
        $('nd-save').onclick = function () {
            var k = kind(), sp = parseFloat($('nd-speed').value) || 0, am = members('a'), bm = members('b');
            var link = {a_node: dl.a.id, b_node: dl.b.id, kind: k, note: $('nd-note').value,
                a_port: $('nd-a-port').value, b_port: $('nd-b-port').value, label: $('nd-label').value, a_ports: am, b_ports: bm,
                speed: sp ? (k === 'lag' ? sp * Math.max(am.length, bm.length, 1) : sp) : ''};
            post({action: 'add_link', id: dl.id || '', link: JSON.stringify(link)}).then(function (r) {
                if (r.ok) { showDlg('netmap-dlg', false); msg(TXT.saved, 'success'); if (linkQ.length) setTimeout(nextLink, 300); load(true).then(function () { if (window.netmapBunRefresh) window.netmapBunRefresh(); }); }
                else $('nd-err').textContent = ED['err_' + r.error] || TXT.error;
            }).catch(function () { $('nd-err').textContent = TXT.error; });
        };

        // own objects: cloud, internet line, ...
        var objId = 0;
        function openObj(n, at) {
            objId = n ? n._own : 0; addAt = at || network.getViewPosition();
            $('nod-title').textContent = n ? ED.obj_edit : ED.obj_new;
            $('nod-kind').value = n ? n._kind : 'cloud'; $('nod-name').value = n ? nm(n) : '';
            $('nod-ip').value = n && n._raw ? n._raw.ip || '' : ''; $('nod-note').value = n && n._raw ? n._raw.note || '' : '';
            $('nod-err').textContent = ''; $('nod-delete').style.visibility = n ? 'visible' : 'hidden';
            showDlg('netmap-odlg', true); $('nod-name').focus();
        }
        $('netmap-addobj').onclick = function () { openObj(null, null); };
        $('nod-close').onclick = $('nod-cancel').onclick = function () { showDlg('netmap-odlg', false); };
        $('nod-save').onclick = function () {
            var cur = objId ? nodes.get('m:' + objId) : null, r = cur ? cur._raw : {};
            var node = {kind: $('nod-kind').value, name: $('nod-name').value, ip: $('nod-ip').value, note: $('nod-note').value, width: r.width, height: r.height, color: r.color};
            post({action: 'add_node', id: objId || '', node: JSON.stringify(node)}).then(function (r) {
                if (r.ok) { if (!objId) window.netmapDropAt(addAt, ['m:' + r.id]); showDlg('netmap-odlg', false); load(true); msg(TXT.saved, 'success'); }
                else $('nod-err').textContent = ED['err_' + r.error] || TXT.error;
            }).catch(function () { $('nod-err').textContent = TXT.error; });
        };
        $('nod-delete').onclick = function () {
            if (!objId || !confirm(ED.confirm_obj)) return;
            post({action: 'delete_node', id: objId}).then(function (r) { showDlg('netmap-odlg', false); load(true); }).catch(function () { msg(TXT.error); });
        };
        network.on('doubleClick', function (p) { if (p.nodes.length) { var n = nodes.get(p.nodes[0]); if (n && n._own) openObj(n); } });

        // panel with the look of one own object: name, type (shape), width, height, colour - live, saved automatically
        var curObj = null, objTimer = null, objPanel = $('netmap-obj');
        function openObjPanel(id) {
            var n = nodes.get(id); if (!n || !n._own) return;
            curObj = id; var r = n._raw;
            $('no-name').value = r.label; $('no-kind').value = r.kind;
            $('no-w').value = r.width || 96; $('no-h').value = r.height || 68; $('no-w-v').textContent = $('no-w').value; $('no-h-v').textContent = $('no-h').value;
            $('no-color').value = r.color || OBJ_COLOR[r.kind] || '#777777';
            objPanel.style.display = '';
        }
        window.netmapObjPanel = function (id) { if (id) openObjPanel(id); else { curObj = null; objPanel.style.display = 'none'; } };
        function objChange(patch) {
            var n = curObj && nodes.get(curObj); if (!n) return;
            Object.assign(n._raw, patch);
            nodes.update(toNode(n._raw)); network.redraw();
            clearTimeout(objTimer);
            objTimer = setTimeout(function () {
                var r = n._raw;
                post({action: 'add_node', id: r.manual_id, node: JSON.stringify({name: r.label, kind: r.kind, ip: r.ip, note: r.note, width: r.width, height: r.height, color: r.color})})
                    .then(function (x) { if (!x.ok) msg(ED['err_' + x.error] || TXT.error); }).catch(function () { msg(TXT.error); });
            }, 600);
        }
        // drag the small square at the bottom-right corner of a selected object = resize it (Shift keeps the proportions)
        function cornerOf(id) {
            var n = nodes.get(id); if (!n || !n._own) return null;
            var r = n._raw, iw = r.width || 96, ih = r.height || 68, p = network.getPositions([id])[id];
            return {x: p.x + iw / 2, y: p.y + ih / 2 - (Math.min(22, Math.max(12.5, Math.round(iw / 12))) + 8) / 2, p: p, iw: iw, ih: ih};
        }
        function oneObj() { var s = network.getSelectedNodes(); return s.length === 1 && nodes.get(s[0]) && nodes.get(s[0])._own ? s[0] : null; }
        network.on('afterDrawing', function (ctx) {
            var id = oneObj(), c = id && cornerOf(id); if (!c) return;
            var r = 6 / network.getScale();
            ctx.save(); ctx.fillStyle = '#fff'; ctx.strokeStyle = '#337ab7'; ctx.lineWidth = 2 / network.getScale();
            ctx.fillRect(c.x - r, c.y - r, 2 * r, 2 * r); ctx.strokeRect(c.x - r, c.y - r, 2 * r, 2 * r); ctx.restore();
        });
        var sizing = null;
        canvasEl.addEventListener('pointerdown', function (e) {
            if (e.button !== 0) return;
            var id = oneObj(), c = id && cornerOf(id); if (!c) return;
            var d = network.canvasToDOM(c), r = canvasEl.getBoundingClientRect();
            if (Math.abs(d.x - (e.clientX - r.left)) > 9 || Math.abs(d.y - (e.clientY - r.top)) > 9) return;
            if (curObj !== id) openObjPanel(id);
            sizing = {id: id, iw: c.iw, ih: c.ih, sx: e.clientX, sy: e.clientY}; remember(); e.stopPropagation(); e.preventDefault();
        }, true);
        canvasEl.addEventListener('mousedown', function (e) { if (sizing) { e.stopPropagation(); e.preventDefault(); } }, true);
        document.addEventListener('pointermove', function (e) {
            if (!sizing) return;
            var k = network.getScale(), w = sizing.iw + 2 * (e.clientX - sizing.sx) / k, h = sizing.ih + 2 * (e.clientY - sizing.sy) / k;
            if (e.shiftKey) { var f = Math.max(w / sizing.iw, h / sizing.ih); w = sizing.iw * f; h = sizing.ih * f; }
            w = Math.round(Math.max(30, Math.min(1000, w))); h = Math.round(Math.max(20, Math.min(800, h)));
            objChange({width: w, height: h});
            $('no-w').value = w; $('no-h').value = h; $('no-w-v').textContent = w; $('no-h-v').textContent = h;
        });
        document.addEventListener('pointerup', function () { if (sizing) { sizing = null; network.selectNodes([curObj]); } });
        $('no-close').onclick = function () { network.unselectAll(); window.netmapObjPanel(null); updAlign(); };
        $('no-name').oninput = function () { if (this.value.trim()) objChange({label: this.value}); };
        $('no-kind').onchange = function () { objChange({kind: this.value}); if (!nodes.get(curObj)._raw.color) $('no-color').value = OBJ_COLOR[this.value] || '#777777'; };
        $('no-w').oninput = function () { $('no-w-v').textContent = this.value; objChange({width: parseInt(this.value, 10)}); };
        $('no-h').oninput = function () { $('no-h-v').textContent = this.value; objChange({height: parseInt(this.value, 10)}); };
        $('no-color').oninput = function () { objChange({color: this.value}); };
        $('no-color-auto').onclick = function () { objChange({color: null}); openObjPanel(curObj); };
        $('no-size-auto').onclick = function () { objChange({width: null, height: null}); openObjPanel(curObj); };

        // add devices to the map
        var devList = [];
        function drawDevs() {
            var q = $('ndd-filter').value.toLowerCase();
            var l = devList.filter(function (d) { return (d.name + ' ' + d.host + ' ' + d.ip + ' ' + d.type).toLowerCase().indexOf(q) >= 0; });
            $('ndd-list').innerHTML = l.length ? l.slice(0, 500).map(function (d) {
                return '<label><input type="checkbox" value="' + d.id + '"> <strong>' + esc(d.name) + '</strong> <span class="text-muted">' + esc(d.ip || d.host) + (d.type ? ' · ' + esc(d.type) : '') + '</span></label>';
            }).join('') : '<span class="text-muted">' + ED.none_left + '</span>';
        }
        var addAt = null;   // canvas point where the added devices/objects go
        window.netmapCtxItems = function (at) {
            return [{icon: 'fa-plus', text: ED.here_dev, run: function () { openAddDev(at); }},
                    {icon: 'fa-cloud', text: ED.here_obj, run: function () { openObj(null, at); }}];
        };
        $('netmap-adddev').onclick = function () { openAddDev(null); };
        function openAddDev(at) {
            addAt = at || network.getViewPosition();
            $('ndd-filter').value = ''; $('ndd-list').innerHTML = '...'; showDlg('netmap-ddlg', true); $('ndd-filter').focus();
            getJson('?api=devices').then(function (r) {
                var on = {}; (r.selected || []).forEach(function (i) { on[i] = 1; });
                devList = (r.devices || []).filter(function (d) { return !on[d.id]; }); drawDevs();
            }).catch(function () { $('ndd-list').textContent = TXT.error; });
        }
        $('ndd-filter').oninput = drawDevs;
        $('ndd-close').onclick = $('ndd-cancel').onclick = function () { showDlg('netmap-ddlg', false); };
        $('ndd-save').onclick = function () {
            var ids = Array.prototype.slice.call(document.querySelectorAll('#ndd-list input:checked')).map(function (c) { return parseInt(c.value, 10); });
            if (!ids.length) { showDlg('netmap-ddlg', false); return; }
            post({action: 'add_devices', ids: JSON.stringify(ids)}).then(function (r) {
                if (r.ok) {
                    window.netmapDropAt(addAt, ids.map(function (i) { return 'd:' + i; }));
                    showDlg('netmap-ddlg', false); load(true); msg(TXT.saved, 'success');
                } else msg(TXT.error);
            }).catch(function () { msg(TXT.error); });
        };
        $('netmap-dlg-bg').onclick = function () { showDlg('netmap-dlg', false); showDlg('netmap-ddlg', false); showDlg('netmap-odlg', false); };
    }

    // ---------- diagnostics: what the map is built from (copy & paste) ----------
    function diagText() {
        var g = lastGraph;
        if (!g || !g.diag) return '(no data yet)';
        var lab = {}; g.nodes.forEach(function (n) { lab[n.id] = n.label; });
        var d = g.diag, L = [];
        L.push('NetMapL2L3 diagnostics v' + (g.version || '?') + ' · map ' + map.toUpperCase() + ' · ' + new Date(g.generated * 1000).toLocaleString());
        L.push('');
        L.push('SOURCES');
        L.push('- links (CDP/LLDP from LibreNMS): ' + d.links_total + ' rows for the selected devices');
        L.push('- ifStack (port-channels from LibreNMS): ' + d.ifstack.rows + ' rows, columns ' + d.ifstack.columns + ', ' + d.ifstack.pairs + ' pairs, ' + d.ifstack.lag_members + ' port-channel members');
        L.push('- Oxidized configs: see per device');
        L.push('');
        L.push('DEVICES (' + d.devices.length + ')');
        d.devices.forEach(function (x) {
            L.push('- ' + x.name + ' (id ' + x.id + ', ' + x.type + ', ' + x.os + ')');
            L.push('    links: ' + (Object.keys(x.links).map(function (k) { return k + '=' + x.links[k]; }).join(', ') || 'none') + ' · port-channel members found: ' + x.lag_members);
            L.push('    config: ' + x.oxidized);
            L.push('    ports: ' + x.ports);
            L.push('    front panel: ' + (x.panel_ports || 0) + ' physical ports (from ' + (x.panel_src || '?') + '), ' + (x.panel_up || 0) + ' up (LibreNMS knows ' + (x.oper_known || 0) + ' ports)' + (x.hardware ? ', model ' + x.hardware : ', model unknown'));
            L.push('    port rows read: ' + x.panel_rows + ', ifTypes: ' + JSON.stringify(x.panel_types || {}) + (x.panel_error ? ', ERROR: ' + x.panel_error : ''));
        });
        L.push('');
        L.push('LOCATIONS (' + locs.length + ')');
        locs.forEach(function (l) {
            L.push('- ' + locPath(l) + ' (' + l.id + ')' + (l.collapsed ? ' [collapsed]' : '') + (l.box ? ' frame ' + l.box.w + 'x' + l.box.h : '') + ': ' + (l.members.map(function (m) { return lab[m] || m; }).join(', ') || '(no devices)'));
        });
        var noLoc = g.nodes.filter(function (n) { return !locOf(n.id) && n.group === 'selected'; }).map(function (n) { return n.label; });
        if (noLoc.length) L.push('- (no location): ' + noLoc.join(', '));
        L.push('');
        var st = g.stats || {};
        function lp(id) { var l = locOf(id); return l ? locPath(l) : '-'; }
        L.push('LINKS ON THE MAP (' + g.edges.length + ')');
        g.edges.forEach(function (e) {
            var how = e.kind === 'lag' ? 'port-channel x' + e.members + ' (from ' + (e.lag_src || '?') + ')' : e.kind === 'stub' ? 'ticked port without neighbour' : (e.protocol || '?').toUpperCase();
            L.push('- ' + (lab[e.from] || e.from) + ' [' + (e.from_port || '?') + ']  <->  ' + (lab[e.to] || e.to) + ' [' + (e.to_port || '?') + ']   ' + how + (e.speed ? ' · ' + speedShort(e.speed) : '') + (e.util !== null ? ' · ' + Math.round(e.util * 100) + '%' : '') + '   {' + (lp(e.from) === lp(e.to) ? 'same location: ' + lp(e.from) : lp(e.from) + ' -> ' + lp(e.to)) + '}');
        });
        L.push('');
        var np = g.edges.filter(function (e) { return e.source === 'manual' && (!e.from_port || !e.to_port); });
        if (np.length) {
            L.push('');
            L.push('MANUAL LINKS WITHOUT A PORT (' + np.length + ') - add the port so it is clear where the cable goes');
            np.forEach(function (e) { L.push('- ' + (lab[e.from] || e.from) + ' [' + (e.from_port || '???') + ']  <->  ' + (lab[e.to] || e.to) + ' [' + (e.to_port || '???') + ']'); });
            L.push('');
        }
        var hl = [];
        g.edges.forEach(function (e) {
            var o = edges.get(e.id); if (!o) return; var p = parentSide(o); if (!p) return;
            var up = p === 'a' ? [e.from, e.from_port] : [e.to, e.to_port], dn = p === 'a' ? [e.to, e.to_port] : [e.from, e.from_port];
            hl.push('- ' + (lab[up[0]] || up[0]) + ' [' + (up[1] || '?') + ']  (superior)  ->  ' + (lab[dn[0]] || dn[0]) + ' [' + (dn[1] || '?') + ']  (subordinate)' + ((styles[e.id] || {}).par ? '' : '   [from the AGG port]'));
        });
        if (hl.length) { L.push('HIERARCHY (superior -> subordinate: ' + hl.length + ')'); hl.forEach(function (x) { L.push(x); }); L.push(''); }
        var wl = g.edges.filter(function (e) { return (styles[e.id] || {}).wan; });
        if (wl.length) {
            L.push('LINK TYPES (not internal: ' + wl.length + ')');
            wl.forEach(function (e) { L.push('- ' + ((styles[e.id].wan === 'ext') ? 'WAN / Internet' : 'WAN in a VLAN (hybrid)') + ': ' + (lab[e.from] || e.from) + ' [' + (e.from_port || '?') + ']  <->  ' + (lab[e.to] || e.to) + ' [' + (e.to_port || '?') + ']'); });
            L.push('');
        }
        L.push('NOT DRAWN: not ticked ports ' + (st.not_ticked || 0) + ', neighbours outside selection ' + (st.outside_hidden || 0) + ', LLDP junk names ' + (st.junk || 0) + ', self links ' + (st.self || 0));
        return L.join('\n');
    }
    // ---- port-channels (bundles) for the diagnostics: sides, logical interface per device, membership check, member cables ----
    function bundleDiagText() {
        var L = ['', 'PORT-CHANNELS / BUNDLES (' + bundles.length + ')'];
        var nmOf = function (i) { var n = nodes.get(i); return n ? nm(n) : i; };
        bundles.forEach(function (b) {
            var sp = 0;
            var members = b.members.map(function (m) { return edges.get(m); }).filter(function (e) { return e && e._raw; });
            members.forEach(function (e) { sp += e._raw.speed || 0; });
            L.push('- "' + (b.name || '(no name)') + '"  ' + b.a.map(nmOf).join(' + ') + '  <->  ' + b.b.map(nmOf).join(' + ') + '   ' + members.length + ' cables' + (sp ? ' · ' + speedShort(sp) : '') + (b.open ? ' · cables shown' : ''));
            b.a.concat(b.b).forEach(function (i) {
                var n = nodes.get(i); if (!n || !n._dev) return;
                var lag = (b.lag || {})[i], r = lagMemCache[n._dev], txt;
                if (!lag) txt = 'NOT SET';
                else {
                    var info = r && (r.lags || []).filter(function (l) { return l.n.toLowerCase().replace(/\s+/g, '') === lag.toLowerCase().replace(/\s+/g, ''); })[0];
                    var ports = []; members.forEach(function (e) { var p = e.from === i ? e._raw.from_port : e.to === i ? e._raw.to_port : ''; if (p && e._raw.kind !== 'lag') ports.push(p); });
                    if (!info || !info.m.length) txt = 'could not be checked (LibreNMS/config do not list its members' + (info ? '' : ' or know this name') + ')';
                    else {
                        var bad = ports.filter(function (p) { return !info.m.some(function (m) { return portSame(p, m); }); });
                        txt = (bad.length ? 'NOT CONFIRMED for: ' + bad.join(', ') : 'members confirmed') + ' (known members: ' + info.m.join(', ') + ')';
                    }
                }
                L.push('    ' + nm(n) + ': port-channel interface = ' + (lag || '-') + ' -> ' + txt);
            });
            members.forEach(function (e) {
                L.push('    cable: ' + nmOf(e.from) + ' [' + (e._raw.from_port || '?') + '] <-> ' + nmOf(e.to) + ' [' + (e._raw.to_port || '?') + ']' + (e._raw.speed ? ' · ' + speedShort(e._raw.speed) : '') + ' · ' + (e._raw.source === 'manual' ? 'manual' : (e._raw.protocol || e._raw.source || 'auto') + (e._raw.kind === 'lag' ? ' (port-channel from ' + (e._raw.lag_src || '?') + ')' : '')));
            });
        });
        return L.join('\n');
    }
    function diagFull() {
        var devs = {}; bundles.forEach(function (b) { b.a.concat(b.b).forEach(function (i) { var n = nodes.get(i); if (n && n._dev && !lagMemCache[n._dev]) devs[n._dev] = 1; }); });
        return Promise.all(Object.keys(devs).map(function (d) { return getJson('?api=lagmembers&device=' + d).then(function (r) { lagMemCache[d] = r; }).catch(function () {}); }))
            .then(function () { return autoLags(bundles); }).then(function () { return diagText() + bundleDiagText(); });
    }
    var diagBox = document.getElementById('netmap-diag'), diagTa = document.getElementById('netmap-diag-text');
    function fillDiag() {
        if (lastGraph && lastGraph.diag) { diagFull().then(function (t) { diagTa.value = t; }); return; }
        diagTa.value = '...';   // the graph in the browser is older than this version: load a fresh one
        fetch(URL + '?api=graph&map=' + map + '&fresh=1', {credentials: 'same-origin', headers: {Accept: 'application/json'}})
            .then(function (r) { return r.json(); })
            .then(function (g) { if (g.error) { diagTa.value = TXT.error + ': ' + g.error; return; } lastGraph = g; return diagFull().then(function (t) { diagTa.value = t; }); })
            .catch(function (e) { diagTa.value = TXT.error + ': ' + e; });
    }
    document.getElementById('netmap-diag-btn').onclick = function () {
        var open = diagBox.style.display === 'none';
        diagBox.style.display = open ? '' : 'none';
        if (open) fillDiag();
    };
    document.getElementById('netmap-diag-close').onclick = function () { diagBox.style.display = 'none'; };

    // ---------- export: PNG, SVG, PDF (vector), JSON, draw.io - the whole map with positions, link look, groups, objects ----------
    var expBox = document.getElementById('netmap-exp');
    function expFmt() { return document.querySelector('input[name="nx-f"]:checked').value; }
    function expUi() {
        var f = expFmt();
        document.getElementById('nx-png').style.display = f === 'png' ? '' : 'none';
        document.getElementById('nx-pdf').style.display = f === 'pdf' ? '' : 'none';
        document.getElementById('nx-custom').style.display = document.getElementById('nx-paper').value === 'custom' ? '' : 'none';
    }
    document.querySelectorAll('input[name="nx-f"]').forEach(function (r) { r.onchange = expUi; });
    document.getElementById('nx-paper').onchange = expUi;
    document.getElementById('netmap-exp-btn').onclick = function () { expBox.style.display = expBox.style.display === 'none' ? '' : 'none'; expUi(); };
    document.getElementById('nx-close').onclick = function () { expBox.style.display = 'none'; };
    document.getElementById('nx-go').onclick = function () {
        var btn = this, f = expFmt();
        if (!window.NetMapExport) { msg(TXT.error); return; }
        btn.disabled = true; msg(TXT.exp_wait, 'info');
        window.NetMapExport.run({network: network, nodes: nodes, edges: edges, styles: function () { return styles; }, groups: function () { return groups; }, vertLines: function () { return vertLines; }, locFrames: function () { return window.netmapLocFrames ? window.netmapLocFrames() : []; }, bundleLines: function () { return bundleLines(); }},
            {format: f, scale: parseInt(document.getElementById('nx-scale').value, 10), paper: document.getElementById('nx-paper').value, orient: document.getElementById('nx-orient').value,
             w: parseFloat(document.getElementById('nx-w').value), h: parseFloat(document.getElementById('nx-h').value), onlySelected: document.getElementById('nx-sel').checked},
            {version: @js($version), map: map, base: URL + '?v=' + encodeURIComponent(@js($version)), locations: locs, title: 'NetMapL2L3 · ' + map.toUpperCase() + ' · ' + new Date().toLocaleString()})
            .then(function () { msg(TXT.exp_done, 'success'); }, function (e) { msg(e && e.message === 'empty' ? TXT.exp_empty : TXT.error + ': ' + (e && e.message)); })
            .then(function () { btn.disabled = false; });
    };
    document.getElementById('netmap-diag-copy').onclick = function () {
        diagTa.select();
        var done = function () { msg(TXT.copied, 'success'); };
        if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(diagTa.value).then(done, function () { document.execCommand('copy'); done(); });
        else { document.execCommand('copy'); done(); }
    };
})();
</script>
@endif
