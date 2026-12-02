<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MatchRecController extends Controller
{
    public function show()
    {
        $records = DB::table('match_records')
            ->orderByDesc('id')
            ->get();

        return view('matchrec', compact('records'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'team'           => ['required', 'string', 'max:255'],
            'opponent_name'  => ['required', 'string', 'max:255'],
            'sets_count'     => ['required', 'integer', 'min:1', 'max:5'],
            'our_score'      => ['required', 'integer', 'min:0'],
            'opponent_score' => ['required', 'integer', 'min:0'],
            'players'        => ['nullable', 'array'],
        ]);

        // 過濾掉沒有填寫球員姓名的空白列
        $players = collect($request->input('players', []))
            ->filter(fn($p) => !empty(trim($p['name'] ?? '')))
            ->values()
            ->all();

        DB::table('match_records')->insert([
            'team'           => $validated['team'],
            'opponent_name'  => $validated['opponent_name'],
            'sets_count'     => $validated['sets_count'],
            'our_score'      => $validated['our_score'],
            'opponent_score' => $validated['opponent_score'],
            'players_stats'  => json_encode($players, JSON_UNESCAPED_UNICODE),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return redirect()
            ->route('matchrec')
            ->with('success', '比賽紀錄已儲存');
    }
}