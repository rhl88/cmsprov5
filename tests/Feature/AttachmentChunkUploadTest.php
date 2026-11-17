<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\Attachment;
use App\Services\AttachmentService;
use App\Services\ChunkUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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

    /** 本次测试产生的真实附件与临时分片文件路径，tearDown 统一清理 */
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

        // 真实后台的超管拥有全部权限；分片接口复用 admin.attachment.upload，
        // 测试夹具必须提供等价授权，否则三接口会因权限闸门返回 403
        $this->admin->roles()->attach(AdminRole::create([
            'name' => '超级管理员',
            'code' => 'super_admin',
            'status' => 1,
        ])->id);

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

        // 根目录「存在且已空」时才顺手删掉：上面按登记清单逐个清理后若已归零，说明本次
        // 测试没留下任何残骸，抹掉空根目录即可实现零残留、免去手工清理；非空则必然是
        // 线上正在传输的会话或本测试未登记的目录，一律不动，保持原有保护约定不变
        $root = storage_path('app/upload-chunks');
        if (is_dir($root) && $this->chunkRootEntries() === ['.', '..']) {
            File::deleteDirectory($root);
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
     *
     * ⚠️ 追加新后缀前必读（后缀空间有限且有隐藏规则）：
     * - 已占用后缀：单字符 0-9、a-f 全部占满；多字符已用到 11 ~ 17、a1 ~ a9、aa ~ ad、
     *   ae、af、b0 ~ b4、b6 ~ b8（a1 ~ a3 随对应用例删除已释放，但不要复用旧号段）。
     *   下一个可用后缀为 b9（b5 亦空闲，按连续号段顺序建议取 b9）。
     * - 后缀**不能以 '0' 开头**：右对齐 0 填充下 'a' 与 '0a'、'a1' 与 '0a1' 会截出
     *   完全相同的标识，等于白占一个后缀还制造串扰。
     * - 后缀只能取十六进制字符 [0-9a-f]：出现 g ~ z 会被 UPLOAD_ID_PATTERN 拒绝，
     *   init 全线返回 40201（历史上 'i'、'j' 都踩过这个坑）。
     * - 动手前先 grep 一次 `fakeIdentifier(` 的现有调用，确认没撞号。
     */
    protected function fakeIdentifier(string $suffix = '0'): string
    {
        return substr(str_repeat('0', 32).$suffix, -32);
    }

    /**
     * 显式设置路径的 mtime，并清除 PHP 的 stat 缓存
     *
     * 僵尸判据是文件/目录的 mtime，构造「N 小时前活跃过」的场景只能靠 touch 设定——
     * travelTo 只改 now()，改不了磁盘上已经写死的真实 mtime。
     *
     * touch 后必须 clearstatcache：实测 PHP 会缓存同一进程内的 stat 结果（PHPUnit 全程
     * 单进程跑完所有用例），不清缓存时被测逻辑里的 filemtime 会读到 touch 之前的旧值，
     * 用例看着通过、实则根本没走到预期分支。
     */
    protected function touchPath(string $path, int $mtime): void
    {
        touch($path, $mtime);
        clearstatcache(true, $path);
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
     * 建目录并写入一份结构合法的会话 meta.json，可选地把 meta.json 的 mtime 设为指定时刻
     *
     * 僵尸回收只看 meta.json 的文件 mtime（meta 里的 ts 字段仅供人工诊断），故第三个参数
     * 收 Unix 时间戳，传 null 表示「刚刚写入」。其余字段对断言无影响，固定为最小合法值，
     * 避免每个用例重复十几行 json_encode。
     *
     * ⚠️ 这里写的是最小合法 meta（size=100 / total_chunks=1 / chunk_size=100）。构造
     * 「已传 N 片」的会话做合并测试时不要直接复用，三个值会与实际分片数不自洽。
     */
    protected function writeSessionMeta(string $dir, string $identifier, ?int $mtime = null): void
    {
        File::makeDirectory($dir, 0755, true, true);

        $metaPath = $dir.'/meta.json';
        File::put($metaPath, json_encode([
            'name' => 'movie.mp4', 'size' => 100, 'identifier' => $identifier,
            'total_chunks' => 1, 'chunk_size' => 100, 'category' => 'video',
            'ts' => now()->format('Y-m-d H:i:s'),
        ]));

        if ($mtime !== null) {
            $this->touchPath($metaPath, $mtime);
        }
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

    public function test_init_按meta文件mtime回收超过24小时无活动的会话(): void
    {
        $staleId = $this->trackSession($this->fakeIdentifier('a'));
        $edgeId = $this->trackSession($this->fakeIdentifier('b'));
        $freshId = $this->trackSession($this->fakeIdentifier('a9'));
        $staleDir = storage_path('app/upload-chunks/'.$staleId);
        $edgeDir = storage_path('app/upload-chunks/'.$edgeId);
        $freshDir = storage_path('app/upload-chunks/'.$freshId);

        // 判据是 meta.json 的文件 mtime，不是 meta 里的 ts 字段：ts 只记创建时间，
        // 一次上传若持续超过 SESSION_TTL，按 ts 判定会把正在传的会话当僵尸删掉。
        // 25 小时前活跃过 → 超过 SESSION_TTL(86400s) 必须回收；
        // 23 小时前活跃过 → 未超阈值必须保留，这一侧才真正锁死了阈值本身
        $this->writeSessionMeta($staleDir, $staleId, now()->subHours(25)->timestamp);
        $this->writeSessionMeta($edgeDir, $edgeId, now()->subHours(23)->timestamp);
        $this->writeSessionMeta($freshDir, $freshId);

        // 1KB 图片走 use_chunk=false 分支不建目录，仅用于触发 init 内的僵尸回收
        $this->service()->init('x.png', 1024, $this->fakeIdentifier('c'));

        $this->assertDirectoryDoesNotExist($staleDir);
        $this->assertDirectoryExists($edgeDir, '23 小时前活跃的会话未超 TTL，必须保留');
        $this->assertDirectoryExists($freshDir);
    }

    public function test_init_僵尸判定以Carbon时钟为基准而非PHP原生time(): void
    {
        $staleId = $this->trackSession($this->fakeIdentifier('ab'));
        $staleDir = storage_path('app/upload-chunks/'.$staleId);

        // 先按真实时间写入 meta.json（mtime = 当下），再时间旅行到 25 小时后：
        // now()->timestamp 随之推进，会话空闲时长跨过 SESSION_TTL 即被判为僵尸。
        // cleanupStale 若退回 PHP 原生 time()（不受 Carbon 测试时钟影响），本用例会失败
        $this->writeSessionMeta($staleDir, $staleId);
        $this->travelTo(now()->addHours(25));

        $this->service()->init('x.png', 1024, $this->fakeIdentifier('ac'));

        $this->assertDirectoryDoesNotExist($staleDir);
    }

    public function test_init_孤儿目录超出宽限期才回收(): void
    {
        $expiredId = $this->trackSession($this->fakeIdentifier('d'));
        $graceId = $this->trackSession($this->fakeIdentifier('e'));
        $freshId = $this->trackSession($this->fakeIdentifier('aa'));
        $expiredDir = storage_path('app/upload-chunks/'.$expiredId);
        $graceDir = storage_path('app/upload-chunks/'.$graceId);
        $freshDir = storage_path('app/upload-chunks/'.$freshId);

        // 只建目录不写 meta.json：模拟「建目录成功但写 meta 前进程崩溃」留下的残骸。
        // 目录 mtime 决定去留：2 分钟前 → 超出 ORPHAN_GRACE_SECONDS(60s) 必须回收；
        // 30 秒前 → 仍在宽限期内必须保留，否则并发的 init 会把「目录刚建好、meta 还没
        // 写盘」的活跃会话当残骸删掉，受害请求随后写 meta 失败抛异常
        File::makeDirectory($expiredDir, 0755, true, true);
        $this->touchPath($expiredDir, now()->subSeconds(120)->timestamp);
        File::makeDirectory($graceDir, 0755, true, true);
        $this->touchPath($graceDir, now()->subSeconds(30)->timestamp);
        $this->writeSessionMeta($freshDir, $freshId);

        $this->service()->init('x.png', 1024, $this->fakeIdentifier('f'));

        $this->assertDirectoryDoesNotExist($expiredDir, '超出宽限期的孤儿目录必须回收');
        $this->assertDirectoryExists($graceDir, '宽限期内的孤儿目录必须保留');
        $this->assertDirectoryExists($freshDir);
    }

    public function test_isStaleSession_取不到mtime时保守保留不回收(): void
    {
        $metaId = $this->trackSession($this->fakeIdentifier('a4'));
        $orphanId = $this->trackSession($this->fakeIdentifier('a5'));
        $metaDir = storage_path('app/upload-chunks/'.$metaId);
        $orphanDir = storage_path('app/upload-chunks/'.$orphanId);

        $this->writeSessionMeta($metaDir, $metaId);
        File::makeDirectory($orphanDir, 0755, true, true);

        // filemtime 返回 false（网络盘 / SMB / 杀软的瞬时 stat 失败、ACL 拒绝）无法从集成
        // 路径稳定构造，故用匿名子类覆写 lastModified 这个注入点直接模拟，与 phpLimitBytes
        // 同一套路。$now 取真实时钟量级：改成保守保留后 `!== false` 守卫已是生产路径上的
        // 真实逻辑（去掉即 false 降级为 0、($now - 0) 恒大于阈值而翻回「回收」），
        // 不再需要靠 $now = 0 才能让变异显形
        $probe = new class(app(AttachmentService::class)) extends ChunkUploadService {
            protected function lastModified(string $path): int|false
            {
                return false;
            }

            public function stale(string $dir, int $now): bool
            {
                return $this->isStaleSession($dir, $now);
            }
        };

        $now = now()->timestamp;
        $this->assertFalse($probe->stale($metaDir, $now), '有 meta 但取不到 mtime 必须保守保留');
        $this->assertFalse($probe->stale($orphanDir, $now), '孤儿目录取不到 mtime 必须保守保留');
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

        // 第二类损坏形态「合法 JSON 但非数组」必须同样走重建。这条 init 全链路是 readMeta
        // 的 is_array 守卫的端到端覆盖：缺守卫时 "oops" 会被原样返回并撞上 ?array 返回类型
        // 抛 TypeError、init 直接崩溃，故探针用例只是快速定位手段而非唯一防线
        $scalarId = $this->trackSession($this->fakeIdentifier('ad'));
        $scalarDir = storage_path('app/upload-chunks/'.$scalarId);
        File::makeDirectory($scalarDir, 0755, true, true);
        File::put($scalarDir.'/meta.json', '"oops"');

        $rebuilt = $this->service()->init('movie.mp4', $chunkSize * 2, $scalarId);

        $this->assertSame(0, $rebuilt['code']);
        $this->assertSame([], $rebuilt['data']['uploaded']);
        $scalarMeta = json_decode(File::get($scalarDir.'/meta.json'), true);
        $this->assertSame('movie.mp4', $scalarMeta['name']);
        $this->assertSame(2, $scalarMeta['total_chunks']);
    }

    public function test_readMeta_meta非数组时返回null(): void
    {
        $identifier = $this->trackSession($this->fakeIdentifier('a7'));
        $dir = storage_path('app/upload-chunks/'.$identifier);
        File::makeDirectory($dir, 0755, true, true);

        // 必须直接探测 readMeta：改用 mtime 判据后 isStaleSession 只做 is_file + filemtime、
        // 完全不解析 meta 内容，「meta 损坏但 mtime 新鲜」的目录不再被回收，守卫在集成路径
        // 上**可达**。'truncated' 解码为 null 后 `return null` 对 ?array 合法、触不出
        // TypeError，缺守卫也照样通过；只有 '"oops"' / '123' 这类**合法 JSON 但非数组**的
        // 载荷，缺守卫时才会撞上返回类型抛 TypeError。本轮起上方集成用例已追加 '"oops"'
        // 做端到端覆盖，集成路径并非未设防；本探针保留三种形态，用于失败时直接定位到
        // readMeta 守卫本身，不必先排查整条 init 链路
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

    /**
     * 构造一个 testMode 的分片文件（模拟真实 HTTP 上传的单个分片）
     *
     * 临时文件放 storage/framework/testing/（Laravel 测试常规目录）。testMode=true 让
     * move() 走 rename 而非 move_uploaded_file，无需真实 HTTP 请求即可覆盖落盘路径。
     */
    protected function fakeChunk(int $bytes, string $content = 'x'): UploadedFile
    {
        $path = storage_path('framework/testing/chunk-'.uniqid('', true).'.part');
        File::makeDirectory(dirname($path), 0755, true, true);
        File::put($path, str_repeat($content, $bytes));

        // 登记进 tearDown 清理清单：被拒分片（越界/超限/会话不存在等）不会 move，源文件
        // 否则会永远留在 storage/framework/testing/；已成功 move 的路径在 File::delete
        // 下是 no-op，不会误删
        $this->createdFiles[] = $path;

        return new UploadedFile($path, basename($path), 'application/octet-stream', null, true);
    }

    /**
     * 真实走 init() 建立一个 total_chunks 片的会话，返回 [identifier, chunkSize]
     *
     * 不复用 writeSessionMeta()：它写的是最小合法 meta（1 片 / 100 字节），与多分片场景
     * 不自洽。本方法会真实建目录，故内部必须 trackSession 登记，否则 tearDown 清不掉。
     */
    protected function createSessionFor(string $name, string $category, int $chunks, string $suffix): array
    {
        $identifier = $this->trackSession($this->fakeIdentifier($suffix));
        $chunkSize = $this->service()->calculateChunkSize($category);
        $result = $this->service()->init($name, $chunkSize * $chunks, $identifier);
        // 在此处断言 init 成功：否则 init 失败会被延后到 saveChunk 的 40201，定位成本高
        $this->assertSame(0, $result['code']);

        return [$identifier, $chunkSize];
    }

    public function test_saveChunk_落盘为序号命名的part文件(): void
    {
        [$identifier] = $this->createSessionFor('movie.mp4', 'video', 3, 'ae');
        $dir = storage_path('app/upload-chunks/'.$identifier);

        // 100 字节即可：本用例只验证落盘与命名，不验证字节内容，避免无谓的 MB 级磁盘 I/O
        $result = $this->service()->saveChunk($identifier, 1, $this->fakeChunk(100));

        $this->assertSame(0, $result['code']);
        $this->assertSame(1, $result['data']['received']);
        $this->assertFileExists($dir.'/1.part');

        // 只允许「序号.part」这一种命名：scanUploaded() 用 (int) basename() 强转，
        // 出现 1.part.bak 之类的旁支文件名同样会被当成 1 号片，必须锁死命名
        $this->assertSame(
            ['1'],
            array_map(fn ($path) => basename($path, '.part'), glob($dir.'/*.part') ?: [])
        );
    }

    public function test_saveChunk_重复上传同一序号幂等覆盖(): void
    {
        [$identifier, $chunkSize] = $this->createSessionFor('movie.mp4', 'video', 3, 'af');

        $this->service()->saveChunk($identifier, 0, $this->fakeChunk($chunkSize, 'a'));
        $result = $this->service()->saveChunk($identifier, 0, $this->fakeChunk($chunkSize, 'b'));

        $this->assertSame(0, $result['code']);
        $this->assertSame(1, $result['data']['received']);   // 仍只算 1 片，未重复计数
        // 覆盖而非追加：前端重试可能发生在「上一次已成功但响应丢失」时，内容须整片替换
        $this->assertSame(
            str_repeat('b', $chunkSize),
            File::get(storage_path('app/upload-chunks/'.$identifier.'/0.part'))
        );
    }

    public function test_saveChunk_拒绝不存在的会话(): void
    {
        // 本用例不应建目录，登记仅作防御性清理（trackSession 本身无磁盘副作用）
        $identifier = $this->trackSession($this->fakeIdentifier('b0'));

        $result = $this->service()->saveChunk($identifier, 0, $this->fakeChunk(1024));

        $this->assertSame(40201, $result['code']);
        $this->assertStringContainsString('会话已过期', $result['message']);
        $this->assertDirectoryDoesNotExist(storage_path('app/upload-chunks/'.$identifier));
    }

    public function test_saveChunk_拒绝越界序号(): void
    {
        [$identifier] = $this->createSessionFor('movie.mp4', 'video', 3, 'b1');
        $dir = storage_path('app/upload-chunks/'.$identifier);

        // 上界 3 与负数各取一侧：只挡上界会放过 -1，而负数/异常序号是路径拼接的攻击面
        $tooBig = $this->service()->saveChunk($identifier, 3, $this->fakeChunk(100));
        $negative = $this->service()->saveChunk($identifier, -1, $this->fakeChunk(100));

        $this->assertSame(40201, $tooBig['code']);
        $this->assertSame(40201, $negative['code']);
        $this->assertSame([], glob($dir.'/*.part') ?: []);
    }

    public function test_saveChunk_拒绝超出chunk_size的非末片(): void
    {
        // image 档分片 2MB，2 片共 4MB 未超 5MB 限额；用 image 减少构造大文件的 I/O
        [$identifier, $chunkSize] = $this->createSessionFor('a.png', 'image', 2, 'b2');
        $dir = storage_path('app/upload-chunks/'.$identifier);

        $result = $this->service()->saveChunk($identifier, 0, $this->fakeChunk($chunkSize + 1));

        $this->assertSame(40201, $result['code']);
        // 超限必须在校验阶段拒绝、不得落盘：先落盘再删会让恶意分片把磁盘拖爆
        $this->assertFileDoesNotExist($dir.'/0.part');
    }

    public function test_saveChunk_末片体积不受chunk_size限制(): void
    {
        [$identifier, $chunkSize] = $this->createSessionFor('movie.mp4', 'video', 3, 'b3');
        $dir = storage_path('app/upload-chunks/'.$identifier);

        // 真实切片语义：末片承载余数字节，天然小于 chunk_size，必须先被正常接受
        $small = $this->service()->saveChunk($identifier, 2, $this->fakeChunk(100));
        $this->assertSame(0, $small['code']);
        $this->assertSame(1, $small['data']['received']);

        // 关键断言：末片传 chunk_size + 1 也必须被接受。删除 isChunkSizeAllowed() 的末片豁免
        // 分支（退回统一的 size <= chunk_size 校验）后，本条必然失败——这是本用例存在的唯一
        // 目的，切勿把此处简化回「传 100 字节断言成功」：那样的断言在缺少豁免时同样成立，
        // 等于没有保护「末片必须豁免」这条契约
        $oversized = $this->service()->saveChunk($identifier, 2, $this->fakeChunk($chunkSize + 1));
        $this->assertSame(0, $oversized['code']);
        // 同 index 覆盖语义：重传末片不追加、不重复计数
        $this->assertSame(1, $oversized['data']['received']);
        $this->assertFileExists($dir.'/2.part');
    }

    public function test_saveChunk_落盘后刷新meta的mtime避免活跃会话被判僵尸(): void
    {
        [$identifier] = $this->createSessionFor('movie.mp4', 'video', 3, 'b4');
        $dir = storage_path('app/upload-chunks/'.$identifier);
        $metaPath = $dir.'/meta.json';

        // 模拟「该会话已 25 小时没有活动」：只改 mtime 不动内容（touchPath 内部已清 stat 缓存）。
        // 若不刷新，下一次任意用户的 init 触发 cleanupStale 就会把仍在传输的会话删掉
        $this->touchPath($metaPath, now()->subHours(25)->timestamp);

        $result = $this->service()->saveChunk($identifier, 0, $this->fakeChunk(100));
        $this->assertSame(0, $result['code']);

        clearstatcache(true, $metaPath);
        $this->assertGreaterThan(now()->subMinute()->timestamp, filemtime($metaPath));

        // 行为级验证：随后任一 init 触发的回收必须保留该会话（saveChunk 自身不调 cleanupStale）
        $this->service()->init('x.png', 1024, $this->fakeIdentifier('b6'));
        $this->assertDirectoryExists($dir, '刚落盘分片的会话不得被当僵尸回收');
    }

    public function test_saveChunk_节流窗口内不重复刷新meta的mtime(): void
    {
        [$identifier] = $this->createSessionFor('movie.mp4', 'video', 3, 'b7');
        $metaPath = storage_path('app/upload-chunks/'.$identifier.'/meta.json');

        // 30 秒前刚刷新过：仍在节流窗口内，本次落盘不得再 touch。
        // 上千片的大文件若每片都 stat + touch，纯属浪费 syscall
        $recent = now()->subSeconds(30)->timestamp;
        $this->touchPath($metaPath, $recent);

        $this->service()->saveChunk($identifier, 0, $this->fakeChunk(100));

        clearstatcache(true, $metaPath);
        $this->assertSame($recent, filemtime($metaPath));
    }

    public function test_saveChunk_meta损坏时返回业务错误码而非500(): void
    {
        $identifier = $this->trackSession($this->fakeIdentifier('b8'));
        $dir = storage_path('app/upload-chunks/'.$identifier);
        $metaPath = $dir.'/meta.json';

        // saveChunk 不调 cleanupStale，并发写入可能让 meta.json 停留在非法 JSON / 标量上。
        // 缺 readMeta 的 is_array 守卫时，标量会撞上 ?array 返回类型抛 TypeError → 500
        File::makeDirectory($dir, 0755, true, true);
        File::put($metaPath, '"oops"');

        $result = $this->service()->saveChunk($identifier, 0, $this->fakeChunk(100));

        $this->assertSame(40201, $result['code']);
        $this->assertStringContainsString('会话已过期', $result['message']);
        $this->assertFileDoesNotExist($dir.'/0.part');
    }

    /**
     * 完整铺满一个会话的所有分片，内容按序号可辨识
     *
     * $salt 参与字符偏移，保证不同用例（或同一用例的不同会话）生成的内容互不相同，
     * 避免 md5 去重把后续用例的入库动作静默短路；需要验证去重的用例两次调用传同一 $salt。
     */
    protected function fillChunks(string $identifier, int $totalChunks, int $chunkSize, string $salt = 'a'): string
    {
        $expected = '';
        $offset = ord(substr($salt, 0, 1)) - 97;
        for ($i = 0; $i < $totalChunks; $i++) {
            // 末片可能不足一整片，这里统一用整片长度构造，故 size 必须是 chunkSize 整数倍
            $body = str_repeat(chr(97 + (($offset + $i) % 26)), $chunkSize);
            $expected .= $body;
            File::put(storage_path('app/upload-chunks/'.$identifier.'/'.$i.'.part'), $body);
        }

        return $expected;
    }

    public function test_complete_缺片时拒绝合并并返回缺失序号(): void
    {
        [$identifier, $chunkSize] = $this->createSessionFor('movie.mp4', 'video', 3, '11');
        File::put(storage_path('app/upload-chunks/'.$identifier.'/0.part'), str_repeat('a', $chunkSize));

        $result = $this->service()->complete($identifier, 'movie.mp4', []);

        $this->assertSame(40201, $result['code']);
        $this->assertSame([1, 2], $result['data']['missing']);
        // 会话目录保留，供续传
        $this->assertDirectoryExists(storage_path('app/upload-chunks/'.$identifier));
    }

    public function test_complete_合并入库并清理临时目录(): void
    {
        // 直接调服务绕过了 HTTP 登录态，而 AttachmentService 拒绝「system 且无 app_id」的上传，
        // 故显式以管理员身份执行，与后台真实上传场景一致
        $this->actingAs($this->admin, 'admin');
        [$identifier, $chunkSize] = $this->createSessionFor('movie.mp4', 'video', 2, '12');
        $expected = $this->fillChunks($identifier, 2, $chunkSize, 'b');

        $result = $this->service()->complete($identifier, 'movie.mp4', [
            'trace' => ['channel' => 'admin', 'ip' => '127.0.0.1', 'user_agent' => 'PHPUnit'],
        ]);

        $this->assertSame(0, $result['code'], '合并入库失败：'.$result['message']);

        // 响应结构与 /attachments/upload 一致，前端可复用同一套结果处理
        $this->assertSame(1, $result['data']['success_count']);
        $this->assertSame(0, $result['data']['failed_count']);
        $this->assertCount(1, $result['data']['success']);

        $attachment = $result['data']['success'][0];
        $this->assertSame('movie.mp4', $attachment['name']);
        $this->assertSame('video', $attachment['category']);
        $this->assertSame($chunkSize * 2, (int) $attachment['size']);
        $this->assertSame('PHPUnit', $attachment['user_agent']);

        // 临时目录（含分片与 merged.bin）必须清空
        $this->assertDirectoryDoesNotExist(storage_path('app/upload-chunks/'.$identifier));

        // 落盘文件内容与合并结果完全一致：path 不带 /uploads/ 前缀，用 url 定位真实文件
        $realPath = public_path(ltrim($attachment['url'], '/'));
        $this->createdFiles[] = $realPath;
        $this->assertSame($expected, File::get($realPath));
        $this->assertFileDoesNotExist(storage_path('app/upload-chunks/'.$identifier.'/merged.bin'));
    }

    public function test_complete_合并后字节数与元信息不符时报错并清理(): void
    {
        [$identifier, $chunkSize] = $this->createSessionFor('movie.mp4', 'video', 2, '13');
        // 只写一半内容，制造 size 不一致
        File::put(storage_path('app/upload-chunks/'.$identifier.'/0.part'), str_repeat('a', $chunkSize));
        File::put(storage_path('app/upload-chunks/'.$identifier.'/1.part'), str_repeat('b', 1024));

        $result = $this->service()->complete($identifier, 'movie.mp4', []);

        $this->assertSame(40201, $result['code']);
        $this->assertStringContainsString('校验失败', $result['message']);
        $this->assertDirectoryDoesNotExist(storage_path('app/upload-chunks/'.$identifier));
        $this->assertSame(0, Attachment::count());
    }

    public function test_complete_拒绝不存在的会话(): void
    {
        $result = $this->service()->complete($this->fakeIdentifier('14'), 'movie.mp4', []);

        $this->assertSame(40201, $result['code']);
        $this->assertStringContainsString('会话已过期', $result['message']);
    }

    public function test_complete_同内容二次上传命中md5去重不产生重复记录(): void
    {
        // 同上：建立管理员登录态，避免被「公共上传必须携带 app_id」拦截
        $this->actingAs($this->admin, 'admin');
        [$id1, $chunkSize] = $this->createSessionFor('movie.mp4', 'video', 2, '15');
        $this->fillChunks($id1, 2, $chunkSize);
        $first = $this->service()->complete($id1, 'movie.mp4', []);
        $this->assertSame(0, $first['code'], $first['message']);
        $this->createdFiles[] = public_path(ltrim($first['data']['success'][0]['url'], '/'));

        [$id2] = $this->createSessionFor('movie.mp4', 'video', 2, '16');
        $this->fillChunks($id2, 2, $chunkSize);
        $second = $this->service()->complete($id2, 'movie.mp4', []);

        $this->assertSame(0, $second['code'], $second['message']);
        $this->assertSame(1, Attachment::count());   // 去重命中，未新增记录
        $this->assertDirectoryDoesNotExist(storage_path('app/upload-chunks/'.$id2));
    }

    public function test_complete_分片错位但总量相等时拒绝合并(): void
    {
        [$identifier, $chunkSize] = $this->createSessionFor('movie.mp4', 'video', 2, '17');
        $dir = storage_path('app/upload-chunks/'.$identifier);
        // 0 号片少 1024 字节、末片多 1024 字节：总量恰好等于 meta.size，
        // 只看总大小会放行，只有逐片校验能发现错位
        File::put($dir.'/0.part', str_repeat('a', $chunkSize - 1024));
        File::put($dir.'/1.part', str_repeat('b', $chunkSize + 1024));

        $result = $this->service()->complete($identifier, 'movie.mp4', []);

        $this->assertSame(40201, $result['code']);
        $this->assertStringContainsString('校验失败', $result['message']);
        // 失败后临时目录被回收，且不产生任何附件记录
        $this->assertDirectoryDoesNotExist($dir);
        $this->assertSame(0, Attachment::count());
    }

    public function test_chunk_init_未登录被拒绝(): void
    {
        $response = $this->postJson('/api/admin/attachments/chunk/init', [
            'name' => 'movie.mp4', 'size' => 104857600, 'identifier' => $this->fakeIdentifier('20'),
        ]);

        // auth:admin 中间件的 JSON 渲染固定为 401 + 40003，见 bootstrap/app.php
        $response->assertStatus(401);
        $this->assertSame(40003, $response->json('code'));
    }

    public function test_chunk_接口无上传权限被拒绝(): void
    {
        $viewer = AdminUser::create([
            'username' => 'viewer',
            'password' => Hash::make('password'),
            'name' => '只读管理员',
            'status' => 1,
        ]);

        $response = $this->actingAs($viewer, 'admin')->postJson('/api/admin/attachments/chunk/init', [
            'name' => 'movie.mp4', 'size' => 104857600, 'identifier' => $this->fakeIdentifier('26'),
        ]);

        // 分片接口必须复用既有 admin.attachment.upload 权限，
        // 不能因中间件按 URI 推导出的权限码未登记在权限表而被放行
        $response->assertStatus(403);
        $this->assertSame(40301, $response->json('code'));
    }

    public function test_chunk_init_缺参数返回校验错误(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/attachments/chunk/init', ['name' => 'movie.mp4']);

        // 校验失败由框架统一渲染为 422 + 40201，不是成功码 0
        $response->assertStatus(422);
        $this->assertNotSame(0, $response->json('code'));
    }

    public function test_chunk_init_接口返回通道判定(): void
    {
        // 大文件会真实建会话目录，必须登记供 tearDown 清理
        $identifier = $this->trackSession($this->fakeIdentifier('21'));
        $chunkSize = $this->service()->calculateChunkSize('video');

        $small = $this->actingAs($this->admin, 'admin')->postJson('/api/admin/attachments/chunk/init', [
            'name' => 'small.png', 'size' => 1024, 'identifier' => $this->fakeIdentifier('22'),
        ]);
        $small->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.use_chunk', false);

        $big = $this->actingAs($this->admin, 'admin')->postJson('/api/admin/attachments/chunk/init', [
            'name' => 'movie.mp4', 'size' => $chunkSize * 2, 'identifier' => $identifier,
        ]);
        $big->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.use_chunk', true)
            ->assertJsonPath('data.upload_id', $identifier)
            ->assertJsonPath('data.chunk_size', $chunkSize)
            ->assertJsonPath('data.total_chunks', 2);
    }

    public function test_chunk_upload_接口落盘分片(): void
    {
        [$identifier, $chunkSize] = $this->createSessionFor('movie.mp4', 'video', 2, '23');

        $response = $this->actingAs($this->admin, 'admin')->post(
            '/api/admin/attachments/chunk/upload',
            [
                'upload_id' => $identifier,
                'chunk_index' => 0,
                'chunk' => $this->fakeChunk($chunkSize),
            ],
            ['Accept' => 'application/json']
        );

        $response->assertOk()->assertJsonPath('code', 0)->assertJsonPath('data.received', 1);
        $this->assertFileExists(storage_path('app/upload-chunks/'.$identifier.'/0.part'));
    }

    public function test_chunk_三接口全链路上传成功(): void
    {
        $name = 'e2e-video.mp4';
        $chunkSize = $this->service()->calculateChunkSize('video');
        $totalChunks = 2;
        $size = $chunkSize * $totalChunks;

        // 1) init：成功路径会删目录，但中途失败会残留，必须登记清理
        $identifier = $this->trackSession($this->fakeIdentifier('24'));
        $init = $this->actingAs($this->admin, 'admin')->postJson('/api/admin/attachments/chunk/init', [
            'name' => $name, 'size' => $size, 'identifier' => $identifier,
        ]);
        $init->assertOk()->assertJsonPath('data.use_chunk', true);

        // 2) upload × 2
        $expected = '';
        for ($index = 0; $index < $totalChunks; $index++) {
            $content = chr(97 + $index);
            $expected .= str_repeat($content, $chunkSize);

            $this->actingAs($this->admin, 'admin')->post(
                '/api/admin/attachments/chunk/upload',
                [
                    'upload_id' => $identifier,
                    'chunk_index' => $index,
                    'chunk' => $this->fakeChunk($chunkSize, $content),
                ],
                ['Accept' => 'application/json']
            )->assertOk()->assertJsonPath('code', 0);
        }

        // 3) complete
        $complete = $this->actingAs($this->admin, 'admin')->postJson('/api/admin/attachments/chunk/complete', [
            'upload_id' => $identifier, 'name' => $name,
        ]);
        $complete->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.success_count', 1)
            ->assertJsonPath('data.failed_count', 0);

        // path 不含 uploads/ 前缀，定位真实文件必须用 url
        $url = $complete->json('data.success.0.url');
        $realPath = public_path(ltrim($url, '/'));
        $this->createdFiles[] = $realPath;

        // 上传回溯字段与原通道一致
        $attachment = Attachment::first();
        $this->assertSame($name, $attachment->name);
        $this->assertSame($size, (int) $attachment->size);
        $this->assertSame('video', $attachment->category);
        $this->assertSame('admin', $attachment->channel);
        $this->assertSame((string) $this->admin->id, (string) $attachment->user_id);
        $this->assertSame($expected, File::get($realPath));

        // 临时目录已回收
        $this->assertDirectoryDoesNotExist(storage_path('app/upload-chunks/'.$identifier));
    }

    public function test_chunk_complete_缺片时返回缺失序号供续传(): void
    {
        [$identifier, $chunkSize] = $this->createSessionFor('movie.mp4', 'video', 3, '25');
        File::put(storage_path('app/upload-chunks/'.$identifier.'/1.part'), str_repeat('b', $chunkSize));

        $response = $this->actingAs($this->admin, 'admin')->postJson('/api/admin/attachments/chunk/complete', [
            'upload_id' => $identifier, 'name' => 'movie.mp4',
        ]);

        $response->assertOk()->assertJsonPath('code', 40201)->assertJsonPath('data.missing', [0, 2]);
    }
}
