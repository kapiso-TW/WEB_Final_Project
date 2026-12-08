@extends('layouts.app')
@push('styles')
    @vite(['resources/css/trainingmenu.css'])
@endpush

{{-- view content --}}
@section('content')
    @php
        $toMin = fn ($time) => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
        $formatAxis = fn ($minutes) => sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);

        if ($sessions->isNotEmpty()) {
            $firstStart = $toMin($sessions->first()->start_time);
            $lastEnd = $sessions->max(fn ($session) => $toMin($session->end_time));
            $axisStart = min(6 * 60, intdiv($firstStart, 60) * 60);
            $axisEnd = max(22 * 60, intdiv($lastEnd + 59, 60) * 60);
            $axisDuration = $axisEnd - $axisStart;
        }

        $totalMinutes = $sessions->sum('minutes');

        $defaultStart = $sessions->last()?->end_time ?? '18:00';
        $startMinutes = $toMin($defaultStart);
        $endMinutes = min($startMinutes + 30, 23 * 60 + 59);
        $defaultEnd = $endMinutes > $startMinutes ? $formatAxis($endMinutes) : null;
    @endphp

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h1 class="page-title mb-0">訓練菜單</h1>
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
                <input type="text" name="item_name" id="item_name" class="form-control" aria-label="訓練項目名稱"
                       placeholder="例如 接發球" maxlength="100" value="{{ old('item_name') }}" required>
                <button type="submit" class="btn btn-outline-secondary text-nowrap">新增</button>
            </form>

            <ul class="tm-list">
                @forelse ($items as $item)
                    @php
                        $itemUsage = $usage[$item->id] ?? null;
                        $confirmText = $itemUsage
                            ? "這個項目已排在 {$itemUsage->days} 天、共 {$itemUsage->total} 個時段，刪除會一併刪除這些時段，確定嗎？"
                            : '確定刪除這個訓練項目？';
                    @endphp
                    <li>
                        <span>
                            {{ $item->name }}
                            @if ($itemUsage)
                                <small class="tm-muted">（已排 {{ $itemUsage->total }} 個時段）</small>
                            @endif
                        </span>
                        <form method="POST" action="{{ route('trainingmenu.item.destroy', $item->id) }}"
                              data-confirm="{{ $confirmText }}" onsubmit="return confirm(this.dataset.confirm)">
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
            <p class="tm-muted">搜尋並選擇訓練項目，再輸入起訖時間（例如 09:30 或 0930）。</p>

            @if ($items->isEmpty())
                <p class="tm-empty mb-0">先在「訓練項目」新增想練的內容，就能安排時段。</p>
            @else
                <form method="POST" action="{{ route('trainingmenu.store') }}" class="tm-add">
                    @csrf
                    <input type="hidden" name="training_date" value="{{ $date }}">
                    <div class="tm-item-picker" id="tm-item-picker">
                        <label for="tm-item-select" class="form-label">訓練項目</label>
                        <select name="item_id" id="tm-item-select" class="form-select" required>
                            <option value="">選擇項目</option>
                            @foreach ($items as $item)
                                <option value="{{ $item->id }}" @selected(old('item_id') == $item->id)>{{ $item->name }}</option>
                            @endforeach
                        </select>
                        <div class="tm-picker-search" hidden>
                            <input type="text" id="tm-item-search" class="form-control" placeholder="輸入關鍵字"
                                   role="combobox" aria-autocomplete="list" aria-expanded="false"
                                   aria-controls="tm-item-options" autocomplete="off" maxlength="100">
                            <div class="tm-item-menu" hidden>
                                <ul class="tm-item-options" id="tm-item-options" role="listbox" aria-label="訓練項目"></ul>
                                <p class="tm-no-matches mb-0" role="status" hidden>找不到符合的項目</p>
                            </div>
                        </div>
                    </div>
                    @foreach (['start' => '開始時間', 'end' => '結束時間'] as $side => $label)
                        <div class="tm-time-field">
                            <label for="tm-{{ $side }}-time" class="form-label">{{ $label }}</label>
                            <input type="text" name="{{ $side }}_time" id="tm-{{ $side }}-time" class="form-control"
                                   inputmode="numeric" maxlength="5" pattern="([01][0-9]|2[0-3]):?[0-5][0-9]"
                                   title="請輸入 24 小時制時間，例如 09:30 或 0930" placeholder="HH:MM"
                                   value="{{ old($side . '_time', $side === 'start' ? $defaultStart : $defaultEnd) }}" required>
                        </div>
                    @endforeach
                    <button type="submit" class="btn btn-primary text-nowrap">加入時段</button>
                </form>
            @endif

            @if ($sessions->isNotEmpty())
                <div class="tm-bar mt-3" aria-hidden="true">
                    @foreach ($sessions as $session)
                        @php
                            $start = $toMin($session->start_time);
                            $end = $toMin($session->end_time);
                            $left = ($start - $axisStart) / $axisDuration * 100;
                            $width = ($end - $start) / $axisDuration * 100;
                        @endphp
                        <div class="tm-seg tm-c{{ $session->item_id % 5 }}" style="left: {{ $left }}%; width: {{ $width }}%;"
                             title="{{ $session->name }} {{ $session->start_time }} – {{ $session->end_time }}">
                            @if ($width > 9){{ $session->name }}@endif
                        </div>
                    @endforeach
                </div>
                <div class="tm-axis" aria-hidden="true">
                    <span>{{ $formatAxis($axisStart) }}</span>
                    <span>{{ $formatAxis($axisStart + intdiv($axisDuration, 2)) }}</span>
                    <span>{{ $formatAxis($axisEnd) }}</span>
                </div>
                <ul class="tm-rows">
                    @foreach ($sessions as $s)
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
                    @endforeach
                </ul>

                <div class="tm-total">
                    共 {{ $sessions->count() }} 個時段，合計 {{ intdiv((int) $totalMinutes, 60) }} 小時 {{ (int) $totalMinutes % 60 }} 分鐘
                </div>
            @elseif ($items->isNotEmpty())
                <p class="tm-empty mt-3 mb-0">這天還沒有排訓練。選擇項目與起訖時間後，按「加入時段」。</p>
            @endif
        </div>
    </div>

    @if ($items->isNotEmpty())
        <script>
            (() => {
                const picker = document.getElementById('tm-item-picker');
                const select = picker.querySelector('select');
                const search = picker.querySelector('.tm-picker-search');
                const input = search.querySelector('input');
                const menu = search.querySelector('.tm-item-menu');
                const list = search.querySelector('[role="listbox"]');
                const noMatches = search.querySelector('[role="status"]');
                const options = Array.from(select.options).filter(option => option.value);
                let activeIndex = -1;

                const matches = () => Array.from(list.children);
                const close = () => {
                    menu.hidden = true;
                    input.setAttribute('aria-expanded', 'false');
                    input.removeAttribute('aria-activedescendant');
                    activeIndex = -1;
                };

                const syncSelection = () => {
                    const exact = options.find(option => option.text === input.value.trim());
                    select.value = exact?.value ?? '';
                    input.setCustomValidity(select.value || !input.value ? '' : '請選擇清單中的訓練項目');
                };

                const render = (query = '') => {
                    const term = query.trim().toLocaleLowerCase();
                    list.replaceChildren();
                    for (const option of options) {
                        if (!option.text.toLocaleLowerCase().includes(term)) continue;
                        const row = document.createElement('li');
                        row.id = 'tm-option-' + option.value;
                        row.dataset.value = option.value;
                        row.setAttribute('role', 'option');
                        row.setAttribute('aria-selected', String(option.value === select.value));
                        row.textContent = option.text;
                        list.append(row);
                    }

                    activeIndex = -1;
                    input.removeAttribute('aria-activedescendant');
                    menu.hidden = false;
                    list.scrollTop = 0;
                    noMatches.hidden = list.children.length > 0;
                    input.setAttribute('aria-expanded', 'true');
                };

                const choose = (row) => {
                    input.value = row.textContent;
                    select.value = row.dataset.value;
                    input.setCustomValidity('');
                    close();
                };

                input.value = select.value ? select.selectedOptions[0].text : '';
                input.required = true;
                select.required = false;
                select.classList.add('d-none');
                picker.querySelector('label').htmlFor = input.id;
                search.hidden = false;

                input.addEventListener('focus', () => render(select.value ? '' : input.value));
                input.addEventListener('click', () => {
                    if (menu.hidden) render(select.value ? '' : input.value);
                });
                input.addEventListener('input', () => {
                    syncSelection();
                    render(input.value);
                });
                input.addEventListener('blur', close);
                list.addEventListener('mousedown', event => event.preventDefault());
                list.addEventListener('click', event => {
                    const row = event.target.closest('[role="option"]');
                    if (row) choose(row);
                });
                input.addEventListener('keydown', event => {
                    if (event.isComposing || event.keyCode === 229) return;
                    if (event.key === 'Escape' && !menu.hidden) {
                        event.preventDefault();
                        close();
                        return;
                    }

                    if (event.key === 'Enter' && !menu.hidden && activeIndex >= 0) {
                        event.preventDefault();
                        choose(matches()[activeIndex]);
                        return;
                    }

                    if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
                    event.preventDefault();
                    if (menu.hidden) render(select.value ? '' : input.value);
                    const rows = matches();
                    if (!rows.length) return;
                    const direction = event.key === 'ArrowDown' ? 1 : -1;
                    rows[activeIndex]?.classList.remove('is-active');
                    activeIndex = activeIndex < 0
                        ? (direction === 1 ? 0 : rows.length - 1)
                        : (activeIndex + direction + rows.length) % rows.length;
                    const row = rows[activeIndex];
                    row.classList.add('is-active');
                    input.setAttribute('aria-activedescendant', row.id);
                    row.scrollIntoView({ block: 'nearest' });
                });
            })();
        </script>
    @endif
@endsection
