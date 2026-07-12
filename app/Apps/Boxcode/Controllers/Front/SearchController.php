<?php

namespace App\Apps\Boxcode\Controllers\Front;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        return view('boxcode::front.search', [
            'keyword' => $request->input('keyword', ''),
            'platform' => $request->input('platform', ''),
        ]);
    }
}
