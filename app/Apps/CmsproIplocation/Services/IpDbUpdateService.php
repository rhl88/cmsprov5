<?php

namespace App\Apps\CmsproIplocation\Services;

use App\Apps\CmsproIplocation\Czdb\DbSearcher;
use App\Models\ConfigItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

/**
 * IP库更新服务
 *
 * 支持本地上传和URL下载两种方式更新CZDB数据库文件。
 */
class IpDbUpdateService
{
    /**
     * IP库存储目录
     */
    protected string $dbDir;

    public function __construct()
    {
        $this->dbDir = storage_path('app/ipdb');
    }

    /**
     * 获取IP库文件状态信息
     */
    public function getDbStatus(): array
    {
        $v4Path = $this->dbDir . '/cz88_public_v4.czdb';
        $v6Path = $this->dbDir . '/cz88_public_v6.czdb';

        return [
            'v4' => $this->getFileStatus($v4Path),
            'v6' => $this->getFileStatus($v6Path),
            'db_dir' => $this->dbDir,
            'db_dir_writable' => is_writable($this->dbDir),
        ];
    }

    /**
     * 通过上传ZIP压缩包更新IP库
     *
     * 上传ZIP压缩包，解压后自动识别并更新cz88_public_v4.czdb和cz88_public_v6.czdb。
     *
     * @param UploadedFile $file 上传的ZIP压缩包
     * @return array{success: bool, message: string}
     */
    public function updateByUpload(UploadedFile $file): array
    {
        $this->ensureDbDir();

        try {
            // 验证文件扩展名
            $ext = strtolower($file->getClientOriginalExtension());
            if ($ext !== 'zip') {
                return ['success' => false, 'message' => '文件格式错误，仅支持ZIP压缩包'];
            }

            // 验证密钥
            $key = $this->getConfigValue('db_key', '');
            if (empty($key)) {
                return ['success' => false, 'message' => '请先在设置中配置数据库密钥'];
            }

            // 解压ZIP文件
            $extractDir = $this->dbDir . '/update_temp';
            $this->cleanTempDir($extractDir);

            $extractResult = $this->extractZip($file->getPathname(), $extractDir);
            if (!$extractResult['success']) {
                $this->cleanTempDir($extractDir);
                return ['success' => false, 'message' => $extractResult['message']];
            }

            // 查找并验证czdb文件
            $updatedFiles = [];
            $czdbFiles = [
                'cz88_public_v4.czdb',
                'cz88_public_v6.czdb',
            ];

            foreach ($czdbFiles as $czdbFile) {
                $foundFile = $this->findFileInDir($extractDir, $czdbFile);
                if ($foundFile === null) {
                    continue;
                }

                // 根据文件名判断数据库类型
                $fileDbType = str_contains($czdbFile, '_v6.') ? 'v6' : 'v4';

                // 验证文件
                $validation = $this->validateCzdbFile($foundFile, $key, $fileDbType);
                if (!$validation['valid']) {
                    $this->cleanTempDir($extractDir);
                    return ['success' => false, 'message' => "{$czdbFile} 验证失败：{$validation['message']}"];
                }

                // 备份旧文件
                $targetPath = $this->dbDir . '/' . $czdbFile;
                $this->backupOldFile($targetPath);

                // 复制新文件
                if (!copy($foundFile, $targetPath)) {
                    $this->cleanTempDir($extractDir);
                    return ['success' => false, 'message' => "{$czdbFile} 替换失败"];
                }

                $updatedFiles[] = $czdbFile;
            }

            // 清理解压临时目录
            $this->cleanTempDir($extractDir);

            if (empty($updatedFiles)) {
                return ['success' => false, 'message' => '压缩包中未找到有效的czdb文件'];
            }

            Log::info('IP库更新成功（上传方式）', [
                'updated_files' => $updatedFiles,
            ]);

            $fileList = implode('、', $updatedFiles);
            return ['success' => true, 'message' => "IP库更新成功，已更新：{$fileList}"];
        } catch (\Throwable $e) {
            Log::error('IP库上传更新失败', [
                'error' => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => '更新失败：' . $e->getMessage()];
        }
    }

    /**
     * 通过URL下载ZIP压缩包更新IP库
     *
     * 下载ZIP压缩包，解压后自动识别并更新cz88_public_v4.czdb和cz88_public_v6.czdb。
     *
     * @param string $url 下载URL（ZIP压缩包地址）
     * @return array{success: bool, message: string}
     */
    public function updateByUrl(string $url): array
    {
        $this->ensureDbDir();

        try {
            // 验证URL格式
            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                return ['success' => false, 'message' => 'URL格式无效'];
            }

            // 验证密钥
            $key = $this->getConfigValue('db_key', '');
            if (empty($key)) {
                return ['success' => false, 'message' => '请先在设置中配置数据库密钥'];
            }

            // 下载ZIP文件到临时路径
            $tempZipPath = $this->dbDir . '/update_temp.zip';
            $downloadResult = $this->downloadFile($url, $tempZipPath);

            if (!$downloadResult['success']) {
                return ['success' => false, 'message' => $downloadResult['message']];
            }

            // 解压ZIP文件
            $extractDir = $this->dbDir . '/update_temp';
            $extractResult = $this->extractZip($tempZipPath, $extractDir);

            // 清理ZIP临时文件
            @unlink($tempZipPath);

            if (!$extractResult['success']) {
                $this->cleanTempDir($extractDir);
                return ['success' => false, 'message' => $extractResult['message']];
            }

            // 查找并验证czdb文件
            $updatedFiles = [];
            $czdbFiles = [
                'cz88_public_v4.czdb',
                'cz88_public_v6.czdb',
            ];

            foreach ($czdbFiles as $czdbFile) {
                $foundFile = $this->findFileInDir($extractDir, $czdbFile);
                if ($foundFile === null) {
                    continue;
                }

                // 根据文件名判断数据库类型
                $fileDbType = str_contains($czdbFile, '_v6.') ? 'v6' : 'v4';

                // 验证文件
                $validation = $this->validateCzdbFile($foundFile, $key, $fileDbType);
                if (!$validation['valid']) {
                    $this->cleanTempDir($extractDir);
                    return ['success' => false, 'message' => "{$czdbFile} 验证失败：{$validation['message']}"];
                }

                // 备份旧文件
                $targetPath = $this->dbDir . '/' . $czdbFile;
                $this->backupOldFile($targetPath);

                // 复制新文件
                if (!copy($foundFile, $targetPath)) {
                    $this->cleanTempDir($extractDir);
                    return ['success' => false, 'message' => "{$czdbFile} 替换失败"];
                }

                $updatedFiles[] = $czdbFile;
            }

            // 清理解压临时目录
            $this->cleanTempDir($extractDir);

            if (empty($updatedFiles)) {
                return ['success' => false, 'message' => '压缩包中未找到有效的czdb文件'];
            }

            Log::info('IP库更新成功（URL下载方式）', [
                'url' => $url,
                'updated_files' => $updatedFiles,
            ]);

            $fileList = implode('、', $updatedFiles);
            return ['success' => true, 'message' => "IP库更新成功，已更新：{$fileList}"];
        } catch (\Throwable $e) {
            Log::error('IP库URL下载更新失败', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => '更新失败：' . $e->getMessage()];
        }
    }

