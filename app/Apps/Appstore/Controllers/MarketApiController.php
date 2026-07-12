<?php

namespace App\Apps\Appstore\Controllers;

use App\Apps\Appstore\Services\MarketAppService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class MarketApiController
{
    protected MarketAppService $service;

    public function __construct(MarketAppService $service)
    {
        $this->service = $service;
    }

    public function apps(Request $request)
    {
        $params = $request->only(['keyword', 'category', 'per_page', 'page']);
        $query = \App\Apps\Appstore\Models\MarketApp::with('category')
            ->where('status', 1)
            ->orderBy('is_featured', 'desc')
            ->orderBy('id', 'desc');

        if (!empty($params['keyword'])) {
            $query->where(function ($q) use ($params) {
                $q->where('name', 'like', "%{$params['keyword']}%")
                    ->orWhere('app_id', 'like', "%{$params['keyword']}%")
                    ->orWhere('description', 'like', "%{$params['keyword']}%");
            });
        }

        if (!empty($params['category'])) {
            $cat = \App\Apps\Appstore\Models\MarketCategory::where('code', $params['category'])->first();
            if ($cat) {
                $query->where('category_id', $cat->id);
            }
        }

        $perPage = min($params['per_page'] ?? 10, 50);
        $paginator = $query->paginate($perPage);

        $items = $paginator->items();
        $data = array_map(function ($app) {
            return [
                'app_id' => $app->app_id,
                'name' => $app->name,
                'description' => $app->description,
                'author' => $app->author,
                'author_url' => $app->author_url,
                'icon' => $app->icon,
                'latest_version' => $app->latest_version,
                'cmspro_require' => $app->cmspro_require,
                'price' => $app->price,
                'downloads' => $app->downloads,
                'rating' => $app->rating,
                'is_featured' => $app->is_featured,
                'category' => $app->category ? [
                    'name' => $app->category->name,
                    'code' => $app->category->code,
                ] : null,
            ];
        }, $items);

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'items' => $data,
                'pagination' => [
                    'total' => $paginator->total(),
                    'per_page' => $paginator->perPage(),
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                ],
            ],
        ]);
    }

    public function appDetail($appId)
    {
        $app = \App\Apps\Appstore\Models\MarketApp::with('category', 'versions')
            ->where('app_id', $appId)
            ->where('status', 1)
            ->first();

        if (!$app) {
            return response()->json(ApiResponse::error(50006, '应用不存在'));
        }

        $data = [
            'app_id' => $app->app_id,
            'name' => $app->name,
            'description' => $app->description,
            'author' => $app->author,
            'author_url' => $app->author_url,
            'icon' => $app->icon,
            'latest_version' => $app->latest_version,
            'cmspro_require' => $app->cmspro_require,
            'price' => $app->price,
            'downloads' => $app->downloads,
            'rating' => $app->rating,
            'is_featured' => $app->is_featured,
            'screenshots' => $app->screenshots,
            'category' => $app->category ? [
                'name' => $app->category->name,
                'code' => $app->category->code,
            ] : null,
            'versions' => $app->versions->map(function ($v) {
                return [
                    'version' => $v->version,
                    'changelog' => $v->changelog,
                    'php_require' => $v->php_require,
                    'cmspro_require' => $v->cmspro_require,
                    'package_size' => $v->package_size,
                    'create_time' => $v->create_time?->format('Y-m-d H:i:s'),
                ];
            }),
        ];

        return response()->json(ApiResponse::success($data));
    }

    public function versions($appId)
    {
        $app = \App\Apps\Appstore\Models\MarketApp::where('app_id', $appId)
            ->where('status', 1)
            ->first();

        if (!$app) {
            return response()->json(ApiResponse::error(50006, '应用不存在'));
        }

        $versions = \App\Apps\Appstore\Models\MarketAppVersion::where('app_id', $appId)
            ->where('status', 1)
            ->orderBy('create_time', 'desc')
            ->get()
            ->map(function ($v) {
                return [
                    'version' => $v->version,
                    'changelog' => $v->changelog,
                    'php_require' => $v->php_require,
                    'cmspro_require' => $v->cmspro_require,
                    'package_size' => $v->package_size,
                    'create_time' => $v->create_time?->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json(ApiResponse::success($versions));
    }

    public function download(Request $request, $appId)
    {
        $request->validate([
            'version' => 'nullable|string',
        ]);

        $app = \App\Apps\Appstore\Models\MarketApp::where('app_id', $appId)
            ->where('status', 1)
            ->first();

        if (!$app) {
            return response()->json(ApiResponse::error(50006, '应用不存在'));
        }

        $version = $request->input('version');
        if (empty($version)) {
            $version = $app->latest_version;
        }

        $query = \App\Apps\Appstore\Models\MarketAppVersion::where('app_id', $appId);

        if ($version && strtolower($version) !== 'latest') {
            $query->where('version', $version);
        }

        $versionRecord = $query->where('status', 1)
            ->orderBy('create_time', 'desc')
            ->first();

        if (!$versionRecord) {
            return response()->json(ApiResponse::error(50006, '版本不存在'));
        }

        $app->increment('downloads');

        if ($versionRecord->package_path && File::exists($versionRecord->package_path)) {
            return response()->download(
                $versionRecord->package_path,
                "{$appId}-{$version}.zip",
                ['Content-Type' => 'application/zip']
            );
        }

        $appPath = config('apps.path') . '/' . app_id_to_class_name($appId);
        if (!File::isDirectory($appPath)) {
            return response()->json(ApiResponse::error(50001, '应用包不存在'));
        }

        $packagePath = storage_path('app_packages');
        if (!File::isDirectory($packagePath)) {
            File::makeDirectory($packagePath, 0755, true);
        }

        $zipFileName = "{$appId}-{$version}.zip";
        $zipFilePath = "{$packagePath}/{$zipFileName}";

        $zip = new \ZipArchive;
        if ($zip->open($zipFilePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return response()->json(ApiResponse::error(50001, '无法创建应用包'));
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($appPath, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        $appPathReal = realpath($appPath);

        // 读取导出排除配置（.exportignore），一行一个路径前缀模式，# 开头为注释
        $excludePatterns = [];
        $exportIgnorePath = $appPathReal . '/.exportignore';
        if (file_exists($exportIgnorePath)) {
            $lines = file($exportIgnorePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                $excludePatterns[] = $line;
            }
        }

        $addedDirs = [];
        foreach ($files as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen($appPathReal) + 1);
            // 标准化路径分隔符：Windows 下 getRealPath 返回反斜杠，ZIP 规范要求正斜杠
            $relativePath = str_replace('\\', '/', $relativePath);

            // 匹配排除配置，跳过不应打包的文件
            foreach ($excludePatterns as $pattern) {
                // 目录模式（以 / 结尾）：匹配路径中任意位置的同名目录
                if (str_ends_with($pattern, '/')) {
                    $dirName = rtrim($pattern, '/');
                    if (str_starts_with($relativePath, $dirName . '/') || str_contains($relativePath, '/' . $dirName . '/')) {
                        continue 2;
                    }
                } else {
                    // 文件模式：匹配精确文件名
                    if ($relativePath === $pattern || str_ends_with($relativePath, '/' . $pattern)) {
                        continue 2;
                    }
                }
            }

            // 添加目录条目，确保 Linux 上 extractTo 能正确创建中间目录
            $dirPath = dirname($relativePath);
            while ($dirPath !== '.' && $dirPath !== '') {
                if (!isset($addedDirs[$dirPath])) {
                    $zip->addEmptyDir($dirPath);
                    $addedDirs[$dirPath] = true;
                }
                $dirPath = dirname($dirPath);
            }

            $zip->addFile($filePath, $relativePath);
        }

        $zip->close();

        return response()->download($zipFilePath, $zipFileName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function categories()
    {
        $categories = \App\Apps\Appstore\Models\MarketCategory::where('status', 1)
            ->orderBy('sort', 'asc')
            ->get()
            ->map(function ($cat) {
                return [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'code' => $cat->code,
                    'icon' => $cat->icon,
                ];
            });

        return response()->json(ApiResponse::success($categories));
    }
}
