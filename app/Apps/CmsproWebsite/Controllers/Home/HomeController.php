<?php

namespace App\Apps\CmsproWebsite\Controllers\Home;

use App\Models\Content;
use App\Models\ContentCategory;
use App\Apps\CmsproWebsite\Models\Setting;
use App\Apps\Friendlink\Models\FriendLink;
use App\Apps\Friendlink\Models\FriendLinkGroup;
use Illuminate\Routing\Controller;

class HomeController extends Controller
{
    /**
     * 首页
     */
    public function index()
    {
        // 网站设置
        $companyInfo = Setting::getGroupSettings('company');
        $homeConfig = Setting::getGroupSettings('home');
        $contactInfo = Setting::getGroupSettings('contact');

        // 产品分类和新闻分类的关联ID（新方式：直接选分类；旧方式：parent_id查子分类）
        $productCategoryIds = Setting::getCategoryIds('product');
        $newsCategoryIds = Setting::getCategoryIds('news');

        // 核心产品/服务（最多6个）
        $featuredProducts = Content::with('category')
            ->where('status', 1)
            ->when(!empty($productCategoryIds), function ($query) use ($productCategoryIds) {
                $query->whereIn('category_id', $productCategoryIds);
            })
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        // 最新新闻（最多4条）
        $latestNews = Content::with('category')
            ->where('status', 1)
            ->when(!empty($newsCategoryIds), function ($query) use ($newsCategoryIds) {
                $query->whereIn('category_id', $newsCategoryIds);
            })
            ->orderBy('id', 'desc')
            ->take(4)
            ->get();

        // 友情链接
        $friendLinks = [];
        $friendLinkGroups = [];
        try {
            $friendLinkGroups = FriendLinkGroup::with(['links' => function ($query) {
                $query->where('status', 1)->orderBy('sort', 'asc');
            }])->where('status', 1)->orderBy('sort', 'asc')->get()->toArray();

            $limit = config('apps.cmspro.website.friendlink_limit', 20);
            $friendLinks = FriendLink::where('status', 1)
                ->orderBy('sort', 'asc')
                ->orderBy('id', 'desc')
                ->take($limit)
                ->get()
                ->toArray();
        } catch (\Exception $e) {
            $friendLinks = [];
            $friendLinkGroups = [];
        }

        return view('cmsprowebsite::Home.index', compact(
            'companyInfo', 'homeConfig', 'contactInfo',
            'featuredProducts', 'latestNews',
            'friendLinks', 'friendLinkGroups'
        ));
    }
}
