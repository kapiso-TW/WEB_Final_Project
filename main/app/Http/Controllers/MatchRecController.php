<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;

class MatchRecController extends Controller
{
    public function show()
    {
        return view('matchrec', compact('user'));
    }
}