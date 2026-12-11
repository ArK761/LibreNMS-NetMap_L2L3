/*
 * NetMapL2L3 - export of the map: SVG, PNG, PDF (vector), JSON, draw.io.
 * Everything runs in the browser from the current map (positions, link look, groups, own objects), no server, no CDN.
 * GPL-3.0-or-later
 */
(function () {
    'use strict';

    var SVGNS = 'http://www.w3.org/2000/svg';
    var FONT = 'LiberationSans, Arial, Helvetica, sans-serif';

    function esc(t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
    function num(v) { return Math.round(v * 100) / 100; }

    /** Control point of a vis-network curvedCW / curvedCCW edge (same formula as vis). */
    function via(a, b, bend) {
        var g = Math.abs(bend), C = b.x - a.x, I = a.y - b.y, L = Math.sqrt(C * C + I * I), f = .5 * g + .5;
        var ang = Math.atan2(I, C) + (bend > 0 ? f : .5 * -g + .5) * Math.PI;
        return {x: a.x + f * L * Math.sin(ang), y: a.y + f * L * Math.cos(ang)};
    }
    function qpt(a, c, b, t) { var u = 1 - t; return {x: u * u * a.x + 2 * u * t * c.x + t * t * b.x, y: u * u * a.y + 2 * u * t * c.y + t * t * b.y}; }
    function inBox(p, bb) { return bb && p.x > bb.left && p.x < bb.right && p.y > bb.top && p.y < bb.bottom; }
    /** Point where the segment from -> to leaves the box of the target (for arrow heads on straight links). */
    function exitPoint(from, to, bb) {
        if (!bb) return to;
        var lo = 0, hi = 1;
        for (var i = 0; i < 30; i++) {
            var m = (lo + hi) / 2, p = {x: from.x + (to.x - from.x) * m, y: from.y + (to.y - from.y) * m};
            if (inBox(p, bb)) hi = m; else lo = m;
        }
        return {x: from.x + (to.x - from.x) * lo, y: from.y + (to.y - from.y) * lo};
    }
    function arrow(tip, from, size, color) {   // filled triangle pointing to tip
        var a = Math.atan2(tip.y - from.y, tip.x - from.x);
        var p = [tip, {x: tip.x - size * Math.cos(a - .42), y: tip.y - size * Math.sin(a - .42)}, {x: tip.x - size * Math.cos(a + .42), y: tip.y - size * Math.sin(a + .42)}];
        return '<path d="M' + p.map(function (q) { return num(q.x) + ' ' + num(q.y); }).join(' L') + ' Z" fill="' + color + '"/>';
    }
    function textBlock(lines, x, y, opt) {   // label with a white box, lines centred on (x, y) unless opt.left
        opt = opt || {};
        var fs = opt.size || 11, lh = fs + 3, w = Math.max.apply(null, lines.map(function (l) { return l.length; })) * fs * .58 + 6, h = lines.length * lh + 2;
        var x0 = opt.left ? x : x - w / 2, y0 = y - h / 2;
        var out = '<rect x="' + num(x0) + '" y="' + num(y0) + '" width="' + num(w) + '" height="' + num(h) + '" fill="#ffffff" fill-opacity="0.9"/>';
        lines.forEach(function (l, i) {
            out += '<text x="' + num(opt.left ? x0 + 3 : x) + '" y="' + num(y0 + 1 + (i + 1) * lh - 3) + '"' + (opt.left ? '' : ' text-anchor="middle"') +
                ' font-family="' + FONT + '" font-size="' + fs + '" font-weight="bold" fill="#333333">' + esc(l) + '</text>';
        });
        return out;
    }
    /** The picture of a node (front panel / own object) is an SVG data URI: take its markup to nest it as real vectors. */
    function imageSvg(uri) {
        var pre = 'data:image/svg+xml;charset=utf-8,';
        if (!uri || uri.indexOf(pre) !== 0) return null;
        var s = decodeURIComponent(uri.slice(pre.length)), m = s.match(/^<svg[^>]*width="([\d.]+)"[^>]*height="([\d.]+)"[^>]*>([\s\S]*)<\/svg>\s*$/);
        return m ? {w: parseFloat(m[1]), h: parseFloat(m[2]), body: m[3].replace(/font-family="[^"]*"/g, 'font-family="' + FONT + '"'), raw: s} : null;
    }

    /**
     * Everything that is on the map, in map coordinates.
     * ctx: {network, nodes, edges, styles(), groups(), vertLines(), onlySelected}
     */
    function scene(ctx) {
        var N = ctx.network, sel = ctx.onlySelected ? N.getSelectedNodes() : null, keep = {};
        var list = ctx.nodes.get().filter(function (n) { return !n.hidden && (!sel || sel.indexOf(n.id) >= 0); });
        list.forEach(function (n) { keep[n.id] = 1; });
        var pos = N.getPositions(list.map(function (n) { return n.id; })), box = {}, nodes = [];
        list.forEach(function (n) {
            var bb; try { bb = N.getBoundingBox(n.id); } catch (e) { return; }
            box[n.id] = bb;
            var img = n.shape === 'image' ? imageSvg(n.image) : null, p = pos[n.id];
            nodes.push({id: n.id, name: n._name || n.label || '', kind: n._kind || '', device_id: n._dev || null, x: p.x, y: p.y, bb: bb, img: img,
                shape: n.shape, label: n.label || '', color: n.color || {}, dashes: n.shapeProperties && n.shapeProperties.borderDashes});
        });
        var vl = {}; (ctx.vertLines() || []).forEach(function (v) { vl[v.o.id] = v; });
        var edges = [];
        ctx.edges.get().forEach(function (o) {
            if (o.hidden || !keep[o.from] || !keep[o.to]) return;
            var a = pos[o.from], b = pos[o.to], raw = o._raw || {}, w = o.width || 1, col = o._color || '#848484';
            var e = {id: o.id, from: o.from, to: o.to, width: w, color: col, dashes: o.dashes || null, arrows: o._arrows || 'none',
                label: o._vlabel !== undefined ? o._vlabel : (o.label || ''), raw: raw, style: (ctx.styles() || {})[o.id] || {}};
            if (vl[o.id] && o._vert) {
                var v = vl[o.id], up = box[o.from] && box[o.from].bottom <= v.y1 + 1;
                e.kind = 'vertical'; e.pts = up ? [{x: v.x, y: v.y1}, {x: v.x, y: v.y2}] : [{x: v.x, y: v.y2}, {x: v.x, y: v.y1}];
                e.mid = {x: v.x, y: (v.y1 + v.y2) / 2}; e.labelLeft = true;
            } else if (o._shape === 'elbow_h' || o._shape === 'elbow_v') {
                e.kind = o._shape;
                e.pts = o._shape === 'elbow_h' ? [a, {x: (a.x + b.x) / 2, y: a.y}, {x: (a.x + b.x) / 2, y: b.y}, b] : [a, {x: a.x, y: (a.y + b.y) / 2}, {x: b.x, y: (a.y + b.y) / 2}, b];
                e.mid = {x: (e.pts[1].x + e.pts[2].x) / 2, y: (e.pts[1].y + e.pts[2].y) / 2};
            } else if (o._shape === 'arc' && o._bend) {
                e.kind = 'arc'; e.ctrl = via(a, b, o._bend); e.pts = [a, b]; e.mid = qpt(a, e.ctrl, b, .5);
            } else {
                e.kind = 'straight'; e.pts = [a, b]; e.mid = {x: (a.x + b.x) / 2, y: (a.y + b.y) / 2};
            }
            edges.push(e);
        });
        (ctx.bundleLines ? ctx.bundleLines() : []).forEach(function (l) {   // port-channels: one thick labelled line per bundle
            edges.push({id: 'pc:' + l.b.id, from: l.b.a[0], to: l.b.b[0], width: l.width, color: l.color, dashes: null, arrows: 'none', kind: l.ctrl ? 'arc' : 'straight', ctrl: l.ctrl || undefined, pts: [l.p1, l.p2], mid: l.mid,
                label: l.label, raw: {kind: 'portchannel', source: 'portchannel', speed: l.speed || null, members: l.n, from_port: null, to_port: null, protocol: null}, style: {}});
        });
        var frames = [];
        (ctx.groups() || []).forEach(function (g) {
            var x1 = Infinity, y1 = Infinity, x2 = -Infinity, y2 = -Infinity;
            g.forEach(function (id) { var bb = box[id]; if (bb) { x1 = Math.min(x1, bb.left); y1 = Math.min(y1, bb.top); x2 = Math.max(x2, bb.right); y2 = Math.max(y2, bb.bottom); } });
            if (x1 !== Infinity) frames.push({members: g.filter(function (id) { return box[id]; }), x: x1 - 14, y: y1 - 14, w: x2 - x1 + 28, h: y2 - y1 + 28});
        });
        (ctx.locFrames ? ctx.locFrames() : []).forEach(function (f) {   // locations: solid coloured frames with the name
            var ids = f.ids.filter(function (id) { return box[id]; });
            if (ids.length) frames.unshift({members: ids, x: f.x, y: f.y, w: f.w, h: f.h, title: f.title, color: f.color, depth: f.depth, loc: f.id});
        });
        var X1 = Infinity, Y1 = Infinity, X2 = -Infinity, Y2 = -Infinity;
        function grow(x1, y1, x2, y2) { X1 = Math.min(X1, x1); Y1 = Math.min(Y1, y1); X2 = Math.max(X2, x2); Y2 = Math.max(Y2, y2); }
        nodes.forEach(function (n) { grow(n.bb.left, n.bb.top, n.bb.right, n.bb.bottom); });
        frames.forEach(function (f) { grow(f.x, f.y, f.x + f.w, f.y + f.h); });
        edges.forEach(function (e) { e.pts.concat(e.ctrl ? [e.mid] : []).forEach(function (p) { grow(p.x, p.y, p.x, p.y); }); });
        if (X1 === Infinity) { X1 = Y1 = 0; X2 = Y2 = 100; }
        var M = 30;
        return {nodes: nodes, edges: edges, frames: frames, box: box, x: X1 - M, y: Y1 - M - 24, w: X2 - X1 + 2 * M, h: Y2 - Y1 + 2 * M + 24};
    }

    function edgeSvg(e, box) {
        var d, out = '', dash = e.dashes ? ' stroke-dasharray="' + e.dashes.join(' ') + '"' : '', sz = 6 + e.width * 1.5;
        var P = e.pts;
        if (e.kind === 'arc') d = 'M' + num(P[0].x) + ' ' + num(P[0].y) + ' Q' + num(e.ctrl.x) + ' ' + num(e.ctrl.y) + ' ' + num(P[1].x) + ' ' + num(P[1].y);
        else d = 'M' + P.map(function (p) { return num(p.x) + ' ' + num(p.y); }).join(' L');
        out += '<path d="' + d + '" fill="none" stroke="' + e.color + '" stroke-width="' + e.width + '"' + dash + ' stroke-linejoin="round"/>';
        var to = e.arrows === 'to' || e.arrows === 'both', fr = e.arrows === 'from' || e.arrows === 'both';
        if (to || fr) {
            if (e.kind === 'straight') {
                if (to) out += arrow(exitPoint(P[0], P[1], box[e.to]), P[0], sz, e.color);
                if (fr) out += arrow(exitPoint(P[1], P[0], box[e.from]), P[1], sz, e.color);
            } else if (e.kind === 'arc') {
                var t1 = 1, t0 = 0, i;
                for (i = 0; i < 40 && inBox(qpt(P[0], e.ctrl, P[1], t1), box[e.to]); i++) t1 -= .02;
                for (i = 0; i < 40 && inBox(qpt(P[0], e.ctrl, P[1], t0), box[e.from]); i++) t0 += .02;
                if (to) out += arrow(qpt(P[0], e.ctrl, P[1], t1), qpt(P[0], e.ctrl, P[1], t1 - .05), sz, e.color);
                if (fr) out += arrow(qpt(P[0], e.ctrl, P[1], t0), qpt(P[0], e.ctrl, P[1], t0 + .05), sz, e.color);
            } else {   // elbow / vertical: arrow in the middle of the first / last segment, like on the map
                var segs = []; for (i = 1; i < P.length; i++) if (Math.abs(P[i].x - P[i - 1].x) + Math.abs(P[i].y - P[i - 1].y) > 1) segs.push([P[i - 1], P[i]]);
                function mid(s) { return {x: (s[0].x + s[1].x) / 2, y: (s[0].y + s[1].y) / 2}; }
                if (segs.length && to) { var l = segs[segs.length - 1], m = mid(l), ang = Math.atan2(l[1].y - l[0].y, l[1].x - l[0].x); out += arrow({x: m.x + sz / 2 * Math.cos(ang), y: m.y + sz / 2 * Math.sin(ang)}, l[0], sz, e.color); }
                if (segs.length && fr) { var f = segs[0], mf = mid(f), af = Math.atan2(f[0].y - f[1].y, f[0].x - f[1].x); out += arrow({x: mf.x + sz / 2 * Math.cos(af), y: mf.y + sz / 2 * Math.sin(af)}, f[1], sz, e.color); }
            }
        }
        return out;
    }
    function labelSvg(e) {
        var lines = String(e.label || '').split('\n').filter(function (l) { return l.trim() !== ''; });
        if (!lines.length) return '';
        return e.labelLeft ? textBlock(lines, e.mid.x + 4, e.mid.y, {left: true}) : textBlock(lines, e.mid.x, e.mid.y);
    }
    function nodeSvg(n) {
        if (n.img) {
            var x = n.x - n.img.w / 2, y = n.y - n.img.h / 2;
            return '<svg x="' + num(x) + '" y="' + num(y) + '" width="' + n.img.w + '" height="' + n.img.h + '" viewBox="0 0 ' + n.img.w + ' ' + n.img.h + '" overflow="visible">' + n.img.body + '</svg>';
        }
        var bb = n.bb, c = n.color || {}, bg = c.background || '#dff0d8', bd = c.border || '#5cb85c', dash = n.dashes ? ' stroke-dasharray="4 4"' : '';
        var lines = String(n.label || '').split('\n'), out = '';
        if (n.shape === 'dot') out = '<circle cx="' + num(n.x) + '" cy="' + num(n.y) + '" r="' + num((bb.right - bb.left) / 2) + '" fill="' + bg + '" stroke="' + bd + '" stroke-width="2"/>';
        else if (n.shape === 'ellipse') out = '<ellipse cx="' + num(n.x) + '" cy="' + num(n.y) + '" rx="' + num((bb.right - bb.left) / 2) + '" ry="' + num((bb.bottom - bb.top) / 2) + '" fill="' + bg + '" stroke="' + bd + '" stroke-width="2"' + dash + '/>';
        else out = '<rect x="' + num(bb.left) + '" y="' + num(bb.top) + '" width="' + num(bb.right - bb.left) + '" height="' + num(bb.bottom - bb.top) + '" rx="5" fill="' + bg + '" stroke="' + bd + '" stroke-width="2"' + dash + '/>';
        if (n.shape === 'dot') return out + '<text x="' + num(n.x) + '" y="' + num(bb.bottom + 13) + '" text-anchor="middle" font-family="' + FONT + '" font-size="12" fill="#333333">' + esc(n.label) + '</text>';
        lines.forEach(function (l, i) {
            out += '<text x="' + num(n.x) + '" y="' + num(n.y + (i - (lines.length - 1) / 2) * 15 + 4.5) + '" text-anchor="middle" font-family="' + FONT + '" font-size="13" fill="#333333">' + esc(l) + '</text>';
        });
        return out;
    }

    /** The whole map as one SVG document (vectors, nested front panels). */
    function toSvg(sc, title) {
        var o = '<svg xmlns="' + SVGNS + '" width="' + num(sc.w) + '" height="' + num(sc.h) + '" viewBox="' + num(sc.x) + ' ' + num(sc.y) + ' ' + num(sc.w) + ' ' + num(sc.h) + '">';
        o += '<rect x="' + num(sc.x) + '" y="' + num(sc.y) + '" width="' + num(sc.w) + '" height="' + num(sc.h) + '" fill="#ffffff"/>';
        if (title) o += '<text x="' + num(sc.x + 12) + '" y="' + num(sc.y + 20) + '" font-family="' + FONT + '" font-size="13" fill="#666666">' + esc(title) + '</text>';
        sc.frames.forEach(function (f) {
            if (f.loc) {
                var fs = 16 - f.depth * 1.5, tw = String(f.title).length * fs * .62 + 30;
                o += '<rect x="' + num(f.x) + '" y="' + num(f.y) + '" width="' + num(f.w) + '" height="' + num(f.h) + '" fill="' + f.color + '" fill-opacity="0.045" stroke="' + f.color + '" stroke-width="' + num(2.2 - f.depth * .5) + '"/>' +
                    '<rect x="' + num(f.x) + '" y="' + num(f.y) + '" width="' + num(tw) + '" height="24" fill="' + f.color + '"/>' +
                    '<text x="' + num(f.x + 8) + '" y="' + num(f.y + 17) + '" font-family="' + FONT + '" font-size="' + fs + '" font-weight="bold" fill="#ffffff">' + esc(f.title) + '</text>';
                return;
            }
            o += '<rect x="' + num(f.x) + '" y="' + num(f.y) + '" width="' + num(f.w) + '" height="' + num(f.h) + '" fill="#337ab7" fill-opacity="0.05" stroke="#337ab7" stroke-width="1.5" stroke-dasharray="6 4"/>';
        });
        sc.edges.forEach(function (e) { o += edgeSvg(e, sc.box); });
        sc.nodes.forEach(function (n) { o += nodeSvg(n); });
        sc.edges.forEach(function (e) { o += labelSvg(e); });   // labels on top, like on the map
        return o + '</svg>';
    }

    /** JSON: what is drawn + how (positions, look of the links, groups) - for archive / other tools. */
    function toJson(sc, meta) {
        return JSON.stringify({
            format: 'netmap-l2l3', version: meta.version, map: meta.map, exported: new Date().toISOString(),
            nodes: sc.nodes.map(function (n) {
                return {id: n.id, name: n.name, kind: n.kind, device_id: n.device_id, x: num(n.x), y: num(n.y), width: num(n.bb.right - n.bb.left), height: num(n.bb.bottom - n.bb.top)};
            }),
            links: sc.edges.map(function (e) {
                var r = e.raw;
                return {id: e.id, from: e.from, to: e.to, from_port: r.from_port || null, to_port: r.to_port || null, speed: r.speed || null, kind: r.kind || null,
                    source: r.source || null, protocol: r.protocol || null, members: r.members || null, label: e.label, shape: e.kind, look: e.style};
            }),
            groups: sc.frames.filter(function (f) { return !f.loc; }).map(function (f) { return f.members; }),
            locations: (meta.locations || []).map(function (l) { return {id: l.id, name: l.name, parent: l.parent, color: l.color, collapsed: l.collapsed, members: l.members}; })
        }, null, 2);
    }

    /** draw.io (diagrams.net) file: devices as vector pictures, links with their shape / colour / width / arrows / label, groups as frames. */
    function toDrawio(sc, meta) {
        var cells = ['<mxCell id="0"/>', '<mxCell id="1" parent="0"/>'], ids = {}, k = 2;
        function id() { return 'n' + (k++); }
        function geo(x, y, w, h) { return '<mxGeometry x="' + num(x - sc.x) + '" y="' + num(y - sc.y) + '" width="' + num(w) + '" height="' + num(h) + '" as="geometry"/>'; }
        function b64(s) { return btoa(unescape(encodeURIComponent(s))); }
        sc.frames.forEach(function (f) {
            if (f.loc) cells.push('<mxCell id="' + id() + '" value="' + esc(f.title) + '" style="rounded=0;whiteSpace=wrap;html=1;fillColor=none;strokeColor=' + f.color + ';strokeWidth=2;verticalAlign=top;align=left;spacingLeft=8;fontStyle=1;fontSize=' + (16 - f.depth * 1.5) + ';fontColor=' + f.color + ';" vertex="1" parent="1">' + geo(f.x, f.y, f.w, f.h) + '</mxCell>');
            else cells.push('<mxCell id="' + id() + '" value="" style="rounded=0;whiteSpace=wrap;html=1;dashed=1;fillColor=#F3F7FB;strokeColor=#337AB7;" vertex="1" parent="1">' + geo(f.x, f.y, f.w, f.h) + '</mxCell>');
        });
        sc.nodes.forEach(function (n) {
            var i = ids[n.id] = id(), st;
            if (n.img) {
                st = 'shape=image;imageAspect=0;aspect=fixed;verticalLabelPosition=bottom;verticalAlign=top;image=data:image/svg+xml,' + b64(n.img.raw) + ';';
                cells.push('<mxCell id="' + i + '" value="" tooltip="' + esc(n.name) + '" style="' + st + '" vertex="1" parent="1">' + geo(n.x - n.img.w / 2, n.y - n.img.h / 2, n.img.w, n.img.h) + '</mxCell>');
            } else {
                var c = n.color || {};
                st = (n.shape === 'ellipse' || n.shape === 'dot' ? 'ellipse;' : 'rounded=1;') + 'whiteSpace=wrap;html=1;fillColor=' + (c.background || '#DFF0D8') + ';strokeColor=' + (c.border || '#5CB85C') + ';' + (n.dashes ? 'dashed=1;' : '');
                cells.push('<mxCell id="' + i + '" value="' + esc(n.label) + '" style="' + st + '" vertex="1" parent="1">' + geo(n.bb.left, n.bb.top, n.bb.right - n.bb.left, n.bb.bottom - n.bb.top) + '</mxCell>');
            }
        });
        sc.edges.forEach(function (e) {
            var s = 'html=1;rounded=0;labelBackgroundColor=#FFFFFF;fontStyle=1;fontSize=11;strokeColor=' + e.color + ';strokeWidth=' + e.width + ';' +
                'endArrow=' + (e.arrows === 'to' || e.arrows === 'both' ? 'block;endFill=1' : 'none') + ';startArrow=' + (e.arrows === 'from' || e.arrows === 'both' ? 'block;startFill=1' : 'none') + ';' +
                (e.dashes ? 'dashed=1;dashPattern=' + e.dashes.join(' ') + ';' : '');
            var pts = '';
            if (e.kind === 'elbow_h' || e.kind === 'elbow_v') s += 'edgeStyle=orthogonalEdgeStyle;' + (e.kind === 'elbow_h' ? 'elbow=horizontal;' : 'elbow=vertical;');
            if (e.kind === 'arc') { s += 'curved=1;'; pts = '<Array as="points"><mxPoint x="' + num(e.mid.x - sc.x) + '" y="' + num(e.mid.y - sc.y) + '"/></Array>'; }
            if (e.kind === 'vertical') {   // fixed exit / entry points: a straight vertical line
                var A = sc.box[e.from], B = sc.box[e.to], x = e.pts[0].x, down = A.bottom <= B.top;
                s += 'exitX=' + num((x - A.left) / (A.right - A.left)) + ';exitY=' + (down ? 1 : 0) + ';exitDx=0;exitDy=0;entryX=' + num((x - B.left) / (B.right - B.left)) + ';entryY=' + (down ? 0 : 1) + ';entryDx=0;entryDy=0;';
            }
            var lbl = esc(String(e.label || '').split('\n').filter(function (l) { return l.trim(); }).join('<br>'));
            cells.push('<mxCell id="' + id() + '" value="' + lbl + '" style="' + s + '" edge="1" parent="1" source="' + ids[e.from] + '" target="' + ids[e.to] + '"><mxGeometry relative="1" as="geometry">' + pts + '</mxGeometry></mxCell>');
        });
        return '<mxfile host="NetMapL2L3" version="' + esc(meta.version) + '"><diagram id="netmap" name="' + esc(meta.map.toUpperCase()) + '"><mxGraphModel dx="0" dy="0" grid="1" gridSize="10" guides="1" page="0" math="0" shadow="0"><root>' +
            cells.join('') + '</root></mxGraphModel></diagram></mxfile>';
    }

    function download(blob, name) {
        var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name;
        document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1500);
    }

    /** PNG: the SVG painted on a canvas (scale 1-4, never above ~16k pixels a side). */
    function toPng(svg, sc, scale) {
        return new Promise(function (ok, fail) {
            var k = Math.max(.2, Math.min(scale, 16000 / sc.w, 16000 / sc.h)), img = new Image();
            img.onload = function () {
                var c = document.createElement('canvas'); c.width = Math.round(sc.w * k); c.height = Math.round(sc.h * k);
                var g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.drawImage(img, 0, 0, c.width, c.height);
                c.toBlob(function (b) { b ? ok(b) : fail(new Error('canvas')); }, 'image/png');
            };
            img.onerror = function () { fail(new Error('svg image')); };
            img.src = URL.createObjectURL(new Blob([svg], {type: 'image/svg+xml'}));
        });
    }

    // --- PDF: jsPDF + svg2pdf (local files, loaded on first use), embedded font with Slovak letters ---
    var libs = null;
    function loadScript(url) {
        return new Promise(function (ok, fail) {
            var d = window.define; window.define = undefined;   // UMD files must set their globals even when a page has an AMD loader
            var s = document.createElement('script'); s.src = url;
            s.onload = function () { window.define = d; ok(); }; s.onerror = function () { window.define = d; fail(new Error('load ' + url)); };
            document.head.appendChild(s);
        });
    }
    function fontB64(url) {
        return fetch(url, {credentials: 'same-origin'}).then(function (r) { if (!r.ok) throw new Error('font'); return r.arrayBuffer(); }).then(function (buf) {
            var b = new Uint8Array(buf), s = '', i; for (i = 0; i < b.length; i += 32768) s += String.fromCharCode.apply(null, b.subarray(i, i + 32768));
            return btoa(s);
        });
    }
    function pdfLibs(base) {
        if (!libs) {
            libs = loadScript(base + '&asset=jspdf').then(function () { return loadScript(base + '&asset=svg2pdf'); })
                .then(function () { return Promise.all([fontB64(base + '&asset=font-r'), fontB64(base + '&asset=font-b')]); })
                .catch(function (e) { libs = null; throw e; });
        }
        return libs;
    }
    var PAPER = {a4: [210, 297], a3: [297, 420], a2: [420, 594], a1: [594, 841], a0: [841, 1189]};
    function toPdf(svg, sc, opt, base) {
        return pdfLibs(base).then(function (fonts) {
            var size = opt.paper === 'custom' ? [Math.max(50, opt.w || 0), Math.max(50, opt.h || 0)] : (PAPER[opt.paper] || PAPER.a3).slice();
            var land = opt.orient === 'landscape' || (opt.orient !== 'portrait' && sc.w > sc.h);
            var W = land ? Math.max(size[0], size[1]) : Math.min(size[0], size[1]), H = land ? Math.min(size[0], size[1]) : Math.max(size[0], size[1]);
            var doc = new window.jspdf.jsPDF({orientation: land ? 'landscape' : 'portrait', unit: 'mm', format: [W, H], compress: true});
            doc.addFileToVFS('LiberationSans-Regular.ttf', fonts[0]); doc.addFont('LiberationSans-Regular.ttf', 'LiberationSans', 'normal');
            doc.addFileToVFS('LiberationSans-Bold.ttf', fonts[1]); doc.addFont('LiberationSans-Bold.ttf', 'LiberationSans', 'bold');
            doc.setFont('LiberationSans', 'normal');
            var m = 8, k = Math.min((W - 2 * m) / sc.w, (H - 2 * m) / sc.h), w = sc.w * k, h = sc.h * k;
            var holder = document.createElement('div'); holder.style.cssText = 'position:absolute;left:-99999px;top:0;width:10px;height:10px;overflow:hidden';
            holder.innerHTML = svg.replace(/font-family="[^"]*"/g, 'font-family="LiberationSans"'); document.body.appendChild(holder);
            return doc.svg(holder.firstChild, {x: (W - w) / 2, y: (H - h) / 2, width: w, height: h}).then(function () {
                holder.remove(); return doc.output('blob');
            }, function (e) { holder.remove(); throw e; });
        });
    }

    /**
     * Run one export. opt: {format: svg|png|pdf|json|drawio, scale, paper, orient, w, h, onlySelected}
     * ctx: see scene(); meta: {version, map, base (url of the plugin page, '?' included), title}
     */
    function run(ctx, opt, meta) {
        var sc = scene(Object.assign({}, ctx, {onlySelected: !!opt.onlySelected}));
        if (!sc.nodes.length) return Promise.reject(new Error('empty'));
        var d = new Date(), pad = function (v) { return (v < 10 ? '0' : '') + v; };
        var name = 'netmap-' + meta.map + '-' + d.getFullYear() + pad(d.getMonth() + 1) + pad(d.getDate()) + '-' + pad(d.getHours()) + pad(d.getMinutes());
        var svg = toSvg(sc, meta.title);
        if (opt.format === 'svg') { download(new Blob([svg], {type: 'image/svg+xml'}), name + '.svg'); return Promise.resolve(); }
        if (opt.format === 'json') { download(new Blob([toJson(sc, meta)], {type: 'application/json'}), name + '.json'); return Promise.resolve(); }
        if (opt.format === 'drawio') { download(new Blob([toDrawio(sc, meta)], {type: 'application/xml'}), name + '.drawio'); return Promise.resolve(); }
        if (opt.format === 'png') return toPng(svg, sc, opt.scale || 2).then(function (b) { download(b, name + '.png'); });
        if (opt.format === 'pdf') return toPdf(svg, sc, opt, meta.base).then(function (b) { download(b, name + '.pdf'); });
        return Promise.reject(new Error('format'));
    }

    window.NetMapExport = {run: run, scene: scene, toSvg: toSvg, toJson: toJson, toDrawio: toDrawio};
})();
