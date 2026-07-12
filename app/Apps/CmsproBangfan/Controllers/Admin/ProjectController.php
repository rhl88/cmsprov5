<?php

namespace App\Apps\CmsproBangfan\Controllers\Admin;

use App\Apps\CmsproBangfan\Models\Project;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    /**
     * 项目列表页
     */
    public function index()
    {
        return view('bangfan::Admin.index');
    }

    /**
     * 新增项目页
     */
    public function create()
    {
        return view('bangfan::Admin.form');
    }

    /**
     * 编辑项目页
     */
    public function edit($id)
    {
        $project = Project::findOrFail($id);
        return view('bangfan::Admin.form', compact('project'));
    }
}
