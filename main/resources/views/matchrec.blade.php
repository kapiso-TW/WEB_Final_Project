@extends('layouts.app')
@push('styles')
    @vite(['resources/css/matchrec.css'])
    @vite(['resources/css/variables.css'])
@endpush

@section('content')
<div class="container-fluid py-4 px-4">

    <!-- 頁面標題 -->
    <div class="d-flex align-items-center mb-4">
        <i class="bi bi-flag-fill text-info fs-3 me-2"></i>
        <h2 class="fw-bold mb-0">比賽紀錄系統</h2>
    </div>

    <!-- 成功與錯誤提示訊息 -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- ========================================== -->
    <!-- 區塊一：輸入整場比賽數據（支援多局＋多人） -->
    <!-- ========================================== -->
    <div class="card bg-dark text-white border-secondary mb-5">
        <div class="card-header border-secondary fw-bold">
            新增比賽紀錄
        </div>
        <div class="card-body">
            <form action="{{ route('matchrec.store') }}" method="POST">
                @csrf

                <!-- 比賽基本資訊 -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label">比賽日期 <span class="text-danger">*</span></label>
                        <input type="date" name="match_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">盃賽名稱</label> <span class="text-danger">*</span>
                        <input type="text" name="tournament" class="form-control" placeholder="例如：系際盃" required maxlength="255">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">組別</label> <span class="text-danger">*</span>
                        <input type="text" name="category" class="form-control" placeholder="例如：男排" required maxlength="255">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">對戰對手 <span class="text-danger">*</span></label>
                        <input type="text" name="opponent" class="form-control" required maxlength="255">
                    </div>
                </div>
                <!-- 動態局數容器（預設顯示第 1 局） -->
                <div id="sets-container">
                    <div class="set-block border border-secondary rounded p-3 mb-3" data-set-index="0">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom border-secondary">
                            <div class="d-flex align-items-center gap-2">
                                <h5 class="mb-0 fw-bold text-info set-title">第 1 局數據</h5>
                                <button type="button" class="btn btn-outline-danger btn-sm remove-set-btn d-none">移除此局</button>
                            </div>
                            <div class="d-flex gap-2 align-items-center mt-2 mt-md-0">
                                <span>我方得分：</span>
                                <input type="number" name="sets[0][score_us]" class="form-control form-control-sm" style="width: 75px;" min="0" value="0" required maxlength="255">
                                <span class="ms-2">對方得分：</span>
                                <input type="number" name="sets[0][score_them]" class="form-control form-control-sm" style="width: 75px;" min="0" value="0" required maxlength="255">
                            </div>
                        </div>
                        <div>
                            數據為成功/總嘗試次數
                        </div>

                        <!-- 欄位標題列（與下方輸入框使用完全相同的欄寬比例） -->
                        <div class="row g-2 text-secondary small mb-2 pb-1 border-bottom border-secondary text-center align-items-center d-none d-md-flex">
                            <div class="col">球員資料</div>
                            <div class="col">發球</div>
                            <div class="col">接發</div>
                            <div class="col">舉球</div>
                            <div class="col">攻擊</div>
                            <div class="col">攔網</div>
                            <div class="col">防守</div>
                            <div class="col-auto" style="width: 42px;">操作</div>
                        </div>

                        <!-- 該局的球員列表容器 -->
                        <div class="players-container">
                            <!-- 單一球員區塊（佔兩行，底部有橫線隔開下一位球員） -->
                            <div class="player-row row g-2 align-items-center border-bottom border-secondary pb-3 mb-3">

                                <!-- 中間 6 項數據：每位球員分上下兩行 -->
                                <div class="col">
                                    <!-- 第一行：得分 / 到位 -->
                                    <div class="row g-2 mb-1">
                                        <div class="col"><input type="text" name="sets[0][players][0][name]" list="team-players-list" class="form-control form-control-sm" placeholder="球員姓名" required maxlength="255"></div>
                                        <div class="col"><input type="number" name="sets[0][players][0][serve_win]" class="form-control form-control-sm text-center" placeholder="發球得" title="發球得分" min="0" max="999" value="0"></div>
                                        <div class="col"><input type="number" name="sets[0][players][0][receive_win]" class="form-control form-control-sm text-center" placeholder="接發到" title="接發到位" min="0" max="999" value="0"></div>
                                        <div class="col"><input type="number" name="sets[0][players][0][set_win]" class="form-control form-control-sm text-center" placeholder="舉球到" title="舉球到位" min="0" max="999" value="0"></div>
                                        <div class="col"><input type="number" name="sets[0][players][0][attack_win]" class="form-control form-control-sm text-center" placeholder="攻擊得" title="攻擊得分" min="0" max="999" value="0"></div>
                                        <div class="col"><input type="number" name="sets[0][players][0][block_win]" class="form-control form-control-sm text-center" placeholder="攔網得" title="攔網得分" min="0" max="999" value="0"></div>
                                        <div class="col"><input type="number" name="sets[0][players][0][def_win]" class="form-control form-control-sm text-center" placeholder="防守起" title="防守起球" min="0" max="999" value="0"></div>
                                    </div>
                                    <!-- 第二行：失誤 -->
                                    <div class="row g-2">
                                        <!-- 把第二行的背號改成這樣 -->
                                        <div class="col"><input type="number" name="sets[0][players][0][number]" class="form-control form-control-sm" placeholder="背號" required min="0" max="999"></div>
                                        <div class="col"><input type="number" name="sets[0][players][0][serve_err]" class="form-control form-control-sm text-center border-danger-subtle" placeholder="發球失" title="發球失誤" min="0" max="999" value="0"></div>
                                        <div class="col"><input type="number" name="sets[0][players][0][receive_err]" class="form-control form-control-sm text-center border-danger-subtle" placeholder="接發失" title="接發失誤" min="0" max="999" value="0"></div>
                                        <div class="col"><input type="number" name="sets[0][players][0][set_err]" class="form-control form-control-sm text-center border-danger-subtle" placeholder="舉球失" title="舉球失誤" min="0" max="999" value="0"></div>
                                        <div class="col"><input type="number" name="sets[0][players][0][attack_err]" class="form-control form-control-sm text-center border-danger-subtle" placeholder="攻擊失" title="攻擊失誤" min="0" max="999" value="0"></div>
                                        <div class="col"><input type="number" name="sets[0][players][0][block_err]" class="form-control form-control-sm text-center border-danger-subtle" placeholder="攔網失" title="攔網失誤" min="0" max="999" value="0"></div>
                                        <div class="col"><input type="number" name="sets[0][players][0][def_err]" class="form-control form-control-sm text-center border-danger-subtle" placeholder="防守失" title="防守失誤" min="0" max="999" value="0"></div>
                                    </div>
                                </div>

                                <!-- 右側：操作刪除按鈕（寬度固定 42px 與標題欄對齊） -->
                                <div class="col-auto text-center" style="width: 42px;">
                                    <button type="button" class="btn btn-outline-danger btn-sm remove-player-btn" title="刪除此球員">✕</button>
                                </div>
                            </div>
                        </div>

                        <!-- 該局專屬的「+ 新增球員」按鈕 -->
                        <button type="button" class="btn btn-outline-light btn-sm mt-2 add-player-btn">+ 新增球員</button>
                    </div>
                </div>

                <!-- 同隊球員姓名自動提示清單 -->
                <datalist id="team-players-list">
                    @foreach($players as $p)
                        <option value="{{ $p->name }}">
                    @endforeach
                </datalist>

                <div class="d-flex justify-content-between align-items-center mt-3">
                    <button type="button" id="add-set-btn" class="btn btn-outline-info">
                        + 新增下一局（第 2 / 3 局）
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
                                    BOX SCORE →
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 單場多局詳情 Modal（完整顯示背號與 6 大項成功/失誤） -->
                <div class="modal fade" id="boxScoreModal-{{ $record->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-scrollable">
                        <div class="modal-content bg-dark text-white border-info">
                            <div class="modal-header border-secondary">
                                <div>
                                    <h5 class="modal-title fw-bold mb-0">
                                        {{ $record->match_date }} vs {{ $record->opponent }}（局數 {{ $record->sets_won }} : {{ $record->sets_lost }}）
                                    </h5>
                                    <small class="text-secondary">
                                        {{ $record->tournament }} {{ $record->category ? '｜' . $record->category : '' }} ｜ 數據格式：成功 / <span class="text-danger">失誤</span>
                                    </small>
                                </div>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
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
                                                                <td>{{ $player['serve_win'] ?? 0 }} / <span class="text-danger">{{ $player['serve_err'] ?? 0 }}</span></td>
                                                                <td>{{ $player['receive_win'] ?? 0 }} / <span class="text-danger">{{ $player['receive_err'] ?? 0 }}</span></td>
                                                                <td>{{ $player['set_win'] ?? 0 }} / <span class="text-danger">{{ $player['set_err'] ?? 0 }}</span></td>
                                                                <td>{{ $player['attack_win'] ?? 0 }} / <span class="text-danger">{{ $player['attack_err'] ?? 0 }}</span></td>
                                                                <td>{{ $player['block_win'] ?? 0 }} / <span class="text-danger">{{ $player['block_err'] ?? 0 }}</span></td>
                                                                <td>{{ $player['def_win'] ?? 0 }} / <span class="text-danger">{{ $player['def_err'] ?? 0 }}</span></td>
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
            input.value = (input.type === 'number') ? 0 : '';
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

    // 2. 事件委派：處理「移除此局」、「+ 新增球員」、「✕ 刪除此球員」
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
                input.value = (input.type === 'number') ? 0 : '';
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