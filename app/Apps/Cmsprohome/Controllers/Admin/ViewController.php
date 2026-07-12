<?php

namespace App\Apps\Cmsprohome\Controllers\Admin;

use App\Apps\Cmsprohome\Services\LicenseService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * 后台页面控制器
 *
 * 负责 CmsPro Home 应用后台管理页面的视图返回，
 * 包括授权管理的列表页和表单页（新增/编辑）。
 */
class ViewController extends Controller
{
    /**
     * 授权管理列表页
     *
     * 返回授权管理列表页面视图。
     *
     * GET /admin/cmsprohome/license
     */
    public function licenseIndex()
    {
        return view('cmsprohome::admin.license.index');
    }

    /**
     * 授权管理表单页（新增/编辑）
     *
     * 根据是否传入 id 参数判断新增或编辑模式：
     * - 有 id：编辑模式，查询现有记录并传递给视图
     * - 无 id：新增模式，显示空白表单
     *
     * GET /admin/cmsprohome/license/form?id={id}
     */
    public function licenseForm(Request $request)
    {
        $id = $request->input('id');
        $license = null;

        if ($id) {
            // 编辑模式：获取现有数据
            $licenseService = app(LicenseService::class);
            $license = $licenseService->getById((int) $id);
            if (!$license) {
                abort(404, '授权记录不存在');
            }
        }

        return view('cmsprohome::admin.license.form', compact('id', 'license'));
    }
}
