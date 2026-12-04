@extends('layouts.app')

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
                        <label class="form-label">盃賽名稱</label>
                        <input type="text" name="tournament" class="form-control" placeholder="例如：系際盃">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">賽制標籤</label>
                        <input type="text" name="round_tag" class="form-control" placeholder="例如：決賽、4強">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">組別</label>
                        <input type="text" name="category" class="form-control" placeholder="例如：男排 A隊">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">對戰對手 <span class="text-danger">*</span></label>
                        <input type="text" name="opponent" class="form-control" placeholder="例如：企管B" required>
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
                                <input type="number" name="sets[0][score_us]" class="form-control form-control-sm" style="width: 75px;" min="0" value="0" required>
                                <span class="ms-2">對方得分：</span>
                                <input type="number" name="sets[0][score_them]" class="form-control form-control-sm" style="width: 75px;" min="0" value="0" required>
                            </div>
                        </div>

                        <!-- 欄位標題列 -->
                        <div class="row g-2 text-secondary small mb-1 d-none d-md-flex text-center">
                            <div class="col-md-3 text-start">球員姓名</div>
                            <div class="col">發球得分</div>
                            <div class="col">發球失誤</div>
                            <div class="col">攻擊得分</div>
                            <div class="col">攻擊失誤</div>
                            <div class="col">攔網得分</div>
                            <div class="col">防守失誤</div>
                            <div class="col-auto" style="width: 38px;"></div>
                        </div>

                        <!-- 該局的球員列表容器 -->
                        <div class="players-container">
                            <div class="player-row row g-2 align-items-center mb-2">
                                <div class="col-md-3">
                                    <input type="text" name="sets[0][players][0][name]" list="team-players-list" class="form-control form-control-sm" placeholder="球員姓名（可選或自填）">
                                </div>
                                <div class="col">
                                    <input type="number" name="sets[0][players][0][serve_win]" class="form-control form-control-sm text-center" placeholder="發球得" min="0" value="0">
                                </div>
                                <div class="col">
                                    <input type="number" name="sets[0][players][0][serve_err]" class="form-control form-control-sm text-center" placeholder="發球失" min="0" value="0">
                                </div>
                                <div class="col">
                                    <input type="number" name="sets[0][players][0][attack_win]" class="form-control form-control-sm text-center" placeholder="攻擊得" min="0" value="0">
                                </div>
                                <div class="col">
                                    <input type="number" name="sets[0][players][0][attack_err]" class="form-control form-control-sm text-center" placeholder="攻擊失" min="0" value="0">
                                </div>
                                <div class="col">
                                    <input type="number" name="sets[0][players][0][block_win]" class="form-control form-control-sm text-center" placeholder="攔網得" min="0" value="0">
                                </div>
                                <div class="col">
                                    <input type="number" name="sets[0][players][0][def_err]" class="form-control form-control-sm text-center" placeholder="防守失" min="0" value="0">
                                </div>
                                <div class="col-auto">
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
                                        @if($record->round_tag)
                                            <span class="badge bg-warning text-dark">{{ $record->round_tag }}</span>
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

                <!-- 單場多局詳情 Modal -->
                <div class="modal fade" id="boxScoreModal-{{ $record->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-scrollable">
                        <div class="modal-content bg-dark text-white border-info">
                            <div class="modal-header border-secondary">
                                <h5 class="modal-title">
                                    {{ $record->match_date }} vs {{ $record->opponent }}（局數 {{ $record->sets_won }} : {{ $record->sets_lost }}）
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                @foreach($record->sets_data as $index => $set)
                                    <div class="mb-4">
                                        <h6 class="text-info fw-bold border-bottom border-secondary pb-1">
                                            第 {{ $index + 1 }} 局（比分 {{ $set['score_us'] }} : {{ $set['score_them'] }}）
                                        </h6>
                                        @if(empty($set['players']))
                                            <p class="text-secondary small">本局未記錄個人球員數據</p>
                                        @else
                                            <div class="table-responsive">
                                                <table class="table table-dark table-sm table-bordered text-center align-middle mb-0">
                                                    <thead>
                                                        <tr class="text-secondary">
                                                            <th>球員</th>
                                                            <th>發球得分</th>
                                                            <th>發球失誤</th>
                                                            <th>攻擊得分</th>
                                                            <th>攻擊失誤</th>
                                                            <th>攔網得分</th>
                                                            <th>防守失誤</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($set['players'] as $player)
                                                            <tr>
                                                                <td class="fw-bold">{{ $player['name'] }}</td>
                                                                <td>{{ $player['serve_win'] }}</td>
                                                                <td>{{ $player['serve_err'] }}</td>
                                                                <td>{{ $player['attack_win'] }}</td>
                                                                <td>{{ $player['attack_err'] }}</td>
                                                                <td>{{ $player['block_win'] }}</td>
                                                                <td>{{ $player['def_err'] }}</td>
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