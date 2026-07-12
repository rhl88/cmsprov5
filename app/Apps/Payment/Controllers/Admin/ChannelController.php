<?php

namespace App\Apps\Payment\Controllers\Admin;

use App\Apps\Payment\Models\PayChannel;
use App\Apps\Payment\Services\ChannelService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ChannelController extends Controller
{
    public function index()
    {
        return view('payment::channels.index');
    }

    public function form(Request $request)
    {
        $id = $request->input('id');
        $channel = $id ? PayChannel::find($id) : null;

        $channelConfig = null;

        if ($channel) {
            $channelConfig = app(ChannelService::class)->getConfig((int) $id);
        }

        return view('payment::channels.form', compact('channel', 'channelConfig'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:app_payment_channels,code',
            'name' => 'required|string|max:100',
            'icon' => 'nullable|string|max:255',
            'config_schema' => 'nullable|array',
            'status' => 'nullable|integer',
        ]);

        try {
            $channel = app(ChannelService::class)->createChannel($request->all());

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $channel]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'nullable|string|max:100',
            'icon' => 'nullable|string|max:255',
            'config_schema' => 'nullable|array',
            'status' => 'nullable|integer',
        ]);

        try {
            $channel = app(ChannelService::class)->updateChannel((int) $id, $request->all());

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $channel]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function destroy($id)
    {
        try {
            app(ChannelService::class)->deleteChannel((int) $id);

            return response()->json(['code' => 0, 'message' => 'success', 'data' => null]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        try {
            $channel = PayChannel::findOrFail($id);
            $channel->status = $request->input('status');
            $channel->save();

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $channel]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function list(Request $request)
    {
        try {
            $result = app(ChannelService::class)->listChannels($request->all());

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $result['list'] ?? [],
                    'pagination' => [
                        'total' => $result['total'] ?? 0,
                        'page' => $result['page'] ?? 1,
                        'page_size' => $result['page_size'] ?? 15,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function simpleList()
    {
        try {
            $channels = PayChannel::where('status', 1)
                ->get(['id', 'name', 'code']);

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $channels]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function getConfig(Request $request, $id)
    {
        $result = app(ChannelService::class)->getConfig((int) $id);

        if (!$result) {
            return response()->json(['code' => 400, 'message' => '渠道配置不存在', 'data' => null], 400);
        }

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $result]);
    }

    public function saveConfig(Request $request, $id)
    {
        $data = $request->validate([
            'config' => 'required|array',
        ]);

        $result = app(ChannelService::class)->saveConfig(
            (int) $id,
            $data['config']
        );

        return response()->json(['code' => 0, 'message' => 'success', 'data' => ['id' => $result->id]]);
    }
}
