<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Models\IpWhitelist;
use App\Apps\Unilogin\Services\IpGuardService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class IpWhitelistController
{
    protected IpGuardService $ipGuardService;

    public function __construct(IpGuardService $ipGuardService)
    {
        $this->ipGuardService = $ipGuardService;
    }

    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            $query = IpWhitelist::orderBy('create_time', 'desc');

            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            if ($request->filled('ip_address')) {
                $query->where('ip_address', 'like', "%{$request->input('ip_address')}%");
            }

            $perPage = min($request->input('per_page', 15), 50);
            $paginator = $query->paginate($perPage);

            return response()->json(ApiResponse::paginate($paginator));
        }

        return view('unilogin::ip-whitelist.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'ip_address' => 'required|string|max:50',
            'reason' => 'nullable|string|max:255',
            'is_cidr' => 'nullable|integer|in:0,1',
        ]);

        try {
            $record = $this->ipGuardService->addWhitelist(
                $request->input('ip_address'),
                $request->input('reason')
            );

            return response()->json(ApiResponse::success($record, '添加成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function destroy(string $id)
    {
        $record = IpWhitelist::find($id);

        if (!$record) {
            return response()->json(ApiResponse::error(40001, '记录不存在'));
        }

        $this->ipGuardService->removeWhitelist((int) $id);

        return response()->json(ApiResponse::success(null, '删除成功'));
    }
}
