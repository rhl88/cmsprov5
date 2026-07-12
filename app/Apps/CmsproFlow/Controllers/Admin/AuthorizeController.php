<?php

namespace App\Apps\CmsproFlow\Controllers\Admin;

use App\Apps\CmsproFlow\Models\FlowAuthorize;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 工作流后台管理：用户授权
 *
 * 管理桌面客户端的接入授权：每条记录绑定一个用户、密钥、可选到期时间，
 * 以及 Win/Linux 机器码（用于桌面端绑定机器）。
 */
class AuthorizeController extends Controller
{
    /**
     * 授权列表页面
     */
    public function index()
    {
        return view('cmspro.flow::admin.authorize.index');
    }

    /**
     * 授权表单页面
     */
    public function form(Request $request)
    {
        $id = (int) $request->input('id', 0);
        return view('cmspro.flow::admin.authorize.form', ['id' => $id]);
    }

    /**
     * 授权列表数据 API
     */
    public function list(Request $request)
    {
        $query = FlowAuthorize::query();

        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }
        if ($request->filled('keyword')) {
            $kw = '%' . $request->input('keyword') . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('secret_key', 'like', $kw)
                    ->orWhere('win_machine', 'like', $kw)
                    ->orWhere('linux_machine', 'like', $kw);
            });
        }

        $page = (int) $request->input('page', 1);
        $pageSize = (int) $request->input('page_size', 20);

        $total = $query->count();
        $list = $query->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'list' => $list,
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
            ],
        ]);
    }

    /**
     * 保存授权
     */
    public function save(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer',
            'user_id' => 'required|integer|min:1',
            'level' => 'nullable|integer|min:0|max:99',
            'secret_key' => 'nullable|string|max:128',
            'end_time' => 'nullable|string',
            'win_machine' => 'nullable|string|max:128',
            'linux_machine' => 'nullable|string|max:128',
            'status' => 'nullable|integer|in:0,1',
        ]);

        // 处理到期时间空值与格式
        $endTime = !empty($data['end_time']) ? date('Y-m-d H:i:s', strtotime($data['end_time'])) : null;

        $payload = [
            'user_id' => $data['user_id'],
            'level' => $data['level'] ?? 0,
            'end_time' => $endTime,
            'win_machine' => $data['win_machine'] ?? '',
            'linux_machine' => $data['linux_machine'] ?? '',
            'status' => $data['status'] ?? FlowAuthorize::STATUS_ENABLED,
        ];

        if (!empty($data['id'])) {
            $auth = FlowAuthorize::findOrFail($data['id']);
            // 已有记录：仅在显式提供 secret_key 时更新
            if (!empty($data['secret_key'])) {
                $payload['secret_key'] = $data['secret_key'];
            }
            $auth->update($payload);
        } else {
            // 新建：使用提供的密钥或自动生成
            $payload['secret_key'] = $data['secret_key'] ?? FlowAuthorize::generateSecretKey();
            $auth = FlowAuthorize::create($payload);
        }

        return response()->json([
            'code' => 0,
            'message' => '保存成功',
            'data' => $auth,
        ]);
    }

    /**
     * 删除授权
     */
    public function delete(Request $request)
    {
        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            return response()->json(['code' => 1, 'message' => '参数错误']);
        }

        FlowAuthorize::where('id', $id)->delete();

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 切换授权状态
     */
    public function toggle(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $auth = FlowAuthorize::find($id);
        if (!$auth) {
            return response()->json(['code' => 1, 'message' => '授权不存在']);
        }

        $auth->status = $auth->status === FlowAuthorize::STATUS_ENABLED
            ? FlowAuthorize::STATUS_DISABLED
            : FlowAuthorize::STATUS_ENABLED;
        $auth->save();

        return response()->json([
            'code' => 0,
            'message' => $auth->status === FlowAuthorize::STATUS_ENABLED ? '已启用' : '已禁用',
            'data' => $auth,
        ]);
    }

    /**
     * 生成新密钥 API
     */
    public function generateKey()
    {
        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => ['secret_key' => FlowAuthorize::generateSecretKey()],
        ]);
    }
}
