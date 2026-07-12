<?php

namespace App\Apps\Boxcode\Controllers\Front;

use App\Apps\Boxcode\Services\DownloadService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DownloadController extends Controller
{
    protected $downloadService;

    public function __construct(DownloadService $downloadService)
    {
        $this->downloadService = $downloadService;
    }

    public function track(Request $request)
    {
        $data = $request->only(['software_id', 'version_id', 'type', 'platform']);
        $user = auth('web')->user();
        if ($user) {
            $data['user_id'] = $user->id;
        }
        return response()->json($this->downloadService->track($data));
    }
}
