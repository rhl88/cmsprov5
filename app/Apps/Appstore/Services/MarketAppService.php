<?php

namespace App\Apps\Appstore\Services;

use App\Http\Responses\ApiResponse;
use App\Apps\Appstore\Models\MarketApp;
use App\Apps\Appstore\Models\MarketAppVersion;
use App\Apps\Appstore\Models\MarketCategory;
use App\Apps\Appstore\Models\MarketDeveloper;
use App\Models\Attachment;
use Illuminate\Support\Facades\Storage;

class MarketAppService
{
    public function getApps(array $params): array
    {
        $query = MarketApp::with('category')->orderBy('id', 'desc');

        if (!empty($params['keyword'])) {
            $query->where(function ($q) use ($params) {
                $q->where('name', 'like', "%{$params['keyword']}%")
                    ->orWhere('app_id', 'like', "%{$params['keyword']}%");
            });
        }

        if (!empty($params['category_id'])) {
            $query->where('category_id', intval($params['category_id']));
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', intval($params['status']));
        }

        $perPage = intval($params['limit'] ?? $params['per_page'] ?? 15);
        $page = intval($params['page'] ?? 1);
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return ApiResponse::paginate($paginator);
    }

    public function getApp(int $id): array
    {
        $app = MarketApp::with('category')->find($id);

        if (!$app) {
            return ApiResponse::error(50006, '应用不存在');
        }

        return ApiResponse::success($app);
    }

    public function storeApp(array $data): array
    {
        if (MarketApp::where('app_id', $data['app_id'])->exists()) {
            return ApiResponse::error(50005, '应用ID已存在');
        }

        $app = MarketApp::create($data);

        return ApiResponse::success($app->load('category'), '创建成功');
    }

