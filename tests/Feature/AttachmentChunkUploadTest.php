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

    /**
     * 32 位十六进制的合法 upload_id 样例
     *
     * 用 '0' 右对齐填充而非 str_pad(..., 'a', STR_PAD_LEFT)：后者会让 'a' 与 'aa'、
     * '1' 与 'a1' 生成完全相同的标识，任务不断追加用例后必然出现跨用例共用同一
     * 真实磁盘目录的串扰。'0' 同属十六进制字符集，不影响标识合法性。
     */
    protected function fakeIdentifier(string $suffix = '0'): string
    {
        return substr(str_repeat('0', 32).$suffix, -32);
    }

    /**
     * 登记一个「本用例会真实建目录」的会话标识，tearDown 负责清理
     *
     * 存入 basename() 而非原值：即便将来误把穿越字符串登记进来，
     * 清理动作也只会在分片根目录内生效，不会删到根目录之外。
     */
    protected function trackSession(string $uploadId): string
    {
        $this->createdSessions[] = basename($uploadId);

        return $uploadId;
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

    /**
     * 建目录并写入一份结构合法的会话 meta.json
     *
     * 僵尸回收只依据 ts 判定，其余字段对断言无影响，故固定为最小合法值，
     * 避免每个用例重复十几行 json_encode。$ts 传 null 表示「当前时间」（未过期）。
     */
    protected function writeSessionMeta(string $dir, string $identifier, ?string $ts = null): void
    {
        File::makeDirectory($dir, 0755, true, true);
        File::put($dir.'/meta.json', json_encode([
            'name' => 'movie.mp4', 'size' => 100, 'identifier' => $identifier,
            'total_chunks' => 1, 'chunk_size' => 100, 'category' => 'video',
            'ts' => $ts ?? now()->format('Y-m-d H:i:s'),
        ]));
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
            $this->assertSame(0, $result['code'], "长度 {$len} 应通过标识校验");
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
        $identifier = $this->trackSession($this->fakeIdentifier('5'));
        $chunkSize = $this->service()->calculateChunkSize('video');

        // 500MB 远超分片大小 → 会真实创建会话目录，故上方必须 trackSession 登记，
        // 否则 tearDown 不会清理，残留会落在真实站点目录里
        $result = $this->service()->init('movie.mp4', 500 * 1048576, $identifier);

        $this->assertSame(0, $result['code']);
        $this->assertTrue($result['data']['use_chunk']);
        $this->assertSame((int) ceil(500 * 1048576 / $chunkSize), $result['data']['total_chunks']);
    }

    public function test_init_大文件创建会话并返回权威片数(): void
    {
        $identifier = $this->trackSession($this->fakeIdentifier('7'));
        $chunkSize = $this->service()->calculateChunkSize('video');
        $size = $chunkSize * 3 + 12345;   // 3 片整 + 余数 → 4 片

        $result = $this->service()->init('movie.mp4', $size, $identifier);

        $this->assertSame(0, $result['code']);
        $this->assertTrue($result['data']['use_chunk']);
        $this->assertSame($identifier, $result['data']['upload_id']);
        $this->assertSame($chunkSize, $result['data']['chunk_size']);
        $this->assertSame(4, $result['data']['total_chunks']);
        $this->assertSame([], $result['data']['uploaded']);

        $dir = storage_path('app/upload-chunks/'.$identifier);
        $this->assertDirectoryExists($dir);

        $meta = json_decode(File::get($dir.'/meta.json'), true);
        $this->assertSame('movie.mp4', $meta['name']);
        $this->assertSame($size, $meta['size']);
        $this->assertSame('video', $meta['category']);
        $this->assertSame(4, $meta['total_chunks']);
        // 日期时间规范：Y-m-d H:i:s，禁止 ISO 8601
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $meta['ts']);
    }

    public function test_init_重复初始化返回已收分片实现续传(): void
    {
        $identifier = $this->trackSession($this->fakeIdentifier('8'));
        $chunkSize = $this->service()->calculateChunkSize('video');
        $size = $chunkSize * 12;   // 12 片，才有 10 号片可用于锁死数值序
        $dir = storage_path('app/upload-chunks/'.$identifier);

        $this->service()->init('movie.mp4', $size, $identifier);
        // 刻意选 2 与 10：glob 按字符串序返回，'10.part' 排在 '2.part' 之前（已实测），
        // 去掉 scanUploaded 里的 sort() 就会得到 [10, 2] 而非 [2, 10]。
        // scanUploaded 只读文件名，故分片内容写 1 字节即可，避免无谓的 MB 级磁盘 I/O
        File::put($dir.'/10.part', 'x');
        File::put($dir.'/2.part', 'x');

        $result = $this->service()->init('movie.mp4', $size, $identifier);

        $this->assertSame([2, 10], $result['data']['uploaded']);
        $this->assertSame(12, $result['data']['total_chunks']);
    }

    public function test_init_同名标识但体积不一致时重建会话(): void
    {
        $identifier = $this->trackSession($this->fakeIdentifier('9'));
        $chunkSize = $this->service()->calculateChunkSize('video');
        $dir = storage_path('app/upload-chunks/'.$identifier);

        $this->service()->init('movie.mp4', $chunkSize * 4, $identifier);
        File::put($dir.'/0.part', str_repeat('a', $chunkSize));

        // 换了内容但哈希碰撞出同一 identifier：size 不同 → 必须作废旧分片
        $result = $this->service()->init('movie.mp4', $chunkSize * 5, $identifier);

        $this->assertSame(5, $result['data']['total_chunks']);
        $this->assertSame([], $result['data']['uploaded']);
        $this->assertFileDoesNotExist($dir.'/0.part');
    }

    public function test_init_清理超过24小时的僵尸会话(): void
    {
        $staleId = $this->trackSession($this->fakeIdentifier('a'));
        $freshId = $this->trackSession($this->fakeIdentifier('b'));
        $staleDir = storage_path('app/upload-chunks/'.$staleId);
        $freshDir = storage_path('app/upload-chunks/'.$freshId);

        $this->writeSessionMeta($staleDir, $staleId, now()->subHours(25)->format('Y-m-d H:i:s'));
        $this->writeSessionMeta($freshDir, $freshId);

        // 1KB 图片走 use_chunk=false 分支不建目录，仅用于触发 init 内的僵尸回收
        $this->service()->init('x.png', 1024, $this->fakeIdentifier('c'));

        $this->assertDirectoryDoesNotExist($staleDir);
        $this->assertDirectoryExists($freshDir);
    }

    public function test_init_回收缺少meta的孤儿目录(): void
    {
        $orphanId = $this->trackSession($this->fakeIdentifier('d'));
        $freshId = $this->trackSession($this->fakeIdentifier('e'));
        $orphanDir = storage_path('app/upload-chunks/'.$orphanId);
        $freshDir = storage_path('app/upload-chunks/'.$freshId);

        // 只建目录不写 meta.json：模拟「建目录成功但写 meta 前进程崩溃」留下的残骸。
        // 没有元信息就无法判断归属与年龄，必须当孤儿回收，否则会永久占用磁盘
        File::makeDirectory($orphanDir, 0755, true, true);
        $this->writeSessionMeta($freshDir, $freshId);

        $this->service()->init('x.png', 1024, $this->fakeIdentifier('f'));

        $this->assertDirectoryDoesNotExist($orphanDir);
        $this->assertDirectoryExists($freshDir);
    }

    public function test_init_回收ts不可解析的会话目录(): void
    {
        $brokenId = $this->trackSession($this->fakeIdentifier('a1'));
        $freshId = $this->trackSession($this->fakeIdentifier('a2'));
        $brokenDir = storage_path('app/upload-chunks/'.$brokenId);
        $freshDir = storage_path('app/upload-chunks/'.$freshId);

        // ts 写成不可解析文本：模拟写盘中断或旧版本遗留的 meta.json。
        // 读不出年龄就必须回收，否则这类目录永远触达不了 TTL 判定
        $this->writeSessionMeta($brokenDir, $brokenId, 'garbage');
        $this->writeSessionMeta($freshDir, $freshId);

        $this->service()->init('x.png', 1024, $this->fakeIdentifier('a3'));

        $this->assertDirectoryDoesNotExist($brokenDir);
        $this->assertDirectoryExists($freshDir);
    }

    public function test_isStaleSession_ts不可解析时无条件判定过期(): void
    {
        $brokenId = $this->trackSession($this->fakeIdentifier('a4'));
        $freshId = $this->trackSession($this->fakeIdentifier('a5'));
        $brokenDir = storage_path('app/upload-chunks/'.$brokenId);
        $freshDir = storage_path('app/upload-chunks/'.$freshId);

        $this->writeSessionMeta($brokenDir, $brokenId, 'garbage');
        $this->writeSessionMeta($freshDir, $freshId);

        // isStaleSession 是 protected 且需精确控制 deadline，故用匿名子类直接探测。
        // deadline 必须为 0：实测 PHP 8.3 松散比较会把 int 转成 bool，
        // false < 大正数 得 true（与显式守卫结论相同，变异不可见），
        // 而 false < 0 得 false——此时去掉 `$ts === false ||` 就会漏判为未过期
        $probe = new class(app(AttachmentService::class)) extends ChunkUploadService {
            public function stale(string $dir, int $deadline): bool
            {
                return $this->isStaleSession($dir, $deadline);
            }
        };

        $this->assertTrue($probe->stale($brokenDir, 0), 'ts 不可解析必须判定为过期');
        $this->assertFalse($probe->stale($freshDir, 0), 'ts 有效的目录不得误判为过期');
    }

    public function test_init_meta损坏的会话在再次初始化时被重建(): void
    {
        $identifier = $this->trackSession($this->fakeIdentifier('a6'));
        $dir = storage_path('app/upload-chunks/'.$identifier);
        $chunkSize = $this->service()->calculateChunkSize('video');

        // meta.json 被写坏成非法 JSON：init 不得因此崩溃，也不得复用目录内的旧分片，
        // 必须当作全新会话重建并重写 meta.json
        File::makeDirectory($dir, 0755, true, true);
        File::put($dir.'/meta.json', 'truncated');
        File::put($dir.'/0.part', 'x');

        $result = $this->service()->init('movie.mp4', $chunkSize * 2, $identifier);

        $this->assertSame(0, $result['code']);
        $this->assertSame([], $result['data']['uploaded']);
        $this->assertFileDoesNotExist($dir.'/0.part');

        $meta = json_decode(File::get($dir.'/meta.json'), true);
        $this->assertSame('movie.mp4', $meta['name']);
        $this->assertSame(2, $meta['total_chunks']);
    }

    public function test_readMeta_meta非数组时返回null(): void
    {
        $identifier = $this->trackSession($this->fakeIdentifier('a7'));
        $dir = storage_path('app/upload-chunks/'.$identifier);
        File::makeDirectory($dir, 0755, true, true);

        // 必须直接探测 readMeta：init 首行的 cleanupStale 会先把 meta 损坏的目录当僵尸
        // 删掉，readMeta 随后因文件不存在直接返回 null，is_array 守卫在集成路径上不可达
        $probe = new class(app(AttachmentService::class)) extends ChunkUploadService {
            public function read(string $uploadId): ?array
            {
                return $this->readMeta($uploadId);
            }
        };

        // 非法 JSON 与「合法 JSON 但为标量」两类损坏形态。缺了 is_array 守卫时，
        // 标量会被原样返回并撞上 ?array 返回类型抛 TypeError（实测 PHP 8.3），
        // 故本用例可捕获该变异；'[]' 属合法数组，交由 isSameSession 的字段比对兜住
        foreach (['truncated', '"oops"', '123'] as $corrupted) {
            File::put($dir.'/meta.json', $corrupted);
            $this->assertNull($probe->read($identifier), "meta 内容 [{$corrupted}] 应返回 null");
        }
    }

    public function test_init_续传时以meta记录的分片参数为权威(): void
    {
        $identifier = $this->trackSession($this->fakeIdentifier('a8'));
        $chunkSize = $this->service()->calculateChunkSize('video');
        $size = $chunkSize * 4;
        $dir = storage_path('app/upload-chunks/'.$identifier);

        $this->service()->init('movie.mp4', $size, $identifier);

        // 模拟两次 init 之间运维调小了 PHP 上传限制：post_max_size / upload_max_filesize
        // 同为 4MB → safeChunkMb = floor(4MB * 0.5 / 1MB) = 2 → video 取 min(2, 4) = 2MB，
        // 与建会话时的 4MB 不同，用于验证响应不会跟着漂移
        $shrunk = new class(app(AttachmentService::class)) extends ChunkUploadService {
            protected function phpLimitBytes(): array
            {
                return [4 * 1048576, 4 * 1048576];
            }
        };

        $result = $shrunk->init('movie.mp4', $size, $identifier);

        $this->assertSame(0, $result['code']);
        // 响应必须与 meta.json 一致：saveChunk / complete 一律以 meta.json 为权威，
        // 若这里返回新算的 2MB，前端按 2MB 切片会与磁盘上已落的 4MB 分片错位，用户白传
        $meta = json_decode(File::get($dir.'/meta.json'), true);
        $this->assertSame($chunkSize, $result['data']['chunk_size']);
        $this->assertSame(4, $result['data']['total_chunks']);
        $this->assertSame($meta['chunk_size'], $result['data']['chunk_size']);
        $this->assertSame($meta['total_chunks'], $result['data']['total_chunks']);
    }
}
