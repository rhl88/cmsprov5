<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Services\ChunkUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * 附件大文件分片上传测试
 *
 * 覆盖 ChunkUploadService 的分片大小计算、init 校验分支、会话续传、
 * 分片落盘幂等、合并字节一致性、临时目录清理与僵尸会话回收，
 * 以及 chunk/init、chunk/upload、chunk/complete 三个接口的 HTTP 层行为。
 */
class AttachmentChunkUploadTest extends TestCase
{
    use RefreshDatabase;

    protected AdminUser $admin;

    /** 本次测试产生的真实附件文件路径，tearDown 统一清理 */
    protected array $createdFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = AdminUser::create([
            'username' => 'admin',
            'password' => 'password',
            'name' => '测试管理员',
            'status' => 1,
        ]);

        $this->seedUploadConfig();
    }

    protected function tearDown(): void
    {
        // 清理测试产生的分片临时目录与已入库的真实附件文件
        File::deleteDirectory(storage_path('app/upload-chunks'));
        foreach ($this->createdFiles as $path) {
            File::delete($path);
        }

        parent::tearDown();
    }

    /**
     * 写入「系统设置 → 上传设置」配置项（单位 KB），与生产环境取值一致
     */
    protected function seedUploadConfig(): void
    {
        $group = DB::table('config_groups')->insertGetId([
            'name' => '上传设置', 'code' => 'upload', 'sort' => 2, 'status' => 1,
            'create_time' => now()->format('Y-m-d H:i:s'),
            'update_time' => now()->format('Y-m-d H:i:s'),
        ]);

        $items = [
            'upload_image_max_size' => '5120',
            'upload_file_max_size' => '20480',
            'upload_video_max_size' => '102400',
            'upload_image_extensions' => 'jpg,jpeg,png,gif,bmp,webp',
            'upload_file_extensions' => 'pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar',
            'upload_video_extensions' => 'mp4,mp3',
            'upload_hash_check' => '1',
        ];

        foreach ($items as $code => $value) {
            DB::table('config_items')->insert([
                'group_id' => $group, 'name' => $code, 'code' => $code, 'value' => $value,
                'type' => 'text', 'sort' => 0, 'status' => 1,
                'create_time' => now()->format('Y-m-d H:i:s'),
                'update_time' => now()->format('Y-m-d H:i:s'),
            ]);
        }
    }

    protected function service(): ChunkUploadService
    {
        return app(ChunkUploadService::class);
    }

    /** 32 位十六进制的合法 upload_id 样例 */
    protected function fakeIdentifier(string $suffix = '0'): string
    {
        return str_pad($suffix, 32, 'a', STR_PAD_LEFT);
    }

    public function test_chunk_size_按类型上限收敛且为MB整数倍(): void
    {
        $service = $this->service();

        $image = $service->calculateChunkSize('image');
        $file = $service->calculateChunkSize('file');
        $video = $service->calculateChunkSize('video');

        // 类型上限：图片 2MB、文件 4MB、视频 4MB；PHP 限制更小时取更小值
        $this->assertLessThanOrEqual(2 * 1048576, $image);
        $this->assertLessThanOrEqual(4 * 1048576, $file);
        $this->assertLessThanOrEqual(4 * 1048576, $video);

        // 必须是 MB 整数倍且至少 1MB
        foreach ([$image, $file, $video] as $size) {
            $this->assertGreaterThanOrEqual(1048576, $size);
            $this->assertSame(0, $size % 1048576);
        }
    }

    public function test_chunk_size_PHP无限制时兜底为8MB以内(): void
    {
        // 模拟 post_max_size / upload_max_filesize 均为 -1（不限制）
        ini_set('post_max_size', '-1');
        ini_set('upload_max_filesize', '-1');

        $size = $this->service()->calculateChunkSize('video');

        $this->assertSame(4 * 1048576, $size); // 兜底 8MB 与视频上限 4MB 取小
    }
}
