<?php

namespace App\Apps\Cmsprohome\Controllers;

use App\Apps\Appstore\Models\MarketApp;
use App\Apps\Appstore\Models\MarketCategory;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class AppController extends Controller
{
    public function index()
    {
        $categoryId = request()->input('category_id');
        $keyword = trim(request()->input('keyword', ''));

        $categories = MarketCategory::where('status', 1)->orderBy('sort', 'asc')->get();

        $query = MarketApp::where('status', 1)
            ->where('review_status', 'approved')
            ->with('category');

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('app_id', 'like', "%{$keyword}%")
                  ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        $apps = $query->orderBy('is_featured', 'desc')
            ->orderBy('create_time', 'desc')
            ->paginate(12)
            ->appends(['category_id' => $categoryId, 'keyword' => $keyword]);

        return view('cmsprohome::apps', compact('apps', 'categories', 'categoryId', 'keyword'));
    }

    /**
     * 我的应用页面
     */
    public function myApps()
    {
        $user = Auth::guard('web')->user();
        if (!$user) {
            return redirect(url('/user/login'));
        }

        return view('cmsprohome::my-apps', compact('user'));
    }

    public function show($id)
    {
        // 优先按 app_id（应用标识）查询，兼容纯数字 ID（旧链接）
        $query = MarketApp::where('status', 1)
            ->where('review_status', 'approved')
            ->with(['category', 'versions' => function ($query) {
                $query->where('status', 1)->orderBy('create_time', 'desc');
            }, 'developer']);

        if (ctype_digit((string) $id)) {
            // 纯数字：按主键 id 查询（兼容旧链接）
            $app = $query->findOrFail((int) $id);
        } else {
            // 非数字：按应用标识 app_id 查询
            $app = $query->where('app_id', $id)->firstOrFail();
        }

        return view('cmsprohome::app-detail', compact('app'));
    }
}
