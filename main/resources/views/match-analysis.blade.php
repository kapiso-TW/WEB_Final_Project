
@extends('layouts.app')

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

            <div class="alert alert-success">
                已使用快取分析結果，沒有消耗 Gemini API。
            </div>

            <div class="ai-analysis">
                {!! $analysis !!}
            </div>

        @else

            <div class="alert alert-warning">
                @if ($hasAnalysis)
                    比賽資料已經變更，原本的 AI 分析已過期。
                @else
                    目前尚未建立 AI 分析。
                @endif

                請由教練手動重新分析。
            </div>

            <form
                action="{{ route('match.analysis.regenerate', $match->id) }}"
                method="POST"
            >
                @csrf

                <button type="submit" class="btn btn-primary">
                    重新進行 AI 分析
                </button>
            </form>

        @endif

    </div>

    <a href="{{ route('matchrec') }}"
       class="btn btn-secondary mt-3">
        返回比賽紀錄
    </a>

</div>

@endsection
