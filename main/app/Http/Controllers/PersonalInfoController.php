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
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'nickname'      => ['nullable', 'string', 'max:255'],
            'height'        => ['nullable', 'numeric', 'between:0,250'],
            'team'          => ['nullable', 'string', 'max:255'],
            'group'         => ['nullable', 'string', 'max:255'],
            'status'        => ['nullable', 'string', 'max:255'],
            'number'        => ['nullable', 'integer', 'between:0,999'],    
            'main_position' => ['nullable', Rule::in(['OH(主攻)','OP(舉對)','MB(攔中)','S(舉球)','L(自由)',]),],
        ]);

        $user = Auth::user();

        $user->update($validated);

        return redirect()
            ->route('personalinfo')
            ->with('success', '個人資料已更新');
    }
}