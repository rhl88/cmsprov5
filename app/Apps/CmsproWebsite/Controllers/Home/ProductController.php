<?php

namespace App\Apps\CmsproWebsite\Controllers\Home;

use App\Models\Content;
use App\Models\ContentCategory;
use App\Apps\CmsproWebsite\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ProductController extends Controller
{
    /**
     * 产品列表
     */
    public function index(Request $request)
    {
        $productCategoryIds = Setting::getCategoryIds('product');

        $query = Content::with('category')->where('status', 1);

        // 有关联分类时按分类范围筛选
        if (!empty($productCategoryIds)) {
            $query->whereIn('category_id', $productCategoryIds);
        }

        // 用户选择分类筛选时，验证是否在允许范围内
        if ($request->filled('category_id')) {
            if (!empty($productCategoryIds) && !in_array((int) $request->category_id, $productCategoryIds)) {
                // 不在允许范围内则忽略筛选参数
            } else {
                $query->where('category_id', $request->category_id);
            }
        }

        $products = $query->orderBy('sort', 'asc')
            ->orderBy('id', 'desc')
            ->paginate(config('apps.cmspro.website.products_per_page', 12));

        // 获取所有可用分类（用于筛选栏展示）
        $categories = collect($productCategoryIds)->isNotEmpty()
            ? ContentCategory::whereIn('id', $productCategoryIds)->where('status', 1)->orderBy('sort', 'asc')->get()
            : ContentCategory::where('status', 1)->orderBy('sort', 'asc')->get();

        $companyInfo = Setting::getGroupSettings('company');

        return view('cmsprowebsite::Home.products', compact('products', 'categories', 'companyInfo'));
    }

    /**
     * 产品详情
     */
    public function show(int $id)
    {
        $product = Content::with('category')->where('status', 1)->find($id);
        if (!$product) {
            abort(404);
        }

        $companyInfo = Setting::getGroupSettings('company');
        $contactInfo = Setting::getGroupSettings('contact');

        return view('cmsprowebsite::Home.product-detail', compact('product', 'companyInfo', 'contactInfo'));
    }
}
