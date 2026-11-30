<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;

class TacticalBoardController extends Controller
{
    public function show()
    {
        return view('tacticalboard', compact('user'));
    }
}