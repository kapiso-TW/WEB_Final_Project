<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('personalinfo');
    }
    return view('login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    // 自動去資料庫比對 email 與加密後的 password
    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();
        return redirect()->intended(route('personalinfo'));
    }

    return back()->withErrors([
        'email' => '帳號或密碼錯誤，請重新輸入。',
    ])->onlyInput('email');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
})->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/personalinfo', function () {
        $user = Auth::user();
        return view('personalinfo', compact('user'));
    })->name('personalinfo');

    Route::post('/personalinfo/update', function (Request $request) {
        $user = Auth::user();
        $user->update([
            'name'          => $request->input('name'),
            'height'        => $request->input('height'),
            'weight'        => $request->input('weight'),
            'team'          => $request->input('team'),
            'category'      => $request->input('category'),
            'status'        => $request->input('status'),
            'jersey_number' => $request->input('jersey_number'),
            'main_position' => $request->input('main_position'),
        ]);
        return redirect()->route('personalinfo')->with('success', '個人資料已更新');
    })->name('personalinfo.update');


    Route::get('/matchrec', function () {
        return view('matchrec');
    })->name('matchrec');

    Route::get('/tacticalboard', function () {
        return view('tacticalboard');
    })->name('tacticalboard');
});