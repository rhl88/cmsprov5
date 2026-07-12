<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use App\Apps\Boxcode\Services\VersionService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class VersionController extends Controller
{
    protected $versionService;

    public function __construct(VersionService $versionService)
    {
        $this->versionService = $versionService;
    }

    public function store(Request $request)
    {
        $data = $request->only(['software_id', 'version', 'changelog', 'download_url', 'source_url', 'file_size', 'source_size', 'platform_specific', 'mirror_urls', 'file_hash', 'source_file_hash', 'status', 'published_at']);
        return response()->json($this->versionService->store($data));
    }

    public function update(Request $request, $id)
    {
        $data = $request->only(['changelog', 'download_url', 'source_url', 'file_size', 'source_size', 'platform_specific', 'mirror_urls', 'file_hash', 'source_file_hash', 'status', 'published_at']);
        return response()->json($this->versionService->update($id, $data));
    }

    public function delist(Request $request, $id)
    {
        $reason = $request->input('delist_reason', '');
        return response()->json($this->versionService->delist($id, $reason));
    }
}
