@extends('layouts.app')
@push('styles')
    @vite(['resources/css/matchrec.css'])
@endpush

@section('content')
    <div class="match-page">

        <h1 class="page-title">比賽紀錄</h1>

        <!-- 成功與錯誤提示訊息 -->
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="關閉通知"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="關閉通知"></button>
            </div>
        @endif

        <!-- ========================================== -->
        <!-- 區塊一：輸入整場比賽數據（支援多局＋多人） -->
        <!-- ========================================== -->
        <div class="card mb-4">
            <div class="card-header bg-white fw-bold">
                新增比賽紀錄
            </div>
            <div class="card-body">
                <form action="{{ route('matchrec.store') }}" method="POST">
                    @csrf

                    <!-- 比賽基本資訊 -->
                    <div class="row g-3 match-basics">
                        <div class="col-md-3">
                            <label class="form-label" for="match-match_date">比賽日期 <span class="text-danger">*</span></label>
                            <input type="date" name="match_date" id="match-match_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="match-tournament">盃賽名稱 <span class="text-danger">*</span></label>
                            <input type="text" name="tournament" id="match-tournament" class="form-control" placeholder="例如：系際盃" required maxlength="255">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="match-category">組別 <span class="text-danger">*</span></label>
                            <input type="text" name="category" id="match-category" class="form-control" placeholder="例如：男排" required maxlength="255">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="match-opponent">對戰對手 <span class="text-danger">*</span></label>
                            <input type="text" name="opponent" id="match-opponent" class="form-control" required maxlength="255">
                        </div>
                    </div>

                    <!-- 動態局數容器（預設顯示第 1 局） -->
                    <div id="sets-container">
                        <div class="set-block" data-set-index="0">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <h5 class="mb-0 fw-bold set-title">第 1 局數據</h5>
                                    <button type="button" class="btn btn-outline-danger btn-sm remove-set-btn d-none">移除此局</button>
                                </div>
                                <div class="match-scores">
                                    <label class="match-score">我方得分<input type="number" name="sets[0][score_us]" class="form-control form-control-sm" min="0" max="999" value="0" required></label>
                                    <label class="match-score">對方得分<input type="number" name="sets[0][score_them]" class="form-control form-control-sm" min="0" max="999" value="0" required></label>
                                </div>
                            </div>

                            <div class="players-container">
                                <div class="player-row">
                                    <div class="match-player-actions">
                                        <button type="button" class="btn btn-outline-danger btn-sm remove-player-btn">移除球員</button>
                                    </div>
                                    <div class="match-player-grid">
                                        <fieldset>
                                            <legend>球員資料</legend>
                                            <label class="match-field"><span>姓名</span><input type="text" name="sets[0][players][0][name]" list="team-players-list" class="form-control form-control-sm" required maxlength="255"></label>
                                            <label class="match-field"><span>背號</span><input type="number" inputmode="numeric" name="sets[0][players][0][number]" class="form-control form-control-sm" required min="0" max="999"></label>
                                        </fieldset>
                                        <fieldset>
                                            <legend>發球</legend>
                                            <label class="match-field"><span>成功</span><input type="number" inputmode="numeric" name="sets[0][players][0][serve_win]" class="form-control form-control-sm text-center" min="0" max="999" value="0"></label>
                                            <label class="match-field"><span>總嘗試次數</span><input type="number" inputmode="numeric" name="sets[0][players][0][serve_total]" class="form-control form-control-sm text-center" min="0" max="999" value="0" required></label>
                                        </fieldset>
                                        <fieldset>
                                            <legend>接發</legend>
                                            <label class="match-field"><span>成功</span><input type="number" inputmode="numeric" name="sets[0][players][0][receive_win]" class="form-control form-control-sm text-center" min="0" max="999" value="0"></label>
                                            <label class="match-field"><span>總嘗試次數</span><input type="number" inputmode="numeric" name="sets[0][players][0][receive_total]" class="form-control form-control-sm text-center" min="0" max="999" value="0" required></label>
                                        </fieldset>
                                        <fieldset>
                                            <legend>舉球</legend>
                                            <label class="match-field"><span>成功</span><input type="number" inputmode="numeric" name="sets[0][players][0][set_win]" class="form-control form-control-sm text-center" min="0" max="999" value="0"></label>
                                            <label class="match-field"><span>總嘗試次數</span><input type="number" inputmode="numeric" name="sets[0][players][0][set_total]" class="form-control form-control-sm text-center" min="0" max="999" value="0" required></label>
                                        </fieldset>
                                        <fieldset>
                                            <legend>攻擊</legend>
                                            <label class="match-field"><span>成功</span><input type="number" inputmode="numeric" name="sets[0][players][0][attack_win]" class="form-control form-control-sm text-center" min="0" max="999" value="0"></label>
                                            <label class="match-field"><span>總嘗試次數</span><input type="number" inputmode="numeric" name="sets[0][players][0][attack_total]" class="form-control form-control-sm text-center" min="0" max="999" value="0" required></label>
                                        </fieldset>
                                        <fieldset>
                                            <legend>攔網</legend>
                                            <label class="match-field"><span>成功</span><input type="number" inputmode="numeric" name="sets[0][players][0][block_win]" class="form-control form-control-sm text-center" min="0" max="999" value="0"></label>
                                            <label class="match-field"><span>總嘗試次數</span><input type="number" inputmode="numeric" name="sets[0][players][0][block_total]" class="form-control form-control-sm text-center" min="0" max="999" value="0" required></label>
                                        </fieldset>
                                        <fieldset>
                                            <legend>防守</legend>
                                            <label class="match-field"><span>成功</span><input type="number" inputmode="numeric" name="sets[0][players][0][def_win]" class="form-control form-control-sm text-center" min="0" max="999" value="0"></label>
                                            <label class="match-field"><span>總嘗試次數</span><input type="number" inputmode="numeric" name="sets[0][players][0][def_total]" class="form-control form-control-sm text-center" min="0" max="999" value="0" required></label>
                                        </fieldset>
                                    </div>
                                </div>
                            </div>

                            <!-- 該局專屬的「+ 新增球員」按鈕 -->
                            <button type="button" class="btn btn-outline-secondary btn-sm mt-2 add-player-btn">+ 新增球員</button>
                        </div>
                    </div>

                    <!-- 同隊球員姓名自動提示清單 -->
                    <datalist id="team-players-list">
                        @foreach($players as $p)
                            <option value="{{ $p->name }}">
                        @endforeach
                    </datalist>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                        <button type="button" id="add-set-btn" class="btn btn-outline-secondary">
                            + 新增下一局
                        </button>
                        <button type="submit" class="btn btn-primary px-4">
                            儲存整場比賽紀錄
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- 區塊二：歷史賽事卡片列表（一場一張卡片）     -->
        <!-- ========================================== -->
        <h4 class="fw-bold mb-3">歷史對戰紀錄（共 {{ $records->count() }} 場）</h4>

        @if($records->isEmpty())
            <div class="alert alert-secondary">目前尚無比賽紀錄，請從上方表單新增第一筆資料。</div>
        @else
            <div class="row g-3">
                @foreach($records as $record)
                    <div class="col-md-4">
                        <div class="card bg-dark text-white border-info h-100">
                            <div class="card-body text-center d-flex flex-column justify-content-between">
                                <div>
                                    <!-- 日期與標籤 -->
                                    <div class="d-flex justify-content-between align-items-center small text-secondary mb-2">
                                        <span>{{ $record->match_date }}</span>
                                        <div class="d-flex gap-1">
                                            @if($record->tournament)
                                                <span class="badge bg-secondary">{{ $record->tournament }}</span>
                                            @endif
                                            @if($record->category)
                                                <span class="badge bg-info text-dark">{{ $record->category }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="text-secondary small mt-2">對戰對手</div>
                                    <h4 class="fw-bold mb-3">{{ $record->opponent }}</h4>

                                    <!-- 勝局 : 敗局 -->
                                    <div class="display-5 fw-bold my-2">
                                        <span class="{{ $record->sets_won > $record->sets_lost ? 'text-success' : 'text-secondary' }}">
                                            {{ $record->sets_won }}
                                        </span>
                                        <span class="mx-2 fs-4 text-secondary">:</span>
                                        <span class="{{ $record->sets_lost > $record->sets_won ? 'text-danger' : 'text-secondary' }}">
                                            {{ $record->sets_lost }}
                                        </span>
                                    </div>

                                    <!-- 勝利 / 落敗徽章 -->
                                    <span class="badge {{ $record->sets_won > $record->sets_lost ? 'bg-success' : 'bg-danger' }} px-3 py-1 mb-3">
                                        {{ $record->sets_won > $record->sets_lost ? '勝利' : '落敗' }}
                                    </span>
                                </div>

                                <!-- 卡片底部總分與 BOX SCORE 按鈕 -->
                                <div class="d-flex justify-content-between align-items-center border-top border-secondary pt-2 small">
                                    <span>總得分 {{ $record->total_score_us }} - {{ $record->total_score_them }}</span>
                                    <button type="button" class="btn btn-sm btn-link text-info text-decoration-none p-0 fw-bold"
                                            data-bs-toggle="modal" data-bs-target="#boxScoreModal-{{ $record->id }}">
                                        查看逐局統計
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 單場多局詳情 -->
                    <div class="modal fade" id="boxScoreModal-{{ $record->id }}" tabindex="-1" aria-hidden="true"
                        aria-labelledby="box-score-title-{{ $record->id }}">
                        <div class="modal-dialog modal-xl modal-dialog-scrollable">
                            <div class="modal-content bg-dark text-white border-info">
                                <div class="modal-header border-secondary">
                                    <div>
                                        <h5 class="modal-title fw-bold mb-0" id="box-score-title-{{ $record->id }}">
                                            {{ $record->match_date }} vs {{ $record->opponent }}（局數 {{ $record->sets_won }} : {{ $record->sets_lost }}）
                                        </h5>
                                        <small class="text-secondary">
                                            {{ $record->tournament }} {{ $record->category ? '｜' . $record->category : '' }}
                                        </small>
                                    </div>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="關閉"></button>
                                </div>
                                <div class="modal-body">
                                    @foreach($record->sets_data as $index => $set)
                                        <div class="mb-4">
                                            <h6 class="text-info fw-bold border-bottom border-secondary pb-2 mb-2">
                                                第 {{ $index + 1 }} 局（比分 {{ $set['score_us'] }} : {{ $set['score_them'] }}）
                                            </h6>
                                            @if(empty($set['players']))
                                                <p class="text-secondary small">本局未記錄個人球員數據</p>
                                            @else
                                                <p class="small text-secondary mb-2">
                                                    數據格式：成功 / 總嘗試次數
                                                </p>
                                                <div class="table-responsive">
                                                    <table class="table table-dark table-sm table-bordered table-hover text-center align-middle mb-0">
                                                        <thead>
                                                            <tr class="text-secondary small">
                                                                <th style="width: 65px;">背號</th>
                                                                <th>球員姓名</th>
                                                                <th>發球</th>
                                                                <th>接發</th>
                                                                <th>舉球</th>
                                                                <th>攻擊</th>
                                                                <th>攔網</th>
                                                                <th>防守</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($set['players'] as $player)
                                                                <tr>
                                                                    <td class="text-info fw-bold">{{ $player['number'] ?? '-' }}</td>
                                                                    <td class="fw-bold">{{ $player['name'] }}</td>
                                                                    @foreach (['serve', 'receive', 'set', 'attack', 'block', 'def'] as $metric)
                                                                        <td>
                                                                            {{ $player[$metric . '_win'] ?? 0 }} / {{ $player[$metric . '_total'] ?? 0 }}
                                                                        </td>
                                                                    @endforeach
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                                <div class="modal-footer border-secondary">
                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">關閉</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </div>

    <!-- ========================================== -->
    <!-- 原生 JS：動態新增/刪除局數與球員列           -->
    <!-- ========================================== -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const setsContainer = document.getElementById('sets-container');
        const addSetBtn = document.getElementById('add-set-btn');

        const statSelector = 'input[name$="_win]"], input[name$="_total]"]';

        function validateAttempts(fieldset) {
            const success = fieldset.querySelector('input[name$="_win]"]');
            const total = fieldset.querySelector('input[name$="_total]"]');
            total.setCustomValidity(
                total.value !== '' && Number(total.value) < Number(success.value)
                    ? '總嘗試次數不能少於成功次數。'
                    : ''
            );
        }

        setsContainer.addEventListener('input', (event) => {
            if (event.target.matches(statSelector)) validateAttempts(event.target.closest('fieldset'));
        });

        // 重新整理所有局數的標題與 input name 索引（刪除中間局數時防錯亂）
        function reindexSets() {
            const setBlocks = setsContainer.querySelectorAll('.set-block');
            setBlocks.forEach((block, setIdx) => {
                block.dataset.setIndex = setIdx;
                block.querySelector('.set-title').textContent = `第 ${setIdx + 1} 局數據`;

                // 第 1 局隱藏移除按鈕，第 2 局起顯示
                const removeSetBtn = block.querySelector('.remove-set-btn');
                if (setIdx === 0) {
                    removeSetBtn.classList.add('d-none');
                } else {
                    removeSetBtn.classList.remove('d-none');
                }

                // 更新比分 input name
                block.querySelectorAll('input[name*="[score_"]').forEach(input => {
                    input.name = input.name.replace(/sets\[\d+\]/, `sets[${setIdx}]`);
                });

                // 更新該局內所有球員列 input name
                const playerRows = block.querySelectorAll('.player-row');
                playerRows.forEach((row, playerIdx) => {
                    row.querySelectorAll('input').forEach(input => {
                        input.name = input.name.replace(
                            /sets\[\d+\]\[players\]\[\d+\]/,
                            `sets[${setIdx}][players][${playerIdx}]`
                        );
                    });
                });
            });
        }

        // 1. 點擊「+ 新增下一局」
        addSetBtn.addEventListener('click', function () {
            const currentSetCount = setsContainer.querySelectorAll('.set-block').length;
            if (currentSetCount >= 5) {
                alert('最多支援 5 局制比賽');
                return;
            }

            const firstBlock = setsContainer.querySelector('.set-block');
            const newBlock = firstBlock.cloneNode(true);

            // 重置該局球員列為乾淨的 1 列
            const playersContainer = newBlock.querySelector('.players-container');
            const firstPlayerRow = playersContainer.querySelector('.player-row').cloneNode(true);
            firstPlayerRow.querySelectorAll('input').forEach(input => {
                input.value = input.defaultValue;
                input.setCustomValidity('');
            });
            playersContainer.innerHTML = '';
            playersContainer.appendChild(firstPlayerRow);

            // 重置比分
            newBlock.querySelectorAll('input[name*="[score_"]').forEach(input => {
                input.value = 0;
            });

            setsContainer.appendChild(newBlock);
            reindexSets();
        });

        // 2. 事件委派：處理「移除此局」、「+ 新增球員」、「移除球員」
        setsContainer.addEventListener('click', function (e) {
            // 移除此局
            if (e.target.classList.contains('remove-set-btn')) {
                e.target.closest('.set-block').remove();
                reindexSets();
            }

            // 新增球員
            if (e.target.classList.contains('add-player-btn')) {
                const setBlock = e.target.closest('.set-block');
                const playersContainer = setBlock.querySelector('.players-container');
                const newRow = playersContainer.querySelector('.player-row').cloneNode(true);

                newRow.querySelectorAll('input').forEach(input => {
                    input.value = input.defaultValue;
                    input.setCustomValidity('');
                });

                playersContainer.appendChild(newRow);
                reindexSets();
            }

            // 刪除此球員
            if (e.target.classList.contains('remove-player-btn')) {
                const setBlock = e.target.closest('.set-block');
                const playersContainer = setBlock.querySelector('.players-container');
                if (playersContainer.querySelectorAll('.player-row').length > 1) {
                    e.target.closest('.player-row').remove();
                    reindexSets();
                } else {
                    alert('每局至少需保留一列球員欄位（若不記錄球員可直接留空不填姓名）');
                }
            }
        });
    });
    </script>
@endsection