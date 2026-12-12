@extends('layouts.app')
@push('styles')
    @vite(['resources/css/match-analysis.css'])
@endpush
@section('content')

    <div class="container">

        <h2>AI 比賽分析</h2>
        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <div class="card p-3 mb-4">
            <h4>比賽資訊</h4>

            <p>比賽日期：{{ $match->match_date }}</p>
            <p>賽事：{{ $match->tournament }}</p>
            <p>對手：{{ $match->opponent }}</p>
            <p>
                比賽結果：
                {{ $match->sets_won }} :
                {{ $match->sets_lost }}
            </p>
        </div>

        <div class="card p-4">

            <h4>Gemini AI 分析結果</h4>

            @if ($isValid)

                @if (session('useAPI'))

                    <div class="alert alert-success">
                        已使用 Gemini API 進行分析。
                    </div>

                @else

                    <div class="alert alert-success">
                        已使用快取分析結果，沒有消耗 Gemini API。
                    </div>

                @endif

                <div class="ai-analysis">
                    {!! $analysis !!}
                </div>

            @else

                <div class="alert alert-warning">
                    目前尚未建立 AI 分析。 請手動重新分析。
                </div>
                <form id="ai-analysis-form" action="{{ route('match.analysis.regenerate', $match->id) }}" method="POST">
                    @csrf
                    <button id="ai-analysis-button" type="submit" class="btn btn-primary">
                        <i class="bi bi-robot"></i>
                        重新進行 AI 分析
                    </button>
                </form>

            @endif

        </div>

        <a href="{{ route('matchrec') }}" class="btn btn-secondary mt-3">
            返回比賽紀錄
        </a>

        <div id="ai-loading-overlay">
            <div class="ai-loading-content">
                <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                </div>

                <h4 class="mt-4">AI 正在分析中</h4>

                <p class="text-muted">
                    Gemini 正在分析比賽資料，請稍候……
                </p>

                <small class="text-muted">
                    請勿關閉或重新整理頁面
                </small>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('ai-analysis-form');
            const overlay = document.getElementById('ai-loading-overlay');
            const button = document.getElementById('ai-analysis-button');

            if (!form) return;

            form.addEventListener('submit', function () {
                overlay.style.display = 'flex';

                button.disabled = true;
                button.innerHTML = `
                                <span class="spinner-border spinner-border-sm me-2"></span>
                                分析中...
                            `;
            });
        });
    </script>

@endsection