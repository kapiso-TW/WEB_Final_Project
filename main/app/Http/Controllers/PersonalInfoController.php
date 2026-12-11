<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PersonalInfoController extends Controller
{
    // 顯示個人資料
    public function show()
    {
        $user = Auth::user();

        return view('personalinfo', compact('user'));
    }

    // 更新個人資料
    public function update(Request $request)
    {
        $validated = $request->validate(
            [
                'name' => ['required', 'string', 'max:255'],
                'nickname' => ['nullable', 'string', 'max:255'],
                'height' => ['nullable', 'numeric', 'between:0,250'],
                'team' => ['nullable', 'string', 'max:255'],
                'group' => ['nullable', Rule::in([ '男排', '女排', '混排',]),],
                'status' => ['nullable', Rule::in([ '現役', '退隊', '畢業',]),],
                'number' => ['nullable', 'integer', 'between:0,999'],
                'main_position' => ['nullable', Rule::in([ 'OH(主攻)', 'OP(舉對)', 'MB(攔中)', 'S(舉球)', 'L(自由)',]),],
            ],
            [
                'name.required' => '請輸入姓名',
                'height.numeric' => '身高必須是數字',
                'height.between' => '身高必須介於 0 到 250 cm',
                'number.integer' => '背號必須是整數',
                'number.between' => '背號必須介於 0 到 999',
                'group.in' => '請選擇有效的組別',
                'status.in' => '請選擇有效的狀態',b
                'main_position.in' => '請選擇有效的位置',
            ]
        );

        $user = Auth::user();
        $user->update($validated);

        return redirect()
            ->route('personalinfo')
            ->with('success', '個人資料已更新');
    }
}