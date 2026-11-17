<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Services\AttachmentService;
use App\Services\ChunkUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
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

    /** 本次测试创建的分片会话 upload_id，tearDown 只删这些目录 */
    protected array $createdSessions = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = AdminUser::create([
            'username' => 'admin',
            'password' => Hash::make('password'),
            'name' => '测试管理员',
            'status' => 1,
        ]);

        $this->seedUploadConfig();
    }

    protected function tearDown(): void
    {
        // 只清理本测试自己创建的会话目录：storage_path() 指向真实站点目录，
        // 整体删除 upload-chunks 会抹掉线上用户正在进行的分片上传会话
        foreach ($this->createdSessions as $uploadId) {
            File::deleteDirectory(storage_path('app/upload-chunks/'.$uploadId));
        }

        // 清理已入库的真实附件文件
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

    /**
     * 分片根目录当前子项快照（已排序归一化）；根目录不存在时返回空数组
     *
     * 刻意不接受路径参数：根目录是唯一有意义的快照对象，
     * 传入会话子目录会让「零残留」断言失去意义。
     */
    protected function chunkRootEntries(): array
    {
        $root = storage_path('app/upload-chunks');
        if (! is_dir($root)) {
            return [];
        }

        $entries = scandir($root);
        sort($entries);

        return $entries;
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

        // 类型上限必须严格区分：图片档位低于文件档位，防止上限表倒挂或全部退化为同一值
        $this->assertLessThan($file, $image);
    }

    public function test_chunk_size_PHP无限制时取兜底值与类型上限的较小者(): void
    {
        // post_max_size / upload_max_filesize 属 PERDIR 指令，运行期 ini_set 无效（实测返回 false），
        // 故用匿名子类注入 phpLimitBytes() 返回「无限制」（0），真正覆盖 FALLBACK_CHUNK_MB 分支
        $service = new class(app(AttachmentService::class)) extends ChunkUploadService {
            protected function phpLimitBytes(): array
            {
                return [0, 0];
            }
        };

        // 兜底 8MB 与类型上限取小：video 上限 4MB、image 上限 2MB
        $this->assertSame(4 * 1048576, $service->calculateChunkSize('video'));
        $this->assertSame(2 * 1048576, $service->calculateChunkSize('image'));
    }

    public function test_init_拒绝非法文件标识(): void
    {
        $identifier = '../../etc/passwd';
        $before = $this->chunkRootEntries();

        $result = $this->service()->init('demo.mp4', 1048576, $identifier);

        $this->assertSame(40201, $result['code']);
        $this->assertSame('分片初始化参数不合法', $result['message']);
        // 穿越字符串不可拼进路径断言：拼接后会被规范化并逃逸出分片根目录，成为永真断言。
        // 改为比对根目录子项快照，任何残留（含根目录被新建）都会被捕获
        $this->assertSame($before, $this->chunkRootEntries());
    }

    public function test_init_文件标识长度与字符集边界(): void
    {
        // 长度下界之外：15 / 65 位一律拒绝（防 {16,64} 被放宽或去掉上界）
        foreach ([15, 65] as $len) {
            $result = $this->service()->init('demo.mp4', 1048576, str_repeat('a', $len));
            $this->assertSame(40201, $result['code'], "长度 {$len} 应被拒绝");
        }

        // 长度边界之内：16 / 64 位须越过标识校验（1MB 小于分片大小，走 use_chunk=false）
        foreach ([16, 64] as $len) {
            $result = $this->service()->init('demo.mp4', 1048576, str_repeat('a', $len));
            $this->assertNotSame(40201, $result['code'], "长度 {$len} 应通过标识校验");
        }

        // 字符集：大写十六进制、非十六进制字母、含路径分隔符一律拒绝
        $illegal = [
            strtoupper(str_repeat('a', 32)),
            str_repeat('g', 32),
            str_repeat('a', 31).'/',
        ];
        foreach ($illegal as $identifier) {
            $result = $this->service()->init('demo.mp4', 1048576, $identifier);
            $this->assertSame(40201, $result['code'], "标识 {$identifier} 应被拒绝");
        }
    }

    public function test_init_小文件走单请求通道且不留目录(): void
    {
        // 取「恰好等于分片大小」的边界值：若 init 里的 $size <= $chunkSize 被改成 <，
        // 本用例会落到会话创建分支而失败，从而锁死「不创建任何目录、不写 meta.json」这条要求
        $chunkSize = $this->service()->calculateChunkSize('video');
        $before = $this->chunkRootEntries();

        $result = $this->service()->init('demo.mp4', $chunkSize, $this->fakeIdentifier('6'));

        $this->assertSame(0, $result['code']);
        $this->assertSame(['use_chunk' => false], $result['data']);
        $this->assertSame($before, $this->chunkRootEntries());
    }

    public function test_init_拒绝白名单外扩展名且不留目录(): void
    {
        $identifier = $this->fakeIdentifier('1');
        $result = $this->service()->init('virus.exe', 1048576, $identifier);

        $this->assertSame(40201, $result['code']);
        $this->assertStringContainsString('不支持的文件类型', $result['message']);
        $this->assertDirectoryDoesNotExist(storage_path('app/upload-chunks/'.$identifier));
    }

    public function test_init_拒绝无扩展名文件(): void
    {
        $result = $this->service()->init('README', 1048576, $this->fakeIdentifier('2'));

        $this->assertSame(40201, $result['code']);
    }

    public function test_init_拒绝超过类型限额的文件且不留目录(): void
    {
        // 图片限额 5120KB = 5MB，构造 6MB
        $identifier = $this->fakeIdentifier('3');
        $result = $this->service()->init('big.png', 6 * 1048576, $identifier);

        $this->assertSame(40201, $result['code']);
        $this->assertStringContainsString('文件大小超过限制', $result['message']);
        // 断言具体数值：image 限额 5120KB → round(5120/1024, 1) = 5，锁死 KB→MB 换算
        $this->assertStringContainsString('（最大 5MB）', $result['message']);
        $this->assertDirectoryDoesNotExist(storage_path('app/upload-chunks/'.$identifier));
    }

    public function test_init_拒绝非法体积(): void
    {
        $result = $this->service()->init('demo.mp4', 0, $this->fakeIdentifier('4'));

        $this->assertSame(40201, $result['code']);
    }

    public function test_init_类型限额为0时不限制文件大小(): void
    {
        // 规格 4.1：限额为 0 表示不限制。将视频限额改为 0 后，500MB 文件不得因大小被拒
        DB::table('config_items')
            ->where('code', 'upload_video_max_size')
            ->update(['value' => '0', 'update_time' => now()->format('Y-m-d H:i:s')]);

        // getUploadConfig() 的缓存挂在 AttachmentService 实例上，而容器未将其注册为单例，
        // 每次 service() 都解析出全新实例，因此这里读到的必然是更新后的 0，无需清缓存
        $result = $this->service()->init('movie.mp4', 500 * 1048576, $this->fakeIdentifier('5'));

        // 40201 在本用例中只可能来自大小超限（标识合法、mp4 在白名单内）
        $this->assertNotSame(40201, $result['code']);
        $this->assertStringNotContainsString('文件大小超过限制', $result['message']);
    }
}
