<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TacticalBoardController extends Controller
{
    public function show()
    {
        $tactics = DB::table('tactics')
            ->orderByDesc('id')
            ->get()
            ->map(function ($t) {
                // data 欄位存的是 JSON 字串，轉回陣列給畫面使用
                $t->data          = json_decode($t->data, true);
                $t->updated_label = Carbon::parse($t->updated_at)->format('Y-m-d H:i');
                return $t;
            });

        return view('tacticalboard', compact('tactics'));
    }

    // 有帶 tactic_id 就更新，沒帶就新增
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tactic_id'   => ['nullable', 'integer'],
            'tactic_name' => ['required', 'string', 'max:100'],
            'tactic_data' => ['required', 'json'],
        ], [
            'tactic_name.required' => '請輸入戰術名稱',
            'tactic_name.max'      => '戰術名稱最多 100 個字',
            'tactic_data.required' => '戰術資料不完整，請重新整理頁面後再儲存',
            'tactic_data.json'     => '戰術資料格式不正確，請重新整理頁面後再儲存',
        ]);

        $data = json_decode($validated['tactic_data'], true);

        // 檢查畫布資料格式，避免存入不合理的內容
        if (
            !is_array($data)
            || !is_array($data['players'] ?? null)
            || !is_array($data['lines'] ?? null)
            || count($data['players']) > 30
            || count($data['lines']) > 100
        ) {
            return back()
                ->withErrors(['tactic_data' => '戰術資料格式不正確'])
                ->withInput();
        }

        $row = [
            'name'       => $validated['tactic_name'],
            'data'       => json_encode($data, JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ];

        if (!empty($validated['tactic_id'])) {
            $id = $validated['tactic_id'];
            DB::table('tactics')->where('id', $id)->update($row);
        } else {
            $id = DB::table('tactics')->insertGetId($row + [
                'user_id'    => Auth::id(),
                'created_at' => now(),
            ]);
        }

        return redirect()
            ->route('tacticalboard')
            ->with('success', '戰術已儲存')
            ->with('current_id', $id);
    }

    public function destroy($id)
    {
        DB::table('tactics')->where('id', $id)->delete();

        return redirect()
            ->route('tacticalboard')
            ->with('success', '戰術已刪除');
    }
}
