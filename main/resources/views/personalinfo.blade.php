@extends('layouts.app')
@push('styles')
    @vite(['resources/css/personalinfo.css'])
    @vite(['resources/css/variables.css'])
@endpush

{{-- view content --}}
@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="personal-info-page">
        <h2>個人資料</h2>
        <div class="card profile-card p-3">
            <h3>{{ $user->name }}</h3>
            <div class="profile-card__meta">
                <span>{{ $user->team ?? '未設定隊伍' }}</span>
                <span>{{ $user->group ?? '未分類' }}</span>
                <span>{{ $user->status ?? '現役球員' }}</span>
                <span>#{{ $user->number ?? '0' }}</span>
            </div>
            <div class="row profile-card__stats">
                <div class="col">
                    <small>身高 (cm)</small>
                    <div class="stat-value">{{ $user->height ?? '未設定' }}</div>
                </div>
            </div>
            <button type="button" class="btn btn-outline-info w-100 mt-3" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                編輯個人資料
            </button>
        </div>
    </div>
    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content bg-dark text-white border-info">
                <form method="POST" action="{{ route('personalinfo.update') }}">
                    @csrf
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-info">編輯個人資料</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <h6 class="text-info mb-3">基本資訊</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-12">
                                <label class="form-label">姓名</label>
                                <input type="text" name="name" maxlength="250" class="form-control bg-dark text-white border-secondary" value="{{ $user->name }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">暱稱</label>
                                <input type="text" name="nickname" maxlength="250" class="form-control bg-dark text-white border-secondary" value="{{ $user->nickname }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">身高 (cm)</label>
                                <input type="number" step="0.01" name="height" min="0" max="250" class="form-control bg-dark text-white border-secondary" value="{{ $user->height }}">
                            </div>
                        </div>
                        <h6 class="text-info mb-3">球隊資訊</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label class="form-label">隊伍名稱</label>
                                <input type="text" name="team" maxlength="250" class="form-control bg-dark text-white border-secondary" value="{{ $user->team }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">分類</label>
                                <select name="group" class="form-select bg-dark text-white border-secondary">
                                    <option value="男排" {{ $user->group == '男排' ? 'selected' : '' }}>男排</option>
                                    <option value="女排" {{ $user->group == '女排' ? 'selected' : '' }}>女排</option>
                                    <option value="混排" {{ $user->group == '混排' ? 'selected' : '' }}>混排</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">狀態</label>
                                <select name="status" class="form-select bg-dark text-white border-secondary">
                                    <option value="現役" {{ $user->status == '現役' ? 'selected' : '' }}>現役</option>
                                    <option value="退隊" {{ $user->status == '退隊' ? 'selected' : '' }}>退隊</option>
                                    <option value="畢業" {{ $user->status == '畢業' ? 'selected' : '' }}>畢業</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">背號</label>
                                <input type="number" name="number" min="0" max="999" class="form-control bg-dark text-white border-secondary" value="{{ $user->number }}">
                            </div>
                        </div>
                        <h6 class="text-info mb-3">場上定位</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">主要位置</label>
                                <select name="main_position" class="form-select bg-dark text-white border-secondary">
                                    <option value="OH(主攻)" {{ $user->main_position == 'OH(主攻)' ? 'selected' : '' }}>OH(主攻)</option>
                                    <option value="OP(舉對)" {{ $user->main_position == 'OP(舉對)' ? 'selected' : '' }}>OP(舉對)</option>
                                    <option value="MB(攔中)" {{ $user->main_position == 'MB(攔中)' ? 'selected' : '' }}>MB(攔中)</option>
                                    <option value="S(舉球)" {{ $user->main_position == 'S(舉球)' ? 'selected' : '' }}>S(舉球)</option>
                                    <option value="L(自由)" {{ $user->main_position == 'L(自由)' ? 'selected' : '' }}>L(自由)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                        <button type="submit" class="btn btn-primary">儲存變更</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection