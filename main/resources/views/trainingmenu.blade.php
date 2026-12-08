@extends('layouts.app')
@push('styles')
    @vite(['resources/css/trainingmenu.css'])
@endpush

{{-- view content --}}
@section('content')
    @php
        // 時間軸範圍 00:00 ~ 24:00
        $axisStart = 0;
        $axisEnd   = 24 * 60;
        $toMin = fn ($t) => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
        $totalMinutes = $sessions->sum('minutes');

        // 分鐘選單的間隔：1 = 每分鐘都能選；想改成 5 分鐘一格就改成 5
        $minuteStep = 5;

        // 當天還沒有任何時段時，開始時間預設幾點（時、分）
        $fallbackStart = [18, 0];

        // 開始時間預設接在當天最後一個時段的結束時間，結束時間預設再加 30 分鐘
        $startAt    = $sessions->isNotEmpty()
            ? array_map('intval', explode(':', $sessions->last()->end_time))
            : $fallbackStart;
        $startTotal = $startAt[0] * 60 + $startAt[1];
        $endTotal   = min($startTotal + 30, 23 * 60 + 59);

        // 對齊分鐘間隔
        $snap       = fn ($total) => intdiv($total, 60) * 60 + intdiv($total % 60, $minuteStep) * $minuteStep;
        $startTotal = $snap($startTotal);
        $endTotal   = $snap($endTotal);

        $defaults = [
            'start_hour'   => intdiv($startTotal, 60),
            'start_minute' => $startTotal % 60,
            'end_hour'     => intdiv($endTotal, 60),
            'end_minute'   => $endTotal % 60,
        ];

        // 四個時間下拉選單：開始（時、分）、結束（時、分）
        $pickers = [];
        foreach (['start' => '開始', 'end' => '結束'] as $key => $title) {
            foreach (['hour' => ['時', 24, 1], 'minute' => ['分', 60, $minuteStep]] as $unit => $conf) {
                $field = $key . '_' . $unit;
                $pickers[] = [
                    'field' => $field,
                    'label' => $title . '（' . $conf[0] . '）',
                    'max'   => $conf[1],
                    'step'  => $conf[2],
                    'value' => (int) old($field, $defaults[$field]),
                ];
            }
        }
    @endphp

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="m-0">訓練菜單</h2>
        <form method="GET" action="{{ route('trainingmenu') }}" class="d-flex align-items-center gap-2 m-0">
            <label for="date" class="form-label m-0">日期</label>
            <input type="date" name="date" id="date" class="form-control form-control-sm w-auto"
                   value="{{ $date }}" onchange="this.form.submit()">
        </form>
    </div>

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

    <div class="tm-layout">
        {{-- 訓練項目 --}}
        <div class="card p-3">
            <h5>訓練項目</h5>
            <p class="tm-muted">輸入想練的內容，按新增就會儲存。</p>

            <form method="POST" action="{{ route('trainingmenu.item.store') }}" class="d-flex gap-2">
                @csrf
                <input type="hidden" name="date" value="{{ $date }}">
                <input type="text" name="item_name" id="item_name" class="form-control"
                       placeholder="例如 接發球" maxlength="100" value="{{ old('item_name') }}" required>
                <button type="submit" class="btn btn-primary text-nowrap">新增</button>
            </form>

            <ul class="tm-list">
                @forelse ($items as $item)
                    @php
                        $u = $usage[$item->id] ?? null;
                        $confirmText = $u
                            ? '這個項目已排在 ' . $u->days . ' 天、共 ' . $u->total . ' 個時段，刪除會一併刪除這些時段，確定嗎？'
                            : '確定刪除這個訓練項目？';
                    @endphp
                    <li>
                        <span>
                            {{ $item->name }}
                            @if ($u)
                                <small class="tm-muted">（已排 {{ $u->total }} 個時段）</small>
                            @endif
                        </span>
                        <form method="POST" action="{{ route('trainingmenu.item.destroy', $item->id) }}"
                              onsubmit="return confirm('{{ $confirmText }}')">
                            @csrf
                            <input type="hidden" name="date" value="{{ $date }}">
                            <button type="submit" class="btn btn-sm btn-outline-danger">刪除</button>
                        </form>
                    </li>
                @empty
                    <li class="tm-empty">還沒有項目。</li>
                @endforelse
            </ul>
        </div>

        {{-- 當天菜單 --}}
        <div class="card p-3">
            <h5>{{ $date }} 的訓練菜單</h5>
            <p class="tm-muted">從已儲存的項目選一個，再填起訖時間。</p>

            @if ($items->isEmpty())
                <div class="alert alert-light border">請先在左邊新增訓練項目。</div>
            @else
                <form method="POST" action="{{ route('trainingmenu.store') }}" class="tm-add">
                    @csrf
                    <input type="hidden" name="training_date" value="{{ $date }}">
                    <select name="item_id" class="form-select" aria-label="訓練項目" required>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected(old('item_id') == $item->id)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                    @foreach ($pickers as $p)
                        @if ($loop->index === 2)
                            <span>到</span>
                        @endif
                        @if ($loop->index % 2 === 0)
                            <div class="tm-time-group">
                        @else
                            <span>:</span>
                        @endif
                        <div class="dropdown tm-pick">
                            <input type="hidden" name="{{ $p['field'] }}" value="{{ $p['value'] }}">
                            <button type="button" class="btn btn-outline-secondary dropdown-toggle tm-pick-btn"
                                    data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ $p['label'] }}">{{ sprintf('%02d', $p['value']) }}</button>
                            <ul class="dropdown-menu tm-menu">
                                @for ($i = 0; $i < $p['max']; $i += $p['step'])
                                    <li><button type="button" class="dropdown-item {{ $i === $p['value'] ? 'active' : '' }}" data-value="{{ $i }}">{{ sprintf('%02d', $i) }}</button></li>
                                @endfor
                            </ul>
                        </div>
                        @if ($loop->index % 2 === 1)
                            </div>
                        @endif
                    @endforeach
                    <button type="submit" class="btn btn-primary text-nowrap">加入</button>
                </form>
            @endif

            <div class="tm-bar mt-3">
                @foreach ($sessions as $s)
                    @php
                        $left  = max(0, min(100, ($toMin($s->start_time) - $axisStart) / ($axisEnd - $axisStart) * 100));
                        $width = max(0, min(100 - $left, ($toMin($s->end_time) - $toMin($s->start_time)) / ($axisEnd - $axisStart) * 100));
                    @endphp
                    <div class="tm-seg tm-c{{ $s->item_id % 5 }}" style="left: {{ $left }}%; width: {{ $width }}%;"
                         title="{{ $s->name }} {{ $s->start_time }} – {{ $s->end_time }}">
                        @if ($width > 9){{ $s->name }}@endif
                    </div>
                @endforeach
            </div>
            <div class="tm-axis"><span>00:00</span><span>12:30</span><span>24:00</span></div>

            <ul class="tm-rows">
                @forelse ($sessions as $s)
                    <li>
                        <span class="tm-time">{{ $s->start_time }} – {{ $s->end_time }}</span>
                        <span class="tm-name">{{ $s->name }}</span>
                        <span class="tm-muted">{{ (int) $s->minutes }} 分鐘</span>
                        <form method="POST" action="{{ route('trainingmenu.destroy', $s->id) }}"
                              onsubmit="return confirm('確定刪除這個時段？')">
                            @csrf
                            <input type="hidden" name="date" value="{{ $date }}">
                            <button type="submit" class="btn btn-sm btn-outline-danger">刪除</button>
                        </form>
                    </li>
                @empty
                    <li class="tm-empty">這天還沒有排訓練。</li>
                @endforelse
            </ul>

            <div class="tm-total">
                @if ($sessions->isNotEmpty())
                    共 {{ $sessions->count() }} 個時段，合計 {{ intdiv((int) $totalMinutes, 60) }} 小時 {{ (int) $totalMinutes % 60 }} 分鐘
                @else
                    還沒有排訓練。
                @endif
            </div>
        </div>
    </div>
    <script>
    (() => {
        document.querySelectorAll('.tm-pick').forEach((pick) => {
            const input = pick.querySelector('input[type="hidden"]');
            const btn = pick.querySelector('.tm-pick-btn');
            const menu = pick.querySelector('.tm-menu');
            const items = pick.querySelectorAll('.dropdown-item');

            items.forEach((item) => {
                item.addEventListener('click', () => {
                    input.value = item.dataset.value;
                    btn.textContent = item.textContent;
                    items.forEach((i) => i.classList.remove('active'));
                    item.classList.add('active');
                });
            });

            // 打開時，把目前選的那一格捲到選單中間
            pick.addEventListener('shown.bs.dropdown', () => {
                const active = menu.querySelector('.dropdown-item.active');
                if (active) menu.scrollTop = active.offsetTop - (menu.clientHeight - active.offsetHeight) / 2;
            });
        });
    })();
    </script>
@endsection
