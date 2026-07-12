<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use App\Apps\Boxcode\Services\ReviewService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ReviewController extends Controller
{
    protected $reviewService;

    public function __construct(ReviewService $reviewService)
    {
        $this->reviewService = $reviewService;
    }

    public function index(Request $request)
    {
        $params = $request->only(['software_id', 'page', 'limit']);
        return response()->json($this->reviewService->getList($params));
    }

    public function destroy($id)
    {
        return response()->json($this->reviewService->destroy($id));
    }
}
