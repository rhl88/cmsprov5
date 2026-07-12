<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Models\Channel;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class ChannelController
{
    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            $query = Channel::orderBy('sort_order', 'asc');

            if ($request->has('status')) {
                $query->where('status', $request->input('status'));
            }

            $perPage = min($request->input('per_page', 15), 50);
            $paginator = $query->paginate($perPage);

            return response()->json(ApiResponse::paginate($paginator));
        }

        return view('unilogin::channels.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'channel_code' => 'required|string|max:50|unique:app_unilogin_channels,channel_code',
            'channel_name' => 'required|string|max:100',
            'channel_type' => 'required|string|in:oauth2,oidc,email_code,phone_code',
            'client_id' => 'required|string|max:255',
            'client_secret' => 'required|string|max:500',
            'authorize_url' => 'nullable|string|max:500',
            'token_url' => 'nullable|string|max:500',
            'userinfo_url' => 'nullable|string|max:500',
            'scope' => 'nullable|string|max:255',
            'redirect_uri' => 'nullable|string|max:500',
            'extra_config' => 'nullable|array',
            'icon' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer',
        ]);

        try {
            $channel = Channel::create($request->all());

            return response()->json(ApiResponse::success($channel, '创建成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function update(Request $request, string $id)
    {
        $channel = Channel::find($id);

        if (!$channel) {
            return response()->json(ApiResponse::error(40001, '渠道不存在'));
        }

        $request->validate([
            'channel_name' => 'nullable|string|max:100',
            'channel_type' => 'nullable|string|in:oauth2,oidc,email_code,phone_code',
            'client_id' => 'nullable|string|max:255',
            'client_secret' => 'nullable|string|max:500',
            'authorize_url' => 'nullable|string|max:500',
            'token_url' => 'nullable|string|max:500',
            'userinfo_url' => 'nullable|string|max:500',
            'scope' => 'nullable|string|max:255',
            'redirect_uri' => 'nullable|string|max:500',
            'extra_config' => 'nullable|array',
            'icon' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer',
        ]);

        $channel->fill($request->all());
        $channel->save();

        return response()->json(ApiResponse::success($channel, '更新成功'));
    }

    public function destroy(string $id)
    {
        $channel = Channel::find($id);

        if (!$channel) {
            return response()->json(ApiResponse::error(40001, '渠道不存在'));
        }

        $channel->delete();

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function status(Request $request, string $id)
    {
        $channel = Channel::find($id);

        if (!$channel) {
            return response()->json(ApiResponse::error(40001, '渠道不存在'));
        }

        $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        $channel->status = $request->input('status');
        $channel->save();

        return response()->json(ApiResponse::success($channel, '状态更新成功'));
    }
}
