<?php

namespace App\Apps\Cmsprohome\Controllers;

use App\Apps\CmsproCaptcha\CaptchaService;
use App\Apps\Friendlink\Models\FriendLink;
use App\Apps\Friendlink\Models\FriendLinkGroup;
use App\Apps\Friendlink\Services\FriendLinkService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class FriendLinkController extends Controller
{
    public function index()
    {
        try {
            $groups = FriendLinkGroup::with(['links' => function ($query) {
                    $query->where('status', 1)
                        ->orderBy('sort', 'asc')
                        ->orderBy('id', 'desc');
                }])
                ->where('status', 1)
                ->orderBy('sort', 'asc')
                ->orderBy('id', 'desc')
                ->get()
                ->toArray();

            $ungroupedLinks = FriendLink::where('status', 1)
                ->where(function ($query) {
                    $query->whereNull('group_id')
                        ->orWhereNotIn('group_id', FriendLinkGroup::where('status', 1)->pluck('id')->toArray());
                })
                ->orderBy('sort', 'asc')
                ->orderBy('id', 'desc')
                ->get()
                ->toArray();

            $allGroups = FriendLinkGroup::where('status', 1)
                ->orderBy('sort', 'asc')
                ->orderBy('id', 'desc')
                ->get()
                ->toArray();
        } catch (\Exception $e) {
            $groups = [];
            $ungroupedLinks = [];
            $allGroups = [];
        }

        return view('cmsprohome::friendlinks', compact('groups', 'ungroupedLinks', 'allGroups'));
    }

    public function apply(Request $request)
    {
        try {
            // 验证码校验
            $captchaKey = $request->input('captcha_key');
            $captchaAnswer = $request->input('captcha_answer');

            if (empty($captchaKey) || $captchaAnswer === null) {
                return response()->json(['code' => 1, 'message' => '请完成滑块验证']);
            }

            $captchaService = app(CaptchaService::class);
            if (!$captchaService->verify($captchaKey, $captchaAnswer)) {
                return response()->json(['code' => 1, 'message' => '滑块验证失败，请重试']);
            }

            $validated = $request->validate([
                'title' => 'required|string|max:100',
                'url' => 'required|url|max:500',
                'logo' => 'nullable|url|max:500',
                'description' => 'nullable|string|max:255',
                'contact_email' => 'nullable|email|max:100',
                'group_id' => 'nullable|integer|exists:app_friendlink_groups,id',
            ]);

            $friendLinkService = app(FriendLinkService::class);
            $result = $friendLinkService->applyLink($validated);

            if ($result['code'] === 0) {
                return response()->json(['code' => 0, 'message' => $result['message'] ?? '申请已提交成功！']);
            }

            return response()->json(['code' => 1, 'message' => $result['message'] ?? '申请失败']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $errors = $e->errors();
            $firstError = collect($errors)->first();
            return response()->json(['code' => 1, 'message' => is_array($firstError) ? $firstError[0] : $firstError]);
        } catch (\Exception $e) {
            return response()->json(['code' => 1, 'message' => '系统错误：' . $e->getMessage()]);
        }
    }
}
