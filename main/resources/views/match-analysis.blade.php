
@extends('layouts.app')

@section('content')

<div class="container">

    <h2>AI 比賽分析</h2>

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

        <div style="white-space: pre-wrap;">{{ $analysis }}</div>
    </div>

    <a href="{{ route('matchrec') }}"
       class="btn btn-secondary mt-3">
        返回比賽紀錄
    </a>

</div>

@endsection
