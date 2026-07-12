<?php

namespace App\Apps\CmsproWebsite\Controllers\Home;

use App\Models\Content;
use App\Models\ContentCategory;
use App\Apps\CmsproWebsite\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class NewsController extends Controller
{
    /**
     * 新闻列表
     */
    public function index(Request $request)
    {
        $newsCategoryIds = Setting::getCategoryIds('news');

        $query = Content::with('category')->where('status', 1);

        // 有关联分类时按分类范围筛选
        if (!empty($newsCategoryIds)) {
            $query->whereIn('category_id', $newsCategoryIds);
        }

        // 用户选择分类筛选时，验证是否在允许范围内
        if ($request->filled('category_id')) {
            if (!empty($newsCategoryIds) && !in_array((int) $request->category_id, $newsCategoryIds)) {
                // 不在允许范围内则忽略筛选参数
            } else {
                $query->where('category_id', $request->category_id);
            }
        }

        $articles = $query->orderBy('id', 'desc')
            ->paginate(config('apps.cmspro.website.news_per_page', 10));

        // 获取所有可用分类（用于筛选栏展示）
        $categories = collect($newsCategoryIds)->isNotEmpty()
            ? ContentCategory::whereIn('id', $newsCategoryIds)->where('status', 1)->orderBy('sort', 'asc')->get()
            : ContentCategory::where('status', 1)->orderBy('sort', 'asc')->get();

        $companyInfo = Setting::getGroupSettings('company');

        return view('cmsprowebsite::Home.news', compact('articles', 'categories', 'companyInfo'));
    }

    /**
     * 新闻详情
     */
    public function show(int $id)
    {
        $article = Content::with('category')->where('status', 1)->find($id);
        if (!$article) {
            abort(404);
        }

        // 增加浏览量
        $article->increment('pv');

        // 获取新闻分类
        $newsCategoryIds = Setting::getCategoryIds('news');
        $categories = collect($newsCategoryIds)->isNotEmpty()
            ? ContentCategory::whereIn('id', $newsCategoryIds)->where('status', 1)->orderBy('sort', 'asc')->get()
            : ContentCategory::where('status', 1)->orderBy('sort', 'asc')->get();

        $companyInfo = Setting::getGroupSettings('company');
        $contactInfo = Setting::getGroupSettings('contact');

        return view('cmsprowebsite::Home.news-detail', compact('article', 'categories', 'companyInfo', 'contactInfo'));
    }
}