    public function updateApp(int $id, array $data): array
    {
        $app = MarketApp::find($id);

        if (!$app) {
            return ApiResponse::error(50006, '应用不存在');
        }

        $updateData = [];
        $fields = ['name', 'description', 'author', 'author_url', 'icon', 'category_id', 'cmspro_require', 'php_require', 'price', 'platform_rate', 'screenshots', 'status'];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = $data[$field];
            }
        }
        // 兼容前端传入的 'free' 字符串，转换为 0
        if (isset($updateData['price']) && !is_numeric($updateData['price'])) {
            $updateData['price'] = 0;
        }

        // 对比新旧截图列表，物理删除被移除的截图附件
        if (array_key_exists('screenshots', $updateData)) {
            $oldScreenshots = $app->screenshots ?? [];
            $newScreenshots = $updateData['screenshots'] ?? [];
            $removedUrls = array_diff($oldScreenshots, $newScreenshots);
            $this->deleteScreenshotAttachments($removedUrls);
        }

        $app->update($updateData);

        return ApiResponse::success($app->load('category'), '更新成功');
    }

    public function offlineApp(string $appId, int $developerId): array
    {
        $app = MarketApp::where('app_id', $appId)->where('developer_id', $developerId)->first();
        if (!$app) {
            return ApiResponse::error(50006, '应用不存在或无权操作');
        }
        if ($app->status != 1) {
            return ApiResponse::error(50007, '该应用已处于下架状态');
        }
        $app->update(['status' => 0]);

        return ApiResponse::success(null, '应用已下架');
    }

    public function onlineApp(string $appId, int $developerId): array
    {
        $app = MarketApp::where('app_id', $appId)->where('developer_id', $developerId)->first();
        if (!$app) {
            return ApiResponse::error(50006, '应用不存在或无权操作');
        }
        if ($app->review_status !== 'approved') {
            return ApiResponse::error(50007, '应用未通过审核，无法上架');
        }
        if ($app->status == 1) {
            return ApiResponse::error(50007, '该应用已处于上架状态');
        }
        $app->update(['status' => 1]);

        return ApiResponse::success(null, '应用已上架');
    }

    public function destroyApp(int $id): array
    {
        $app = MarketApp::find($id);

        if (!$app) {
            return ApiResponse::error(50006, '应用不存在');
        }

        MarketAppVersion::where('app_id', $app->app_id)->delete();
        $app->delete();

        return ApiResponse::success(null, '删除成功');
    }

    public function getVersions(string $appId): array
    {
        $versions = MarketAppVersion::where('app_id', $appId)
            ->orderBy('create_time', 'desc')
            ->get();

        return ApiResponse::success($versions);
    }

    public function storeVersion(array $data): array
    {
        $app = MarketApp::where('app_id', $data['app_id'])->first();

        if (!$app) {
            return ApiResponse::error(50006, '应用不存在');
        }

        if (MarketAppVersion::where('app_id', $data['app_id'])->where('version', $data['version'])->exists()) {
            return ApiResponse::error(50005, '该版本已存在');
        }

        $version = MarketAppVersion::create($data);

        if ($app->latest_version === null || version_compare($data['version'], $app->latest_version, '>')) {
            $app->update(['latest_version' => $data['version']]);
        }

        return ApiResponse::success($version, '版本创建成功');
    }

    public function destroyVersion(int $id): array
    {
        $version = MarketAppVersion::find($id);

        if (!$version) {
            return ApiResponse::error(50006, '版本不存在');
        }

        $version->delete();

        $latestVersion = MarketAppVersion::where('app_id', $version->app_id)
            ->orderBy('create_time', 'desc')
            ->value('version');

        MarketApp::where('app_id', $version->app_id)->update([
            'latest_version' => $latestVersion,
        ]);

        return ApiResponse::success(null, '版本删除成功');
    }

    public function publishVersion(int $id): array
    {
        $version = MarketAppVersion::find($id);
        if (!$version) {
            return ApiResponse::error(50006, '版本不存在');
        }
        if ($version->status == 1) {
            return ApiResponse::error(50007, '该版本已发布');
        }
        $version->update(['status' => 1]);
        $app = MarketApp::where('app_id', $version->app_id)->first();
        if ($app) {
            $app->update(['status' => 1, 'latest_version' => $version->version]);
        }
        return ApiResponse::success($version, '版本发布成功');
    }

    public function unpublishVersion(int $id): array
    {
        $version = MarketAppVersion::find($id);
        if (!$version) {
            return ApiResponse::error(50006, '版本不存在');
        }
        if ($version->status != 1) {
            return ApiResponse::error(50007, '该版本未发布');
        }
        $version->update(['status' => 0]);
        $latestVersion = MarketAppVersion::where('app_id', $version->app_id)
            ->where('status', 1)
            ->orderBy('create_time', 'desc')
            ->value('version');
        MarketApp::where('app_id', $version->app_id)->update([
            'latest_version' => $latestVersion,
        ]);
        return ApiResponse::success($version, '已取消发布');
    }

    public function getCategories(): array
    {
        $categories = MarketCategory::orderBy('sort', 'asc')->orderBy('id', 'desc')->get();

        return ApiResponse::success($categories);
    }

    public function storeCategory(array $data): array
    {
        if (MarketCategory::where('code', $data['code'])->exists()) {
            return ApiResponse::error(50005, '分类编码已存在');
        }

        $category = MarketCategory::create($data);

        return ApiResponse::success($category, '创建成功');
    }

    public function updateCategory(int $id, array $data): array
    {
        $category = MarketCategory::find($id);

        if (!$category) {
            return ApiResponse::error(50006, '分类不存在');
        }

        $updateData = [];
        $fields = ['name', 'code', 'icon', 'sort', 'status'];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = $data[$field];
            }
        }

        $category->update($updateData);

        return ApiResponse::success($category, '更新成功');
    }

    public function destroyCategory(int $id): array
    {
        $category = MarketCategory::find($id);

        if (!$category) {
            return ApiResponse::error(50006, '分类不存在');
        }

        if (MarketApp::where('category_id', $id)->exists()) {
            return ApiResponse::error(50007, '该分类下存在应用，不可删除');
        }

        $category->delete();

        return ApiResponse::success(null, '删除成功');
    }

    public function uploadAndParsePackage($uploadedFile): array
    {
        $packagePath = storage_path('app_market/temp');
        if (!\Illuminate\Support\Facades\File::isDirectory($packagePath)) {
            \Illuminate\Support\Facades\File::makeDirectory($packagePath, 0755, true);
        }

        $fileName = time() . '_' . uniqid() . '.zip';
        $filePath = $uploadedFile->storeAs('app_market/temp', $fileName, 'local');
        $fullPath = \Illuminate\Support\Facades\Storage::disk('local')->path($filePath);

        $zip = new \ZipArchive;
        if ($zip->open($fullPath) !== true) {
            @unlink($fullPath);
            return ApiResponse::error(50001, '无效的ZIP文件');
        }

        $manifestIndex = $zip->locateName('manifest.json', \ZipArchive::FL_NOCASE);
        if ($manifestIndex === false) {
            $zip->close();
            @unlink($fullPath);
            return ApiResponse::error(50002, '应用包中缺少 manifest.json');
        }

        $manifestJson = $zip->getFromIndex($manifestIndex);
        $manifest = json_decode($manifestJson, true);
        $zip->close();

        if (!$manifest || empty($manifest['id']) || empty($manifest['name']) || empty($manifest['version'])) {
            @unlink($fullPath);
            return ApiResponse::error(50002, 'manifest.json 格式无效，缺少必填字段(id/name/version)');
        }

        if (!preg_match('/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)?$/', $manifest['id'])) {
            @unlink($fullPath);
            return ApiResponse::error(50002, '应用ID格式无效，需为 小写字母开头 或 开发者标识.应用名 格式');
        }

        if (!preg_match('/^\d+\.\d+\.\d+/', $manifest['version'])) {
            @unlink($fullPath);
            return ApiResponse::error(50002, '版本号格式无效，需符合语义化版本规范');
        }

        return ApiResponse::success([
            'temp_path' => $filePath,
            'manifest' => [
                'app_id' => $manifest['id'],
                'name' => $manifest['name'],
                'version' => $manifest['version'],
                'description' => $manifest['description'] ?? '',
                'author' => $manifest['author'] ?? '',
                'cmspro_require' => $manifest['require']['cmspro'] ?? '',
                'php_require' => $manifest['require']['php'] ?? '',
            ],
        ]);
    }

    public function publishApp(array $data): array
    {
        if (MarketApp::where('app_id', $data['app_id'])->exists()) {
            return ApiResponse::error(50005, '应用ID已存在，请使用版本管理上传新版本');
        }

        if (MarketApp::where('name', $data['name'])->exists()) {
            return ApiResponse::error(50005, '应用名称已存在，请使用其他名称');
        }

        $appData = [
            'app_id' => $data['app_id'],
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'author' => $data['author'] ?? '',
            'author_url' => $data['author_url'] ?? '',
            'icon' => $data['icon'] ?? '',
            'category_id' => $data['category_id'] ?? null,
            'latest_version' => $data['version'] ?? null,
            'cmspro_require' => $data['cmspro_require'] ?? '',
            'price' => $data['price'] ?? 0,
            'status' => $data['status'] ?? 1,
            'is_featured' => $data['is_featured'] ?? 0,
            'review_status' => 'approved',
            'developer_id' => $data['developer_id'] ?? null,
        ];

        $app = MarketApp::create($appData);

        if (!empty($data['version'])) {
            $versionData = [
                'app_id' => $app->app_id,
                'version' => $data['version'],
                'changelog' => $data['changelog'] ?? '',
                'php_require' => $data['php_require'] ?? '',
                'cmspro_require' => $data['cmspro_require'] ?? '',
                'status' => 1,
            ];

            if (!empty($data['temp_path'])) {
                $versionData = $this->movePackageToStorage($data['temp_path'], $app->app_id, $data['version'], $versionData);
            }

            MarketAppVersion::create($versionData);
        } elseif (!empty($data['temp_path'])) {
            @unlink(\Illuminate\Support\Facades\Storage::disk('local')->path($data['temp_path']));
        }

        return ApiResponse::success($app->load('category'), '发布成功');
    }

    private function movePackageToStorage(string $tempPath, string $appId, string $version, array $versionData): array
    {
        $fullTempPath = \Illuminate\Support\Facades\Storage::disk('local')->path($tempPath);
        if (!file_exists($fullTempPath)) {
            return $versionData;
        }

        $targetDir = storage_path('app_market/' . $appId);
        if (!\Illuminate\Support\Facades\File::isDirectory($targetDir)) {
            \Illuminate\Support\Facades\File::makeDirectory($targetDir, 0755, true);
        }

        $targetPath = $targetDir . '/' . $version . '.zip';
        rename($fullTempPath, $targetPath);

        $versionData['package_path'] = $targetPath;
        $versionData['package_size'] = filesize($targetPath);
        $versionData['package_sig'] = md5_file($targetPath);

        return $versionData;
    }

    public function uploadVersionPackage(int $versionId, $uploadedFile): array
    {
        $version = MarketAppVersion::find($versionId);
        if (!$version) {
            return ApiResponse::error(50006, '版本不存在');
        }

        $targetDir = storage_path('app_market/' . $version->app_id);
        if (!\Illuminate\Support\Facades\File::isDirectory($targetDir)) {
            \Illuminate\Support\Facades\File::makeDirectory($targetDir, 0755, true);
        }

        $targetPath = $targetDir . '/' . $version->version . '.zip';
        $uploadedFile->move($targetDir, $version->version . '.zip');

        $version->update([
            'package_path' => $targetPath,
            'package_size' => filesize($targetPath),
            'package_sig' => md5_file($targetPath),
        ]);

        return ApiResponse::success($version, '版本包上传成功');
    }

    public function reviewApp(int $id, array $data): array
    {
        $app = MarketApp::find($id);
        if (!$app) {
            return ApiResponse::error(50006, '应用不存在');
        }

        if ($app->review_status !== 'pending') {
            return ApiResponse::error(50007, '当前状态不允许审核');
        }

        $action = $data['action'] ?? '';
        if (!in_array($action, ['approve', 'reject'])) {
            return ApiResponse::error(50007, '无效的审核操作');
        }

        if ($action === 'approve') {
            $app->update([
                'review_status' => 'approved',
                'status' => 1,
                'reviewer_id' => $data['reviewer_id'] ?? null,
                'review_time' => now(),
                'review_note' => null,
            ]);

            $firstVersion = MarketAppVersion::where('app_id', $app->app_id)
                ->orderBy('create_time', 'asc')
                ->first();
            if ($firstVersion && $firstVersion->status != 1) {
                $firstVersion->update(['status' => 1]);
                $app->update(['latest_version' => $firstVersion->version]);
            }
        } else {
            $app->update([
                'review_status' => 'rejected',
                'reviewer_id' => $data['reviewer_id'] ?? null,
                'review_time' => now(),
                'review_note' => $data['review_note'] ?? '',
            ]);
        }

        return ApiResponse::success($app->load('category'), $action === 'approve' ? '审核通过' : '已拒绝');
    }

    public function getPendingApps(array $params = []): array
    {
        $query = MarketApp::with('category')->where('review_status', 'pending')->orderBy('id', 'asc');

        $perPage = $params['per_page'] ?? 15;
        $paginator = $query->paginate($perPage);

        return ApiResponse::paginate($paginator);
    }

    public function submitApp(int $developerId, array $data): array
    {
        if (MarketApp::where('app_id', $data['app_id'])->exists()) {
            return ApiResponse::error(50005, '应用ID已存在');
        }

        if (MarketApp::where('name', $data['name'])->exists()) {
            return ApiResponse::error(50005, '应用名称已存在');
        }

        $appData = [
            'app_id' => $data['app_id'],
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'author' => $data['author'] ?? '',
            'author_url' => $data['author_url'] ?? '',
            'icon' => $data['icon'] ?? '',
            'category_id' => $data['category_id'] ?? null,
            'latest_version' => $data['version'] ?? null,
            'cmspro_require' => $data['cmspro_require'] ?? '',
            'price' => $data['price'] ?? 0,
            'status' => 0,
            'is_featured' => 0,
            'review_status' => 'pending',
            'developer_id' => $developerId,
            'screenshots' => $data['screenshots'] ?? [],
        ];

        $app = MarketApp::create($appData);

        if (!empty($data['version'])) {
            $versionData = [
                'app_id' => $app->app_id,
                'version' => $data['version'],
                'changelog' => $data['changelog'] ?? '',
                'php_require' => $data['php_require'] ?? '',
                'cmspro_require' => $data['cmspro_require'] ?? '',
                'status' => 0,
            ];

            if (!empty($data['temp_path'])) {
                $versionData = $this->movePackageToStorage($data['temp_path'], $app->app_id, $data['version'], $versionData);
            }

            MarketAppVersion::create($versionData);
        }

        return ApiResponse::success($app->load('category'), '提交成功，等待审核');
    }

    public function getDeveloperApps(int $developerId): array
    {
        $developer = MarketDeveloper::find($developerId);
        $apps = MarketApp::with('category')
            ->where('developer_id', $developerId)
            ->orderBy('id', 'desc')
            ->get();

        return ApiResponse::success([
            'developer' => $developer,
            'items' => $apps,
        ]);
    }

    public function resubmitApp(int $id, int $developerId, array $data): array
    {
        $app = MarketApp::where('id', $id)->where('developer_id', $developerId)->first();
        if (!$app) {
            return ApiResponse::error(50006, '应用不存在');
        }

        if ($app->review_status !== 'rejected') {
            return ApiResponse::error(50007, '只有被拒绝的应用可以重新提交');
        }

        $updateData = ['review_status' => 'pending', 'review_note' => null];
        $fields = ['name', 'description', 'author', 'author_url', 'icon', 'category_id', 'cmspro_require', 'price', 'screenshots', 'platform_rate'];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = $data[$field];
            }
        }
        // 兼容前端传入的 'free' 字符串，转换为 0
        if (isset($updateData['price']) && !is_numeric($updateData['price'])) {
            $updateData['price'] = 0;
        }

        // 对比新旧截图列表，物理删除被移除的截图附件
        if (array_key_exists('screenshots', $updateData)) {
            $oldScreenshots = $app->screenshots ?? [];
            $newScreenshots = $updateData['screenshots'] ?? [];
            $removedUrls = array_diff($oldScreenshots, $newScreenshots);
            $this->deleteScreenshotAttachments($removedUrls);
        }

        $app->update($updateData);

        return ApiResponse::success($app->load('category'), '重新提交成功');
    }

    public function updateDeveloperApp(int $id, int $developerId, array $data): array
    {
        $app = MarketApp::where('id', $id)->where('developer_id', $developerId)->first();
        if (!$app) {
            return ApiResponse::error(50006, '应用不存在或无权操作');
        }

        if ($app->review_status !== 'approved') {
            return ApiResponse::error(50007, '只有已通过审核的应用可以编辑');
        }

        $updateData = [];
        $fields = ['name', 'description', 'author', 'author_url', 'icon', 'category_id', 'cmspro_require', 'price', 'platform_rate', 'screenshots'];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = $data[$field];
            }
        }
        // 兼容前端传入的 'free' 字符串，转换为 0
        if (isset($updateData['price']) && !is_numeric($updateData['price'])) {
            $updateData['price'] = 0;
        }

        // 对比新旧截图列表，物理删除被移除的截图附件
        if (array_key_exists('screenshots', $updateData)) {
            $oldScreenshots = $app->screenshots ?? [];
            $newScreenshots = $updateData['screenshots'] ?? [];
            $removedUrls = array_diff($oldScreenshots, $newScreenshots);
            $this->deleteScreenshotAttachments($removedUrls);
        }

        $app->update($updateData);

        return ApiResponse::success($app->load('category'), '更新成功');
    }

    public function getDevelopers(array $params): array
    {
        $query = MarketDeveloper::withCount('apps')->orderBy('id', 'desc');

        if (!empty($params['keyword'])) {
            $query->where(function ($q) use ($params) {
                $q->where('username', 'like', "%{$params['keyword']}%")
                    ->orWhere('email', 'like', "%{$params['keyword']}%")
                    ->orWhere('company', 'like', "%{$params['keyword']}%");
            });
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', intval($params['status']));
        }

        $perPage = intval($params['limit'] ?? $params['per_page'] ?? 15);
        $page = intval($params['page'] ?? 1);
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return ApiResponse::paginate($paginator);
    }

    public function getDeveloper(int $id): array
    {
        $developer = MarketDeveloper::withCount('apps')->find($id);

        if (!$developer) {
            return ApiResponse::error(50006, '开发者不存在');
        }

        return ApiResponse::success($developer);
    }

    public function updateDeveloper(int $id, array $data): array
    {
        $developer = MarketDeveloper::find($id);

        if (!$developer) {
            return ApiResponse::error(50006, '开发者不存在');
        }

        $updateData = [];
        $fields = ['real_name', 'phone', 'company', 'status'];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = $data[$field];
            }
        }

        $developer->update($updateData);

        return ApiResponse::success($developer, '更新成功');
    }

    public function destroyDeveloper(int $id): array
    {
        $developer = MarketDeveloper::find($id);

        if (!$developer) {
            return ApiResponse::error(50006, '开发者不存在');
        }

        if ($developer->apps()->exists()) {
            return ApiResponse::error(50007, '该开发者下存在应用，不可删除');
        }

        $developer->delete();

        return ApiResponse::success(null, '删除成功');
    }

    public function resetDeveloperPassword(int $id, string $newPassword): array
    {
        $developer = MarketDeveloper::find($id);

        if (!$developer) {
            return ApiResponse::error(50006, '开发者不存在');
        }

        $developer->update(['password' => $newPassword]);

        return ApiResponse::success(null, '密码重置成功');
    }

    /**
     * 物理删除被移除的截图附件文件及数据库记录
     *
     * @param array $removedUrls 被移除的截图URL列表
     */
    private function deleteScreenshotAttachments(array $removedUrls): void
    {
        if (empty($removedUrls)) {
            return;
        }

        foreach ($removedUrls as $url) {
            if (empty($url)) {
                continue;
            }

            // 通过URL查找附件记录，删除物理文件和数据库记录
            $attachment = Attachment::where('url', $url)->first();
            if ($attachment) {
                if (Storage::disk($attachment->disk)->exists($attachment->path)) {
                    Storage::disk($attachment->disk)->delete($attachment->path);
                }
                $attachment->delete();
            }
        }
    }
}
