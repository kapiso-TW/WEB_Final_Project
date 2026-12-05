@extends('layouts.app')
@push('styles')
    @vite(['resources/css/trainingmenu.css'])
    @vite(['resources/css/variables.css'])
@endpush

{{-- view content --}}
@section('content')
    @php
        // 時間軸範圍 06:00 ~ 22:00
        $axisStart = 6 * 60;
        $axisEnd   = 22 * 60;
        $toMin = fn ($t) => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
        $totalMinutes = $sessions->sum('minutes');

        // 分鐘選單的間隔：1 = 00~59 每分鐘都能選；想改成 5 分鐘一格就改成 5
        $minuteStep = 1;

        // 開始時間預設接在當天最後一個時段的結束時間
        $defaultHour = null;
        $defaultMinute = null;
        if ($sessions->isNotEmpty()) {
            [$h, $m] = array_map('intval', explode(':', $sessions->last()->end_time));
            if ($m % $minuteStep === 0) {
                $defaultHour = $h;
                $defaultMinute = $m;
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
                    <li>
                        <span>{{ $item->name }}</span>
                        <form method="POST" action="{{ route('trainingmenu.item.destroy', $item->id) }}"
                              onsubmit="return confirm('確定刪除這個訓練項目？')">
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
                    <div class="tm-time-group">
                        <select name="start_hour" class="form-select" aria-label="開始（時）" required>
                            <option value="">時</option>
                            @for ($h = 0; $h < 24; $h++)
                                <option value="{{ $h }}" @selected((string) old('start_hour', $defaultHour) === (string) $h)>{{ sprintf('%02d', $h) }}</option>
                            @endfor
                        </select>
                        <span>:</span>
                        <select name="start_minute" class="form-select" aria-label="開始（分）" required>
                            <option value="">分</option>
                            @for ($m = 0; $m < 60; $m += $minuteStep)
                                <option value="{{ $m }}" @selected((string) old('start_minute', $defaultMinute) === (string) $m)>{{ sprintf('%02d', $m) }}</option>
                            @endfor
                        </select>
                    </div>
                    <span>到</span>
                    <div class="tm-time-group">
                        <select name="end_hour" class="form-select" aria-label="結束（時）" required>
                            <option value="">時</option>
                            @for ($h = 0; $h < 24; $h++)
                                <option value="{{ $h }}" @selected((string) old('end_hour') === (string) $h)>{{ sprintf('%02d', $h) }}</option>
                            @endfor
                        </select>
                        <span>:</span>
                        <select name="end_minute" class="form-select" aria-label="結束（分）" required>
                            <option value="">分</option>
                            @for ($m = 0; $m < 60; $m += $minuteStep)
                                <option value="{{ $m }}" @selected((string) old('end_minute') === (string) $m)>{{ sprintf('%02d', $m) }}</option>
                            @endfor
                        </select>
                    </div>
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
            <div class="tm-axis"><span>06:00</span><span>14:00</span><span>22:00</span></div>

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
@endsection
