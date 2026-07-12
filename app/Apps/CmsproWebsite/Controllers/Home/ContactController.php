<?php

namespace App\Apps\CmsproWebsite\Controllers\Home;

use App\Apps\CmsproWebsite\Models\Setting;
use App\Apps\CmsproWebsite\Services\MessageService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ContactController extends Controller
{
    /**
     * 联系我们页面
     */
    public function index()
    {
        $companyInfo = Setting::getGroupSettings('company');
        $contactInfo = Setting::getGroupSettings('contact');

        return view('cmsprowebsite::Home.contact', compact('companyInfo', 'contactInfo'));
    }

    /**
     * 提交留言
     */
    public function submit(Request $request, MessageService $messageService)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'email' => 'nullable|email|max:100',
            'phone' => 'nullable|string|max:20',
            'subject' => 'nullable|string|max:200',
            'content' => 'required|string|max:1000',
        ], [
            'name.required' => '请输入您的姓名',
            'content.required' => '请输入留言内容',
            'email.email' => '请输入正确的邮箱地址',
        ]);

        $result = $messageService->submit($validated);

        if ($result['code'] === 0) {
            return redirect('/contact')->with('success', $result['message']);
        }

        return back()->withErrors(['error' => $result['message']])->withInput();
    }
}
