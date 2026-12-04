@extends('layouts.app')
@push('styles')
    @vite(['resources/css/matchrec.scss'])
@endpush

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <h2>比賽紀錄</h2>
    <div class="card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0">歷史賽程</h4>
            <button type="button" class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#addMatchModal">
                輸入比賽數據
            </button>
        </div>
        @if ($records->count() > 0)
            <div class="table-responsive">
                <table class="table table-dark table-bordered align-middle mb-0">
                    <thead>
                        <tr>
                            <th>我方隊伍</th>
                            <th>敵方隊伍</th>
                            <th>局數</th>
                            <th>比分 (我方 : 敵對)</th>
                            <th>球員個人數據 (接發 / 攻擊 / 防守 得失分)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($records as $rec)
                            @php
                                $players = json_decode($rec->players_stats ?? '[]', true);
                            @endphp
                            <tr>
                                <td>{{ $rec->team }}</td>
                                <td>{{ $rec->opponent_name }}</td>
                                <td>第 {{ $rec->sets_count }} 局</td>
                                <td>{{ $rec->our_score }} : {{ $rec->opponent_score }}</td>
                                <td>
                                    @if (count($players) > 0)
                                        <ul class="mb-0 ps-3 small">
                                            @foreach ($players as $p)
                                                <li>
                                                    <strong>{{ $p['name'] }}</strong>：
                                                    接發 (+{{ $p['serve_win'] ?? 0 }} / -{{ $p['serve_lose'] ?? 0 }})、
                                                    攻擊 (+{{ $p['attack_win'] ?? 0 }} / -{{ $p['attack_lose'] ?? 0 }})、
                                                    防守 (+{{ $p['defense_win'] ?? 0 }} / -{{ $p['defense_lose'] ?? 0 }})
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <span class="text-muted small">無球員數據</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted mb-0">目前尚無比賽紀錄。</p>
        @endif
    </div>

    {{-- 跳出視窗：輸入比賽數據 --}}
    <div class="modal fade" id="addMatchModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content bg-dark text-white border-info">
                <form method="POST" action="{{ route('matchrec.store') }}">
                    @csrf
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-info">輸入比賽數據</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        {{-- 上半部：雙方隊伍、局數與比分 --}}
                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label class="form-label">我方隊伍名稱 *</label>
                                <input type="text" name="team" class="form-control bg-dark text-white border-secondary"
                                       value="{{ Auth::user()->team ?? '東海資工' }}" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">敵對隊伍名稱 *</label>
                                <input type="text" name="opponent_name" class="form-control bg-dark text-white border-secondary" required>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">局數 *</label>
                                <select name="sets_count" class="form-select bg-dark text-white border-secondary">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <option value="{{ $i }}">第 {{ $i }} 局</option>
                                    @endfor
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">我方比分 *</label>
                                <input type="number" name="our_score" class="form-control bg-dark text-white border-secondary" value="0" min="0" required>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">敵對比分 *</label>
                                <input type="number" name="opponent_score" class="form-control bg-dark text-white border-secondary" value="0" min="0" required>
                            </div>
                        </div>

                        {{-- 下半部：球員數據表格（姓名 + 六個得失分欄位） --}}
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="text-info mb-0">球員個人數據</h6>
                            <button type="button" class="btn btn-sm btn-success" id="addPlayerRowBtn">+ 新增球員</button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-dark table-bordered align-middle text-center mb-0">
                                <thead>
                                    <tr>
                                        <th>球員姓名</th>
                                        <th>接發得分</th>
                                        <th>接發失分</th>
                                        <th>攻擊得分</th>
                                        <th>攻擊失分</th>
                                        <th>防守得分</th>
                                        <th>防守失分</th>
                                        <th>操作</th>
                                    </tr>
                                </thead>
                                <tbody id="playersTableBody">
                                    {{-- 預設第一列球員 --}}
                                    <tr>
                                        <td><input type="text" name="players[0][name]" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="輸入姓名"></td>
                                        <td><input type="number" name="players[0][serve_win]" class="form-control form-control-sm bg-dark text-white border-secondary" value="0" min="0"></td>
                                        <td><input type="number" name="players[0][serve_lose]" class="form-control form-control-sm bg-dark text-white border-secondary" value="0" min="0"></td>
                                        <td><input type="number" name="players[0][attack_win]" class="form-control form-control-sm bg-dark text-white border-secondary" value="0" min="0"></td>
                                        <td><input type="number" name="players[0][attack_lose]" class="form-control form-control-sm bg-dark text-white border-secondary" value="0" min="0"></td>
                                        <td><input type="number" name="players[0][defense_win]" class="form-control form-control-sm bg-dark text-white border-secondary" value="0" min="0"></td>
                                        <td><input type="number" name="players[0][defense_lose]" class="form-control form-control-sm bg-dark text-white border-secondary" value="0" min="0"></td>
                                        <td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn">刪除</button></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                        <button type="submit" class="btn btn-primary">儲存紀錄</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- 動態新增/刪除球員列的小腳本 --}}
    <script>
        let playerIndex = 1;
        document.getElementById('addPlayerRowBtn').addEventListener('click', function () {
            const tbody = document.getElementById('playersTableBody');
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><input type="text" name="players[${playerIndex}][name]" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="輸入姓名"></td>
                <td><input type="number" name="players[${playerIndex}][serve_win]" class="form-control form-control-sm bg-dark text-white border-secondary" value="0" min="0"></td>
                <td><input type="number" name="players[${playerIndex}][serve_lose]" class="form-control form-control-sm bg-dark text-white border-secondary" value="0" min="0"></td>
                <td><input type="number" name="players[${playerIndex}][attack_win]" class="form-control form-control-sm bg-dark text-white border-secondary" value="0" min="0"></td>
                <td><input type="number" name="players[${playerIndex}][attack_lose]" class="form-control form-control-sm bg-dark text-white border-secondary" value="0" min="0"></td>
                <td><input type="number" name="players[${playerIndex}][defense_win]" class="form-control form-control-sm bg-dark text-white border-secondary" value="0" min="0"></td>
                <td><input type="number" name="players[${playerIndex}][defense_lose]" class="form-control form-control-sm bg-dark text-white border-secondary" value="0" min="0"></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger remove-row-btn">刪除</button></td>
            `;
            tbody.appendChild(tr);
            playerIndex++;
        });

        document.getElementById('playersTableBody').addEventListener('click', function (e) {
            if (e.target.classList.contains('remove-row-btn')) {
                e.target.closest('tr').remove();
            }
        });
    </script>
@endsection