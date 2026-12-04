<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MatchRecController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();


        if (!$user->team) {
            abort(403, '你尚未加入任何隊伍');
        }  

        $records = DB::table('match_records')
            ->where('team', $user->team)
            ->orWhere('opponent_name', $user->team)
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
            'players_stats'  => json_encode($players, JSON_UNESCAPED_UNICODE),  // array to jason
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return redirect()
            ->route('matchrec')
            ->with('success', '比賽紀錄已儲存');
    }
}