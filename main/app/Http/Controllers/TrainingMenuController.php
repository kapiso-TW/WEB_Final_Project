<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TrainingMenuController extends Controller
{
    public function show(Request $request)
    {
        $date = $this->normalizeDate($request->query('date'));

        $items = DB::table('training_items')
            ->orderBy('id')
            ->get();

        $sessions = DB::table('training_sessions')
            ->join('training_items', 'training_items.id', '=', 'training_sessions.item_id')
            ->where('training_sessions.training_date', $date)
            ->orderBy('training_sessions.start_time')
            ->select(
                'training_sessions.id',
                'training_sessions.item_id',
                'training_items.name',
                'training_sessions.start_time',
                'training_sessions.end_time'
            )
            ->get()
            ->map(function ($s) {
                // TIME 欄位取出來是 H:i:s，畫面只需要 H:i
                $s->start_time = substr($s->start_time, 0, 5);
                $s->end_time   = substr($s->end_time, 0, 5);
                $s->minutes    = (strtotime($s->end_time) - strtotime($s->start_time)) / 60;
                return $s;
            });

        return view('trainingmenu', compact('items', 'sessions', 'date'));
    }

    // 新增訓練項目
    public function storeItem(Request $request)
    {
        $request->merge(['item_name' => trim((string) $request->input('item_name', ''))]);

        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:100', 'unique:training_items,name'],
        ], [
            'item_name.required' => '請輸入訓練項目',
            'item_name.unique'   => '已經有這個訓練項目了',
            'item_name.max'      => '訓練項目最多 100 個字',
        ]);

        DB::table('training_items')->insert([
            'user_id'    => Auth::id(),
            'name'       => $validated['item_name'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->backToMenu($request)->with('success', '訓練項目已儲存');
    }

    // 刪除訓練項目（已排進菜單的不能刪）
    public function destroyItem(Request $request, $id)
    {
        $used = DB::table('training_sessions')->where('item_id', $id)->exists();

        if ($used) {
            return $this->backToMenu($request)
                ->withErrors(['item_name' => '這個項目已經排進訓練菜單，請先刪除對應的時段']);
        }

        DB::table('training_items')->where('id', $id)->delete();

        return $this->backToMenu($request)->with('success', '訓練項目已刪除');
    }

    // 新增一個訓練時段
    public function store(Request $request)
    {
        $validated = $request->validate([
            'training_date' => ['required', 'date'],
            'item_id'       => ['required', 'integer', 'exists:training_items,id'],
            'start_time'    => ['required', 'date_format:H:i'],
            'end_time'      => ['required', 'date_format:H:i', 'after:start_time'],
        ], [
            'item_id.required'       => '請先選擇訓練項目',
            'item_id.exists'         => '找不到這個訓練項目',
            'start_time.required'    => '請填開始時間',
            'end_time.required'      => '請填結束時間',
            'end_time.after'         => '結束時間要晚於開始時間',
            'start_time.date_format' => '時間格式不正確',
            'end_time.date_format'   => '時間格式不正確',
        ]);

        $date = $this->normalizeDate($validated['training_date']);

        // 同一天內時間不可重疊
        $conflict = DB::table('training_sessions')
            ->join('training_items', 'training_items.id', '=', 'training_sessions.item_id')
            ->where('training_sessions.training_date', $date)
            ->where('training_sessions.start_time', '<', $validated['end_time'] . ':00')
            ->where('training_sessions.end_time', '>', $validated['start_time'] . ':00')
            ->select('training_items.name', 'training_sessions.start_time', 'training_sessions.end_time')
            ->first();

        if ($conflict) {
            return back()
                ->withErrors(['start_time' => '和「' . $conflict->name . '」（'
                    . substr($conflict->start_time, 0, 5) . ' – ' . substr($conflict->end_time, 0, 5)
                    . '）的時間重疊'])
                ->withInput();
        }

        DB::table('training_sessions')->insert([
            'user_id'       => Auth::id(),
            'item_id'       => $validated['item_id'],
            'training_date' => $date,
            'start_time'    => $validated['start_time'] . ':00',
            'end_time'      => $validated['end_time'] . ':00',
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        return redirect()
            ->route('trainingmenu', ['date' => $date])
            ->with('success', '訓練時段已加入');
    }

    public function destroy(Request $request, $id)
    {
        DB::table('training_sessions')->where('id', $id)->delete();

        return $this->backToMenu($request)->with('success', '訓練時段已刪除');
    }

    private function normalizeDate($value): string
    {
        $time = $value ? strtotime($value) : false;

        return $time ? date('Y-m-d', $time) : now()->toDateString();
    }

    private function backToM<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TrainingMenuController extends Controller
{
    public function show(Request $request)
    {
        $date = $this->normalizeDate($request->query('date'));

        $items = DB::table('training_items')
            ->orderBy('id')
            ->get();

        $sessions = DB::table('training_sessions')
            ->join('training_items', 'training_items.id', '=', 'training_sessions.item_id')
            ->where('training_sessions.training_date', $date)
            ->orderBy('training_sessions.start_time')
            ->select(
                'training_sessions.id',
                'training_sessions.item_id',
                'training_items.name',
                'training_sessions.start_time',
                'training_sessions.end_time'
            )
            ->get()
            ->map(function ($s) {
                // TIME 欄位取出來是 H:i:s，畫面只需要 H:i
                $s->start_time = substr($s->start_time, 0, 5);
                $s->end_time   = substr($s->end_time, 0, 5);
                $s->minutes    = (strtotime($s->end_time) - strtotime($s->start_time)) / 60;
                return $s;
            });

        return view('trainingmenu', compact('items', 'sessions', 'date'));
    }

    // 新增訓練項目
    public function storeItem(Request $request)
    {
        $request->merge(['item_name' => trim((string) $request->input('item_name', ''))]);

        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:100', 'unique:training_items,name'],
        ], [
            'item_name.required' => '請輸入訓練項目',
            'item_name.unique'   => '已經有這個訓練項目了',
            'item_name.max'      => '訓練項目最多 100 個字',
        ]);

        DB::table('training_items')->insert([
            'user_id'    => Auth::id(),
            'name'       => $validated['item_name'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->backToMenu($request)->with('success', '訓練項目已儲存');
    }

    // 刪除訓練項目（已排進菜單的不能刪）
    public function destroyItem(Request $request, $id)
    {
        $used = DB::table('training_sessions')->where('item_id', $id)->exists();

        if ($used) {
            return $this->backToMenu($request)
                ->withErrors(['item_name' => '這個項目已經排進訓練菜單，請先刪除對應的時段']);
        }

        DB::table('training_items')->where('id', $id)->delete();

        return $this->backToMenu($request)->with('success', '訓練項目已刪除');
    }

    // 新增一個訓練時段
    public function store(Request $request)
    {
        // 時、分兩個下拉選單合成 H:i，後面的驗證和儲存都沿用原本的寫法
        $request->merge([
            'start_time' => $this->joinTime($request->input('start_hour'), $request->input('start_minute')),
            'end_time'   => $this->joinTime($request->input('end_hour'), $request->input('end_minute')),
        ]);

        $validated = $request->validate([
            'training_date' => ['required', 'date'],
            'item_id'       => ['required', 'integer', 'exists:training_items,id'],
            'start_time'    => ['required', 'date_format:H:i'],
            'end_time'      => ['required', 'date_format:H:i', 'after:start_time'],
        ], [
            'item_id.required'       => '請先選擇訓練項目',
            'item_id.exists'         => '找不到這個訓練項目',
            'start_time.required'    => '請填開始時間',
            'end_time.required'      => '請填結束時間',
            'end_time.after'         => '結束時間要晚於開始時間',
            'start_time.date_format' => '時間格式不正確',
            'end_time.date_format'   => '時間格式不正確',
        ]);

        $date = $this->normalizeDate($validated['training_date']);

        // 同一天內時間不可重疊
        $conflict = DB::table('training_sessions')
            ->join('training_items', 'training_items.id', '=', 'training_sessions.item_id')
            ->where('training_sessions.training_date', $date)
            ->where('training_sessions.start_time', '<', $validated['end_time'] . ':00')
            ->where('training_sessions.end_time', '>', $validated['start_time'] . ':00')
            ->select('training_items.name', 'training_sessions.start_time', 'training_sessions.end_time')
            ->first();

        if ($conflict) {
            return back()
                ->withErrors(['start_time' => '和「' . $conflict->name . '」（'
                    . substr($conflict->start_time, 0, 5) . ' – ' . substr($conflict->end_time, 0, 5)
                    . '）的時間重疊'])
                ->withInput();
        }

        DB::table('training_sessions')->insert([
            'user_id'       => Auth::id(),
            'item_id'       => $validated['item_id'],
            'training_date' => $date,
            'start_time'    => $validated['start_time'] . ':00',
            'end_time'      => $validated['end_time'] . ':00',
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        return redirect()
            ->route('trainingmenu', ['date' => $date])
            ->with('success', '訓練時段已加入');
    }

    public function destroy(Request $request, $id)
    {
        DB::table('training_sessions')->where('id', $id)->delete();

        return $this->backToMenu($request)->with('success', '訓練時段已刪除');
    }

    // 時 0~23、分 0~59 才合成 "HH:MM"，其餘回傳 null 讓驗證顯示「請填時間」
    private function joinTime($hour, $minute): ?string
    {
        if (!is_numeric($hour) || !is_numeric($minute)) {
            return null;
        }

        $hour   = (int) $hour;
        $minute = (int) $minute;

        if ($hour < 0 || $hour > 23 || $minute < 0 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    private function normalizeDate($value): string
    {
        $time = $value ? strtotime($value) : false;

        return $time ? date('Y-m-d', $time) : now()->toDateString();
    }

    private function backToMenu(Request $request)
    {
        $date = $request->input('date');

        return redirect()->route('trainingmenu', $date ? ['date' => $this->normalizeDate($date)] : []);
    }
}
enu(Request $request)
    {
        $date = $request->input('date');

        return redirect()->route('trainingmenu', $date ? ['date' => $this->normalizeDate($date)] : []);
    }
}
