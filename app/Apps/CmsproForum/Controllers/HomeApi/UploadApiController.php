<?php

namespace App\Apps\CmsproForum\Controllers\HomeApi;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UploadApiController extends Controller
{
    /**
     * 上传图片，保存到 storage/app/public/forum/，返回 URL
     */
    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,gif,webp|mimetypes:image/jpeg,image/png,image/gif,image/webp|max:5120',
        ], [
            'image.required' => '请选择要上传的图片',
            'image.image' => '上传的文件必须是图片',
            'image.mimes' => '仅支持 JPEG、PNG、GIF、WebP 格式',
            'image.mimetypes' => '文件内容与扩展名不匹配，请上传真实的图片文件',
            'image.max' => '图片大小不能超过5MB',
        ]);

        $file = $request->file('image');

        // 使用服务端基于文件内容检测的扩展名，而非客户端提供的扩展名，防止伪造
        $extension = $file->extension();
        if (empty($extension)) {
            return response()->json(['code' => 40001, 'message' => '无法识别的图片格式', 'data' => null]);
        }

        // 生成唯一文件名
        $filename = date('Ymd') . '/' . Str::uuid() . '.' . $extension;

        // 保存到 storage/app/public/forum/
        $path = $file->storeAs('forum', $filename, 'public');

        if (!$path) {
            return response()->json(['code' => 50001, 'message' => '上传失败', 'data' => null]);
        }

        $url = Storage::url($path);

        return response()->json([
            'code' => 0,
            'message' => '上传成功',
            'data' => [
                'url' => $url,
                'path' => $path,
            ],
        ]);
    }
}
