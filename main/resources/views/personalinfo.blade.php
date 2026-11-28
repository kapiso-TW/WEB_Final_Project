@extends('layouts.app')
@push('styles')
    @vite(['resources/css/personalinfo.css'])
@endpush

{{-- view content --}}
@section('content')
    <h2>個人資料</h2>
    <div class="card p-3">
        <h3>{{ $user->name }}</h3>
        <div>
            <span>{{ $user->team ?? '未設定隊伍' }}</span>
            <span>{{ $user->category ?? '未分類' }}</span>
            <span>{{ $user->status ?? '現役' }}</span>
            <span>#{{ $user->jersey_number ?? '00' }}</span>
        </div>

        <div class="row mt-3">
            <div class="col">
                <small>身高 (cm)</small>
                <div>{{ $user->height ?? '未設定' }}</div>
            </div>
            <div class="col">
                <small>體重 (kg)</small>
                <div>{{ $user->weight ?? '未設定' }}</div>
            </div>
        </div>
        <form method="POST" action="/personalinfo">
            @csrf
            
        </form>
    </div>
@endsection