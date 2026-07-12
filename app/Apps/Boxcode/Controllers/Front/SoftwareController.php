<?php

namespace App\Apps\Boxcode\Controllers\Front;

use App\Apps\Boxcode\Services\SoftwareService;
use App\Apps\Boxcode\Services\FilterOptionService;
use App\Apps\Boxcode\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SoftwareController extends Controller
{
    protected $softwareService;
    protected $filterOptionService;
    protected $statsService;

    public function __construct(
        SoftwareService $softwareService,
        FilterOptionService $filterOptionService,
        StatsService $statsService
    ) {
        $this->softwareService = $softwareService;
        $this->filterOptionService = $filterOptionService;
        $this->statsService = $statsService;
    }

    public function index()
    {
        $featured = $this->softwareService->getList(['status' => 'approved', 'featured' => 1, 'limit' => 8]);
        $popular = $this->softwareService->getList(['status' => 'approved', 'sort' => 'popular', 'limit' => 8]);
        $latest = $this->softwareService->getList(['status' => 'approved', 'sort' => 'latest', 'limit' => 8]);
        $openSource = $this->softwareService->getList(['status' => 'approved', 'has_source_code' => 1, 'limit' => 8]);
        $stats = $this->statsService->getOverview();

        return view('boxcode::front.index', [
            'featured' => $featured['data']['items'] ?? [],
            'popular' => $popular['data']['items'] ?? [],
            'latest' => $latest['data']['items'] ?? [],
            'openSource' => $openSource['data']['items'] ?? [],
            'stats' => $stats['data'] ?? [],
        ]);
    }

    public function show($slug)
    {
        $result = $this->softwareService->getBySlug($slug);
        if ($result['code'] !== 0) {
            abort(404);
        }
        $software = $result['data'];

        // 获取当前用户是否已收藏
        $isFavorited = false;
        $user = auth('web')->user();
        if ($user && !empty($software['id'])) {
            $isFavorited = \App\Apps\Boxcode\Models\Favorite::where('user_id', $user->id)
                ->where('software_id', $software['id'])
                ->exists();
        }

        return view('boxcode::front.software.detail', [
            'software' => $software,
            'isFavorited' => $isFavorited,
        ]);
    }

    public function tag($slug)
    {
        $tag = \App\Apps\Boxcode\Models\Tag::where('slug', $slug)->where('status', 1)->first();
        if (!$tag) {
            abort(404);
        }
        return view('boxcode::front.tag.list', ['tagSlug' => $slug, 'tag' => $tag]);
    }

    public function list(Request $request)
    {
        $params = $request->only(['platform', 'category_id', 'keyword', 'sort', 'page', 'limit', 'has_source_code', 'tag_id', 'developer_id', 'filter_option_ids', 'open_source_license']);
        $params['status'] = 'approved';
        if (empty($params['limit'])) {
            $params['limit'] = 20;
        }
        return response()->json($this->softwareService->getList($params));
    }

    public function detail($slug)
    {
        return response()->json($this->softwareService->getBySlug($slug));
    }

    public function tags()
    {
        $tagService = app(\App\Apps\Boxcode\Services\TagService::class);
        return response()->json($tagService->getList(['status' => 1]));
    }

    public function filterOptions()
    {
        return response()->json($this->filterOptionService->getByGroup());
    }

    public function stats()
    {
        return response()->json($this->statsService->getOverview());
    }

    public function submit(Request $request)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }
        $data = $request->only(['name', 'slug', 'summary', 'description', 'platform', 'category_id', 'developer_id', 'homepage', 'demo_url', 'video_url', 'has_source_code', 'open_source_license']);
        return response()->json($this->softwareService->submit($user->id, $data));
    }

    public function submitPage()
    {
        return view('boxcode::front.submit');
    }

    public function mySoftware()
    {
        return view('boxcode::front.my-software');
    }

    public function mySoftwareList(Request $request)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }
        $params = $request->only(['status', 'keyword', 'page', 'limit']);
        $params['submitter_id'] = $user->id;
        return response()->json($this->softwareService->getList($params));
    }

    public function related($slug)
    {
        $result = $this->softwareService->getBySlug($slug);
        if ($result['code'] !== 0) {
            return response()->json(['code' => 0, 'msg' => 'success', 'data' => ['items' => []]]);
        }
        $software = $result['data'];

        // 获取同分类或同标签的软件
        $related = $this->softwareService->getList([
            'status' => 'approved',
            'category_id' => $software['category_id'] ?? null,
            'limit' => 6,
        ]);

        // 排除自身
        $rawItems = $related['data']['items'] ?? [];
        $items = is_array($rawItems) ? $rawItems : (method_exists($rawItems, 'toArray') ? $rawItems->toArray() : (array) $rawItems);
        $items = array_filter($items, function ($item) use ($software) {
            return ($item['id'] ?? 0) !== ($software['id'] ?? 0);
        });

        return response()->json(['code' => 0, 'msg' => 'success', 'data' => ['items' => array_values($items)]]);
    }

    /**
     * 用户更新自己提交的软件
     */
    public function updateOwn(Request $request, $id)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }

        $software = \App\Apps\Boxcode\Models\Software::find($id);
        if (!$software) {
            return response()->json(['code' => 40001, 'msg' => '软件不存在']);
        }

        if ($software->submitter_id !== $user->id) {
            return response()->json(['code' => 403, 'msg' => '无权操作']);
        }

        $data = $request->only(['name', 'slug', 'summary', 'description', 'platform', 'category_id', 'homepage', 'demo_url', 'video_url', 'has_source_code', 'open_source_license', 'icon', 'screenshots']);
        $data['status'] = 'pending'; // 重新提交审核

        // 处理标签和筛选选项
        if ($request->has('tag_ids')) {
            $data['tag_ids'] = $request->input('tag_ids');
        }
        if ($request->has('filter_option_ids')) {
            $data['filter_option_ids'] = $request->input('filter_option_ids');
        }

        return response()->json($this->softwareService->update($id, $data));
    }

    /**
     * 用户下架自己提交的软件
     */
    public function delistOwn($id)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }

        $software = \App\Apps\Boxcode\Models\Software::find($id);
        if (!$software) {
            return response()->json(['code' => 40001, 'msg' => '软件不存在']);
        }

        if ($software->submitter_id !== $user->id) {
            return response()->json(['code' => 403, 'msg' => '无权操作']);
        }

        $software->update(['status' => 'offline']);
        return response()->json(['code' => 0, 'msg' => '已下架']);
    }

    /**
     * 用户发布新版本
     */
    public function storeVersion(Request $request)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }

        $data = $request->only(['software_id', 'version', 'changelog', 'download_url', 'source_url', 'file_size']);
        if (empty($data['software_id']) || empty($data['version'])) {
            return response()->json(['code' => 400, 'msg' => '缺少必要参数']);
        }

        // 验证软件归属
        $software = \App\Apps\Boxcode\Models\Software::find($data['software_id']);
        if (!$software || $software->submitter_id !== $user->id) {
            return response()->json(['code' => 403, 'msg' => '无权操作']);
        }

        $versionService = app(\App\Apps\Boxcode\Services\VersionService::class);
        return response()->json($versionService->store($data));
    }
}
