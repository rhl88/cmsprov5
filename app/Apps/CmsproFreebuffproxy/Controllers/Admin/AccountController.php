<?php

namespace App\Apps\CmsproFreebuffproxy\Controllers\Admin;

use App\Apps\CmsproFreebuffproxy\Models\Account;
use App\Apps\CmsproFreebuffproxy\Services\AccountService;
use App\Apps\CmsproFreebuffproxy\Services\QuotaService;
use App\Apps\CmsproFreebuffproxy\Services\StreakService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AccountController extends Controller
{
    protected AccountService $accountService;
    protected StreakService $streakService;
    protected QuotaService $quotaService;

    public function __construct()
    {
        $this->accountService = app(AccountService::class);
        $this->streakService = app(StreakService::class);
        $this->quotaService = app(QuotaService::class);
    }

    /**
     * 账号列表页
     */
    public function index()
    {
        return view('cmspro.freebuffproxy::Admin.accounts.index');
    }

    /**
     * 账号列表数据（AJAX）
     */
    public function list(Request $request): JsonResponse
    {
        $page = (int) $request->get('page', 1);
        $perPage = (int) min($request->get('per_page', 20), 100);
        $keyword = trim((string) $request->get('keyword', ''));

        $query = Account::query();
        if ($keyword !== '') {
            $query->where('name', 'like', "%{$keyword}%");
        }

        $total = $query->count();
        $items = $query->orderBy('status', 'asc')
            ->orderBy('call_count', 'asc')
            ->orderBy('id', 'asc')
            ->forPage($page, $perPage)
            ->get();

        $items->makeHidden(['token']);

        $items->transform(function ($item) {
            $item->token_preview = $this->maskToken($item->token);
            $item->streak_info = $this->streakService->getStreakInfo($item);
            return $item;
        });

        return response()->json([
            'items'      => $items,
            'pagination' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => (int) ceil($total / $perPage),
            ],
        ]);
    }

    /**
     * 新增账号表单页
     */
    public function create()
    {
        return view('cmspro.freebuffproxy::Admin.accounts.form', ['account' => null]);
    }

    /**
     * 保存新增账号
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:100',
            'token'    => 'required|string',
            'user_id'  => 'nullable|string|max:100',
            'status'   => 'nullable|integer|in:0,1',
        ]);

        Account::create([
            'name'      => $validated['name'],
            'token'     => $validated['token'],
            'user_id'   => $validated['user_id'] ?? null,
            'status'    => $validated['status'] ?? 1,
            'auth_time' => now()->format('Y-m-d H:i:s'),
        ]);

        return response()->json(['success' => true, 'message' => '账号已添加']);
    }

    /**
     * 编辑账号表单页
     */
    public function edit(int $id)
    {
        $account = Account::findOrFail($id);
        return view('cmspro.freebuffproxy::Admin.accounts.form', compact('account'));
    }

    /**
     * 更新账号
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $account = Account::findOrFail($id);

        $validated = $request->validate([
            'name'     => 'required|string|max:100',
            'token'    => 'nullable|string',
            'user_id'  => 'nullable|string|max:100',
            'status'   => 'nullable|integer|in:0,1,3',
        ]);

        $updateData = ['name' => $validated['name']];
        if (!empty($validated['token']) && $validated['token'] !== $account->token) {
            $updateData['token'] = $validated['token'];
            $updateData['auth_time'] = now()->format('Y-m-d H:i:s');
        }
        if (array_key_exists('user_id', $validated)) {
            $updateData['user_id'] = $validated['user_id'];
        }
        if (isset($validated['status'])) {
            $updateData['status'] = $validated['status'];
        }

        $account->update($updateData);

        return response()->json(['success' => true, 'message' => '账号已更新']);
    }

    /**
     * 删除账号
     */
    public function destroy(int $id): JsonResponse
    {
        $account = Account::findOrFail($id);
        $account->delete();

        return response()->json(['success' => true, 'message' => '账号已删除']);
    }

    /**
     * 测试账号连通性
     */
    public function test(int $id): JsonResponse
    {
        $account = Account::findOrFail($id);
        $result = $this->accountService->testAccount($account);

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * 测试全部账号连通性
     */
    public function testAll(): JsonResponse
    {
        $accounts = Account::where('status', '!=', Account::STATUS_DISABLED)
            ->orderBy('id', 'asc')
            ->get();

        $results = [];
        foreach ($accounts as $account) {
            $result = $this->accountService->testAccount($account);
            $results[] = [
                'id'      => $account->id,
                'name'    => $account->name,
                'status'  => (int) $account->status,
                'success' => $result['success'],
                'message' => $result['message'],
            ];
        }

        $successCount = count(array_filter($results, fn ($r) => $r['success']));

        return response()->json([
            'code'    => 0,
            'success' => true,
            'message' => "测试完成：{$successCount}/" . count($results) . " 个账号连通",
            'data'    => $results,
        ]);
    }

    /**
     * 设置账号优先级
     */
    public function setPriority(Request $request, int $id): JsonResponse
    {
        $account = Account::findOrFail($id);

        $priority = (int) $request->json('priority', 0);
        $priority = $priority > 0 ? 1 : 0;

        $account->update(['priority' => $priority]);

        $msg = $priority === 1 ? '已设为优先使用，下次请求将优先选择该账号' : '已取消优先，恢复轮询选择';
        return response()->json([
            'code'    => 0,
            'success' => true,
            'message' => $msg,
        ]);
    }

    /**
     * 刷新账号 streak
     */
    public function refreshStreak(int $id): JsonResponse
    {
        $account = Account::findOrFail($id);
        $streak = $this->streakService->refreshStreak($account);

        if ($streak === null) {
            return response()->json(['success' => false, 'message' => '刷新 streak 失败'], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'streak 已刷新',
            'data'    => $this->streakService->getStreakInfo($account),
        ]);
    }

    /**
     * 脱敏 token：保留前6后4字符，中间用 * 打码
     */
    protected function maskToken(?string $token): string
    {
        if (!$token) {
            return '';
        }
        $len = strlen($token);
        if ($len <= 10) {
            return str_repeat('*', $len);
        }
        return substr($token, 0, 6) . str_repeat('*', $len - 10) . substr($token, -4);
    }
}