    /**
     * 解压ZIP文件到指定目录
     */
    protected function extractZip(string $zipPath, string $extractDir): array
    {
        if (!class_exists('ZipArchive')) {
            return ['success' => false, 'message' => '服务器未安装ZipArchive扩展，无法解压ZIP文件'];
        }

        $zip = new \ZipArchive();
        $openResult = $zip->open($zipPath);

        if ($openResult !== true) {
            return ['success' => false, 'message' => '无法打开ZIP文件，错误码：' . $openResult];
        }

        if (!is_dir($extractDir)) {
            @mkdir($extractDir, 0755, true);
        }

        if (!$zip->extractTo($extractDir)) {
            $zip->close();
            return ['success' => false, 'message' => 'ZIP文件解压失败'];
        }

        $zip->close();
        return ['success' => true, 'message' => ''];
    }

    /**
     * 在目录中递归查找指定文件名
     */
    protected function findFileInDir(string $dir, string $fileName): ?string
    {
        // 先在根目录查找
        $rootPath = $dir . '/' . $fileName;
        if (file_exists($rootPath)) {
            return $rootPath;
        }

        // 递归查找子目录
        $items = scandir($dir);
        if ($items === false) {
            return null;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $itemPath = $dir . '/' . $item;
            if (is_dir($itemPath)) {
                $found = $this->findFileInDir($itemPath, $fileName);
                if ($found !== null) {
                    return $found;
                }
            } elseif ($item === $fileName) {
                return $itemPath;
            }
        }

        return null;
    }

