@extends('layouts.app')
@push('styles')
    @vite(['resources/css/tacticalboard.css'])
@endpush

{{-- view content --}}
@section('content')
    <h1 class="page-title">戰術板</h1>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="tb-layout">
        {{-- 戰術板畫布 --}}
        <div>
            <div class="tb-toolbar">
                <div class="tb-modes" role="group" aria-label="球場操作模式">
                    <button id="tb-modeMove" class="btn btn-sm tb-mode" type="button" aria-pressed="true">移動球員</button>
                    <button id="tb-modeDraw" class="btn btn-sm tb-mode" type="button" aria-pressed="false">畫跑位</button>
                    <button id="tb-modeAttacker" class="btn btn-sm tb-mode" type="button" aria-pressed="false">指定攻擊手</button>
                </div>
                <button id="tb-undo" class="btn btn-sm btn-outline-secondary" type="button">復原</button>
                <button id="tb-clear" class="btn btn-sm btn-outline-secondary" type="button">清除</button>
                <span class="tb-sep"></span>
                <select id="tb-preset" class="form-select form-select-sm w-auto" aria-label="選擇站位">
                    <option value="base">基本站位</option>
                    <option value="receive">接發球站位</option>
                </select>
                <select id="tb-rotTeam" class="form-select form-select-sm w-auto" aria-label="輪轉哪一隊">
                    <option value="home">我方</option>
                    <option value="away">對手</option>
                </select>
                <button id="tb-rotate" class="btn btn-sm btn-outline-secondary" type="button">輪轉</button>
                <button id="tb-toggleAway" class="btn btn-sm btn-outline-secondary" type="button">顯示對手</button>
            </div>

            <div class="tb-toolbar">
                <button id="tb-clearAttacker" class="btn btn-sm btn-outline-secondary" type="button">取消攻擊手</button>
                <span class="tb-sep"></span>
                <label for="tb-span" class="tb-label">攔網寬度</label>
                <input type="range" id="tb-span" class="form-range tb-range" min="0.6" max="1.2" step="0.1" value="0.9">
                <span id="tb-spanVal" class="tb-value">0.9 m</span>
            </div>

            <div class="tb-board">
                <svg id="tb-court" viewBox="0 0 1000 560" role="img" aria-label="排球場地" aria-describedby="tb-hint tb-legend">
                    <defs>
                        <marker id="tb-arrow" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                            <path d="M0 0 L10 5 L0 10 z" fill="#111"/>
                        </marker>
                        <pattern id="tb-blocked" width="12" height="12" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
                            <rect width="12" height="12" fill="#bd3042" fill-opacity=".25"/>
                            <path d="M 0 0 V 12" stroke="#5b1d2d" stroke-width="3" stroke-opacity=".75"/>
                        </pattern>
                        <clipPath id="tb-clip"><rect id="tb-clipRect" x="0" y="70" width="1000" height="420"/></clipPath>
                    </defs>
                    <rect x="80" y="70" width="840" height="420" fill="#e2b274"/>
                    <g stroke="#fff" stroke-width="4" fill="none">
                        <rect x="80" y="70" width="840" height="420"/>
                        <line x1="360" y1="70" x2="360" y2="490"/>
                        <line x1="640" y1="70" x2="640" y2="490"/>
                    </g>
                    <g id="tb-attackLayer"></g>
                    <line x1="500" y1="52" x2="500" y2="508" stroke="#111" stroke-width="6"/>
                    <circle cx="500" cy="52" r="6" fill="#111"/>
                    <circle cx="500" cy="508" r="6" fill="#111"/>
                    <g id="tb-blockLayer"></g>
                    <g id="tb-lineLayer"></g>
                    <g id="tb-playerLayer"></g>
                </svg>
            </div>
            <ul class="tb-legend" id="tb-legend" hidden>
                <li><span class="tb-legend__swatch tb-legend__swatch--blocked" aria-hidden="true"></span>攔網封鎖</li>
                <li><span class="tb-legend__swatch tb-legend__swatch--open" aria-hidden="true"></span>攻擊空檔</li>
            </ul>
            <p class="tb-hint" id="tb-hint">
                拖曳可移動球員，連點兩下可改背號。「畫跑位」可畫箭頭。
                選擇「指定攻擊手」後點選球員，即可查看攻擊範圍。距網 0.5 m 內的對面球員視為攔網手。
            </p>
        </div>

        {{-- 儲存與已存戰術 --}}
        <div>
            <div class="card p-3 mb-3">
                <form method="POST" action="{{ route('tacticalboard.store') }}" id="tb-form">
                    @csrf
                    <input type="hidden" name="tactic_id" id="tactic_id" value="{{ old('tactic_id') }}">
                    <input type="hidden" name="tactic_data" id="tactic_data">

                    <div class="mb-3">
                        <label for="tactic_name" class="form-label">戰術名稱</label>
                        <input type="text" name="tactic_name" id="tactic_name" class="form-control"
                               value="{{ old('tactic_name') }}" maxlength="100" required>
                    </div>

                    <button type="submit" class="btn btn-primary">儲存戰術</button>
                    <button type="button" id="tb-new" class="btn btn-outline-secondary">建立新戰術</button>
                </form>
            </div>

            <h5>已儲存的戰術</h5>
            <ul class="tb-saved">
                @forelse ($tactics as $tactic)
                    <li data-id="{{ $tactic->id }}">
                        <button type="button" class="tb-name">
                            {{ $tactic->name }}
                            <small>{{ $tactic->updated_label }}</small>
                        </button>
                        <form method="POST" action="{{ route('tacticalboard.destroy', $tactic->id) }}"
                              onsubmit="return confirm('確定刪除這個戰術？')">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-danger">刪除</button>
                        </form>
                    </li>
                @empty
                    <li class="tb-empty">還沒有儲存的戰術。排好位置後輸入名稱，按「儲存戰術」。</li>
                @endforelse
            </ul>
        </div>
    </div>

    <script>
    (() => {
        const NS = 'http://www.w3.org/2000/svg';
        const svg = document.getElementById('tb-court');
        const playerLayer = document.getElementById('tb-playerLayer');
        const lineLayer = document.getElementById('tb-lineLayer');
        const attackLayer = document.getElementById('tb-attackLayer');
        const blockLayer = document.getElementById('tb-blockLayer');
        const clipRect = document.getElementById('tb-clipRect');
        const legend = document.getElementById('tb-legend');
        const idInput = document.getElementById('tactic_id');
        const nameInput = document.getElementById('tactic_name');
        const dataInput = document.getElementById('tactic_data');
        const spanInput = document.getElementById('tb-span');
        const spanVal = document.getElementById('tb-spanVal');

        const saved = @json($tactics->keyBy('id'));
        const initialId = @json(session('current_id'));

        // 場地：18 m x 9 m，1 m = 46.67 px；網在 x = 500
        const SCALE = 840 / 18;
        const NET_X = 500;
        const R = 28;                 // 球員圓圈半徑
        const NET_PAD = R + 3;        // 球員中心離網的最小距離（圓圈邊緣貼網）
        const COURT = { x1: 80, x2: 920, y1: 70, y2: 490 };
        const BLOCK_DIST = 0.5;       // 身體邊緣距網 0.5 m 內視為攔網手（固定）
        const SPAN_MIN = 0.6;         // 攔網寬度範圍（m）
        const SPAN_MAX = 1.2;
        const clampSpan = (v) => Math.min(SPAN_MAX, Math.max(SPAN_MIN, Number(v) || 0.9));

        // 以場上位置 1~6 為索引（1 右後、2 右前、3 中前、4 左前、5 左後、6 中後）
        const HOME_SLOTS = {
            base: {
                4: { x: 430, y: 170 }, 3: { x: 430, y: 280 }, 2: { x: 430, y: 390 },
                5: { x: 200, y: 170 }, 6: { x: 200, y: 280 }, 1: { x: 200, y: 390 },
            },
            receive: {
                4: { x: 330, y: 150 }, 3: { x: 440, y: 300 }, 2: { x: 340, y: 420 },
                5: { x: 190, y: 200 }, 6: { x: 170, y: 290 }, 1: { x: 190, y: 380 },
            },
        };
        // 對手面向左邊，所以左右相反：上方是右邊（2、1），下方是左邊（4、5）
        const AWAY_SLOTS = {
            2: { x: 570, y: 170 }, 3: { x: 570, y: 280 }, 4: { x: 570, y: 390 },
            1: { x: 830, y: 170 }, 6: { x: 830, y: 280 }, 5: { x: 830, y: 390 },
        };
        const HOME_ORDER = [4, 3, 2, 5, 6, 1];   // h0~h5 起始所在位置
        const AWAY_ORDER = [2, 3, 4, 1, 6, 5];   // a0~a5 起始所在位置
        // 排球輪轉：順時針，2 號位 → 1 → 6 → 5 → 4 → 3 → 2
        const NEXT_POS = { 2: 1, 1: 6, 6: 5, 5: 4, 4: 3, 3: 2 };

        const defaultSettings = () => ({ span: 0.9, attacker: null });

        let state = { players: [], lines: [], settings: defaultSettings() };
        let mode = 'move';
        let showAway = false;

        // 直接限制：雙方球員不能越過網子
        const clampPlayer = (p) => {
            p.y = Math.max(20, Math.min(540, p.y));
            if (p.team === 'home') p.x = Math.max(20, Math.min(NET_X - NET_PAD, p.x));
            else p.x = Math.max(NET_X + NET_PAD, Math.min(980, p.x));
        };

        const buildPlayers = (key) => {
            const home = HOME_ORDER.map((pos, i) => ({
                id: 'h' + i, team: 'home', label: String(pos), pos, ...HOME_SLOTS[key][pos],
            }));
            const away = AWAY_ORDER.map((pos, i) => ({
                id: 'a' + i, team: 'away', label: String(i + 1), pos, ...AWAY_SLOTS[pos],
            }));
            const all = [...home, ...(showAway ? away : [])];
            all.forEach(clampPlayer);
            return all;
        };

        // 舊戰術沒有位置欄位時，依球員 id 補上
        const ensurePos = () => {
            state.players.forEach((p) => {
                if (p.pos) return;
                const i = parseInt(String(p.id).slice(1), 10);
                const order = p.team === 'home' ? HOME_ORDER : AWAY_ORDER;
                p.pos = order[i] || null;
            });
        };

        // 輪轉：每位球員移到「下一個位置」目前所在的地方，背號跟著人走
        const rotateTeam = (team) => {
            const ps = state.players.filter((p) => p.team === team);
            const positions = new Set(ps.map((p) => p.pos));
            if (ps.length !== 6 || positions.size !== 6 || ![...positions].every((v) => NEXT_POS[v])) return false;
            const spot = {};
            ps.forEach((p) => { spot[p.pos] = { x: p.x, y: p.y }; });
            ps.forEach((p) => {
                const np = NEXT_POS[p.pos];
                p.x = spot[np].x;
                p.y = spot[np].y;
                p.pos = np;
            });
            return true;
        };

        const el = (name, attrs = {}) => {
            const n = document.createElementNS(NS, name);
            for (const k in attrs) n.setAttribute(k, attrs[k]);
            return n;
        };

        const toSvg = (evt) => {
            const pt = svg.createSVGPoint();
            pt.x = evt.clientX; pt.y = evt.clientY;
            const p = pt.matrixTransform(svg.getScreenCTM().inverse());
            return { x: p.x, y: p.y };
        };

        const sideName = (p) => (p.team === 'home' ? '我方 ' : '對手 ') + p.label;

        // ---- 攻擊路線判斷 ----
        const analyze = () => {
            const s = state.settings;
            const att = state.players.find((p) => p.id === s.attacker);
            if (!att) return null;

            const half = (s.span * SCALE) / 2;

            // 對面、身體邊緣離網在設定距離內的球員 = 攔網手
            const blockers = state.players
                .filter((p) => p.team !== att.team)
                .map((p) => ({ p, gap: Math.abs(p.x - NET_X) - R }))
                .filter((o) => o.gap <= BLOCK_DIST * SCALE)
                .sort((a, b) => a.p.y - b.p.y);

            // 每位攔網手在網上封住 [y - 臂展/2, y + 臂展/2]，重疊的合併
            const iv = blockers
                .map((o) => [Math.max(COURT.y1, o.p.y - half), Math.min(COURT.y2, o.p.y + half)])
                .filter((v) => v[1] > v[0])
                .sort((a, b) => a[0] - b[0]);
            const merged = [];
            iv.forEach((v) => {
                const last = merged[merged.length - 1];
                if (last && v[0] <= last[1]) last[1] = Math.max(last[1], v[1]);
                else merged.push([v[0], v[1]]);
            });

            // 網上沒被封住的空檔
            const open = [];
            let cur = COURT.y1;
            merged.forEach((v) => {
                if (v[0] > cur) open.push([cur, v[0]]);
                cur = Math.max(cur, v[1]);
            });
            if (cur < COURT.y2) open.push([cur, COURT.y2]);

            const blockedPx = merged.reduce((sum, v) => sum + (v[1] - v[0]), 0);
            return { att, blockers, merged, open, half, blockedPx };
        };

        // 從攻擊手穿過網上 yN 這一點，延伸到對面球場邊界的交點
        const exitPoint = (att, yN) => {
            const dx = NET_X - att.x;
            const dy = yN - att.y;
            const xLim = att.team === 'home' ? COURT.x2 : COURT.x1;
            let t = (xLim - att.x) / dx;
            if (dy > 0) t = Math.min(t, (COURT.y2 - att.y) / dy);
            else if (dy < 0) t = Math.min(t, (COURT.y1 - att.y) / dy);
            return [att.x + dx * t, att.y + dy * t];
        };

        const wedge = (att, y1, y2, fill) => {
            const far = (y) => {
                const dx = NET_X - att.x, dy = y - att.y, L = Math.hypot(dx, dy);
                return [att.x + (dx / L) * 3000, att.y + (dy / L) * 3000];
            };
            const a = far(y1), b = far(y2);
            return el('polygon', { points: `${att.x},${att.y} ${a.join(',')} ${b.join(',')}`, fill });
        };

        const renderAttack = (an) => {
            attackLayer.replaceChildren();
            blockLayer.replaceChildren();
            legend.hidden = !an;
            if (!an) return;
            const { att, blockers, merged, open, half } = an;
            const homeSide = att.team === 'home';

            clipRect.setAttribute('x', homeSide ? att.x : COURT.x1);
            clipRect.setAttribute('y', COURT.y1);
            clipRect.setAttribute('width', homeSide ? COURT.x2 - att.x : att.x - COURT.x1);
            clipRect.setAttribute('height', COURT.y2 - COURT.y1);

            const g = el('g', { 'clip-path': 'url(#tb-clip)' });
            merged.forEach((v) => g.appendChild(wedge(att, v[0], v[1], 'url(#tb-blocked)')));
            open.forEach((v) => g.appendChild(wedge(att, v[0], v[1], 'rgba(25,135,84,.28)')));
            attackLayer.appendChild(g);

            const edges = new Set([COURT.y1, COURT.y2]);
            merged.forEach((v) => { edges.add(v[0]); edges.add(v[1]); });
            edges.forEach((y) => {
                const e = exitPoint(att, y);
                attackLayer.appendChild(el('line', {
                    x1: att.x, y1: att.y, x2: e[0], y2: e[1],
                    stroke: '#111', 'stroke-width': 2, 'stroke-dasharray': '8 6', opacity: 0.55,
                }));
            });

            // 攔網手在網上的手臂展開範圍
            blockers.forEach((o) => {
                blockLayer.appendChild(el('line', {
                    x1: NET_X, y1: o.p.y - half, x2: NET_X, y2: o.p.y + half,
                    stroke: '#fd7e14', 'stroke-width': 8, 'stroke-linecap': 'round',
                }));
            });
        };

        const render = () => {
            playerLayer.replaceChildren();
            lineLayer.replaceChildren();
            const an = analyze();
            renderAttack(an);

            state.lines.forEach((l) => {
                lineLayer.appendChild(el('polyline', {
                    points: l.points.map((p) => p.join(',')).join(' '), fill: 'none', stroke: '#111',
                    'stroke-width': 4, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'marker-end': 'url(#tb-arrow)',
                }));
            });

            const blockerIds = new Set(an ? an.blockers.map((o) => o.p.id) : []);
            state.players.forEach((p) => {
                const isAtt = an && an.att.id === p.id;
                const isBlk = blockerIds.has(p.id);
                const g = el('g', { class: 'tb-player', transform: `translate(${p.x} ${p.y})` });
                g.dataset.id = p.id;
                g.appendChild(el('circle', {
                    r: R,
                    fill: p.team === 'home' ? '#1b3a6b' : '#c0392b',
                    stroke: isAtt ? '#ffc107' : isBlk ? '#fd7e14' : '#fff',
                    'stroke-width': isAtt || isBlk ? 6 : 4,
                }));
                const t = el('text'); t.textContent = p.label; g.appendChild(t);
                playerLayer.appendChild(g);
            });
        };

        // ---- 拖曳球員 / 畫線 / 指定攻擊手 ----
        let drag = null;
        let drawing = null;

        svg.addEventListener('pointerdown', (e) => {
            if (mode === 'attacker') {
                const g = e.target.closest('.tb-player');
                if (!g) return;
                const id = g.dataset.id;
                state.settings.attacker = state.settings.attacker === id ? null : id;
                setMode('move');
                render();
                return;
            }
            if (mode === 'draw') {
                const p = toSvg(e);
                drawing = { points: [[Math.round(p.x), Math.round(p.y)]] };
                state.lines.push(drawing);
                svg.setPointerCapture(e.pointerId);
                render();
                return;
            }
            const g = e.target.closest('.tb-player');
            if (!g) return;
            const p = state.players.find((x) => x.id === g.dataset.id);
            const m = toSvg(e);
            drag = { p, dx: p.x - m.x, dy: p.y - m.y, sx: e.clientX, sy: e.clientY, moved: false };
            svg.setPointerCapture(e.pointerId);
        });

        svg.addEventListener('pointermove', (e) => {
            if (drawing) {
                const m = toSvg(e);
                const last = drawing.points[drawing.points.length - 1];
                if (Math.hypot(m.x - last[0], m.y - last[1]) > 8) {
                    drawing.points.push([Math.round(m.x), Math.round(m.y)]);
                    render();
                }
            } else if (drag) {
                if (Math.hypot(e.clientX - drag.sx, e.clientY - drag.sy) > 5) drag.moved = true;
                const m = toSvg(e);
                drag.p.x = Math.round(m.x + drag.dx);
                drag.p.y = Math.round(m.y + drag.dy);
                clampPlayer(drag.p);
                render();
            }
        });

        const endPointer = () => {
            if (drawing && drawing.points.length < 2) { state.lines.pop(); render(); }
            drawing = null; drag = null;
        };

        const renamePlayer = (p) => {
            const v = prompt('背號或名字（最多 3 個字）', p.label);
            if (v !== null && v.trim() !== '') { p.label = v.trim().slice(0, 3); render(); }
        };

        // 瀏覽器的 dblclick 會因為指標被鎖定而找不到球員，所以自己判斷連點兩下
        let lastTap = null;
        svg.addEventListener('pointerup', () => {
            if (drag && !drag.moved && mode === 'move') {
                const p = drag.p;
                const now = Date.now();
                if (lastTap && lastTap.id === p.id && now - lastTap.time < 400) {
                    lastTap = null;
                    setTimeout(() => renamePlayer(p), 0);
                } else {
                    lastTap = { id: p.id, time: now };
                }
            }
            endPointer();
        });
        svg.addEventListener('pointercancel', endPointer);

        // ---- 工具列 ----
        const MODE_BTN = { move: 'tb-modeMove', draw: 'tb-modeDraw', attacker: 'tb-modeAttacker' };
        const setMode = (m) => {
            mode = m;
            svg.classList.toggle('draw', m === 'draw');
            svg.classList.toggle('pick', m === 'attacker');
            Object.keys(MODE_BTN).forEach((k) => {
                document.getElementById(MODE_BTN[k]).setAttribute('aria-pressed', String(k === m));
            });
        };
        document.getElementById('tb-modeMove').onclick = () => setMode('move');
        document.getElementById('tb-modeDraw').onclick = () => setMode('draw');
        document.getElementById('tb-modeAttacker').onclick = () => setMode('attacker');
        document.getElementById('tb-clearAttacker').onclick = () => { state.settings.attacker = null; render(); };
        document.getElementById('tb-undo').onclick = () => { state.lines.pop(); render(); };
        document.getElementById('tb-clear').onclick = () => { state.lines = []; render(); };
        // 換站位：只移動我方球員到該站位各位置的點，輪轉順序和背號不變
        document.getElementById('tb-preset').onchange = (e) => {
            state.players.filter((p) => p.team === 'home' && HOME_SLOTS[e.target.value][p.pos]).forEach((p) => {
                const t = HOME_SLOTS[e.target.value][p.pos];
                p.x = t.x; p.y = t.y;
                clampPlayer(p);
            });
            render();
        };
        document.getElementById('tb-rotate').onclick = () => {
            const team = document.getElementById('tb-rotTeam').value;
            if (!state.players.some((p) => p.team === team)) {
                alert('請先按「顯示對手」');
                return;
            }
            if (!rotateTeam(team)) alert('這一隊的位置資料不完整，請按「建立新戰術」重新開始');
            else render();
        };
        document.getElementById('tb-toggleAway').onclick = (e) => {
            showAway = !showAway;
            e.target.textContent = showAway ? '隱藏對手' : '顯示對手';
            const homeNow = state.players.filter((p) => p.team === 'home');
            const away = showAway ? buildPlayers('base').filter((p) => p.team === 'away') : [];
            state.players = [...homeNow, ...away];
            render();
        };

        const syncControls = () => {
            const s = state.settings;
            s.span = clampSpan(s.span);
            spanInput.value = s.span;
            spanVal.textContent = s.span.toFixed(1) + ' m';
        };
        spanInput.addEventListener('input', () => {
            state.settings.span = clampSpan(parseFloat(spanInput.value));
            spanVal.textContent = state.settings.span.toFixed(1) + ' m';
            render();
        });

        // ---- 已儲存清單 ----
        const markCurrent = () => {
            document.querySelectorAll('.tb-saved li[data-id]').forEach((li) => {
                li.classList.toggle('current', li.dataset.id === String(idInput.value));
            });
        };

        const loadTactic = (id) => {
            const t = saved[id];
            if (!t) return;
            idInput.value = t.id;
            nameInput.value = t.name;
            state = JSON.parse(JSON.stringify(t.data));
            state.settings = Object.assign(defaultSettings(), state.settings || {});
            delete state.settings.dist;
            ensurePos();
            state.players.forEach(clampPlayer);
            showAway = state.players.some((p) => p.team === 'away');
            document.getElementById('tb-toggleAway').textContent = showAway ? '隱藏對手' : '顯示對手';
            syncControls(); render(); markCurrent();
        };

        document.querySelectorAll('.tb-saved li[data-id] .tb-name').forEach((button) => {
            button.addEventListener('click', () => loadTactic(button.closest('li').dataset.id));
        });

        document.getElementById('tb-new').onclick = () => {
            idInput.value = '';
            nameInput.value = '';
            showAway = false;
            document.getElementById('tb-toggleAway').textContent = '顯示對手';
            state = { players: buildPlayers('base'), lines: [], settings: defaultSettings() };
            syncControls(); render(); markCurrent();
        };

        // 送出表單前，把畫面狀態（含攔網設定）放進隱藏欄位
        document.getElementById('tb-form').addEventListener('submit', () => {
            dataInput.value = JSON.stringify(state);
        });

        // 初始化：剛儲存完就回到該戰術，否則顯示基本站位
        state = { players: buildPlayers('base'), lines: [], settings: defaultSettings() };
        syncControls(); render();
        if (initialId && saved[initialId]) loadTactic(initialId);
        else if (idInput.value && saved[idInput.value]) loadTactic(idInput.value);
    })();
    </script>
@endsection