    /**
     * 清理临时目录
     */
    protected function cleanTempDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $itemPath = $dir . '/' . $item;
            if (is_dir($itemPath)) {
                $this->cleanTempDir($itemPath);
            } else {
                @unlink($itemPath);
            }
        }

        @rmdir($dir);
    }

    /**
     * 删除指定IP库文件
     */
    public function deleteDb(string $dbType): array
    {
        if (!in_array($dbType, ['v4', 'v6'])) {
            return ['success' => false, 'message' => '无效的数据库类型'];
        }

        $fileName = $dbType === 'v4' ? 'cz88_public_v4.czdb' : 'cz88_public_v6.czdb';
        $filePath = $this->dbDir . '/' . $fileName;

        if (!file_exists($filePath)) {
            return ['success' => false, 'message' => '文件不存在'];
        }

        // 备份后删除
        $this->backupOldFile($filePath);

        if (@unlink($filePath)) {
            return ['success' => true, 'message' => '删除成功'];
        }

        return ['success' => false, 'message' => '删除失败'];
    }

    /**
     * 验证CZDB文件是否可用
     *
     * @param string $filePath 文件路径
     * @param string $key      解密密钥
     * @param string $dbType   数据库类型：v4 或 v6
     */
    protected function validateCzdbFile(string $filePath, string $key, string $dbType = 'v4'): array
    {
        if (!file_exists($filePath)) {
            return ['valid' => false, 'message' => '文件不存在'];
        }

        if (filesize($filePath) < 100) {
            return ['valid' => false, 'message' => '文件过小，可能已损坏'];
        }

        try {
            $db = new DbSearcher($filePath, DbSearcher::QUERY_TYPE_BTREE, $key);
            $testIp = $dbType === 'v6' ? '2001:4860:4860::8888' : '8.8.8.8';
            $result = $db->search($testIp);
            $db->close();

            // IPv6库查询结果可能为空（某些地址无数据），只要不抛异常即视为文件有效
            return ['valid' => true, 'message' => ''];
        } catch (\Throwable $e) {
            return ['valid' => false, 'message' => '文件验证失败：' . $e->getMessage()];
        }
    }

    /**
     * 下载远程文件
     */
    protected function downloadFile(string $url, string $savePath): array
    {
        try {
            $client = new \GuzzleHttp\Client([
                'timeout' => 120,
                'connect_timeout' => 10,
                'verify' => false,
            ]);

            $response = $client->get($url, [
                'sink' => $savePath,
            ]);

            $statusCode = $response->getStatusCode();
            if ($statusCode !== 200) {
                @unlink($savePath);
                return ['success' => false, 'message' => "下载失败，HTTP状态码：{$statusCode}"];
            }

            if (!file_exists($savePath) || filesize($savePath) < 100) {
                @unlink($savePath);
                return ['success' => false, 'message' => '下载的文件无效'];
            }

            return ['success' => true, 'message' => ''];
        } catch (\Throwable $e) {
            @unlink($savePath);
            return ['success' => false, 'message' => '下载失败：' . $e->getMessage()];
        }
    }

    /**
     * 备份旧文件
     */
    protected function backupOldFile(string $filePath): void
    {
        if (!file_exists($filePath)) {
            return;
        }

        $backupDir = $this->dbDir . '/backup';
        if (!is_dir($backupDir)) {
            @mkdir($backupDir, 0755, true);
        }

        $basename = basename($filePath, '.czdb');
        $backupPath = $backupDir . '/' . $basename . '_' . date('Ymd_His') . '.czdb.bak';

        @copy($filePath, $backupPath);

        // 清理超过3个的旧备份
        $this->cleanOldBackups($backupDir, $basename);
    }

    /**
     * 清理旧备份文件，只保留最近3个
     */
    protected function cleanOldBackups(string $backupDir, string $basename): void
    {
        $pattern = $backupDir . '/' . $basename . '_*.czdb.bak';
        $backups = glob($pattern);

        if ($backups === false || count($backups) <= 3) {
            return;
        }

        // 按修改时间排序，最旧的在前
        usort($backups, function ($a, $b) {
            return filemtime($a) - filemtime($b);
        });

        // 删除多余的旧备份
        $toDelete = array_slice($backups, 0, count($backups) - 3);
        foreach ($toDelete as $file) {
            @unlink($file);
        }
    }

    /**
     * 确保数据库目录存在
     */
    protected function ensureDbDir(): void
    {
        if (!is_dir($this->dbDir)) {
            mkdir($this->dbDir, 0755, true);
        }
    }

    /**
     * 获取单个文件的状态信息
     */
    protected function getFileStatus(string $filePath): array
    {
        if (!file_exists($filePath)) {
            return [
                'exists' => false,
                'size' => 0,
                'size_human' => '-',
                'update_time' => '-',
            ];
        }

        $size = filesize($filePath);
        $mtime = filemtime($filePath);

        return [
            'exists' => true,
            'size' => $size,
            'size_human' => $this->formatFileSize($size),
            'update_time' => date('Y-m-d H:i:s', $mtime),
        ];
    }

    /**
     * 格式化文件大小
     */
    protected function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }

    /**
     * 从数据库读取配置值
     */
    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_iplocation_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
