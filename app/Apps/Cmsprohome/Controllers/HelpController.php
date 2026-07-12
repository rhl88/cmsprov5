<?php

namespace App\Apps\Cmsprohome\Controllers;

use App\Models\Content;
use App\Models\ContentCategory;
use App\Models\ContentModel;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HelpController extends Controller
{
    public function index(Request $request)
    {
        $defaultCategoryIds = [5, 6];
        $categoryId = $request->input('category_id');

        $query = Content::where('status', 1)
            ->with('category')
            ->orderBy('create_time', 'desc');

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        } else {
            $query->whereIn('category_id', $defaultCategoryIds);
        }

        $keyword = $request->input('keyword');
        if ($keyword) {
            $query->where('title', 'like', "%{$keyword}%");
        }

        $contents = $query->paginate(12);

        // 加载扩展字段数据
        $this->loadExtensionData($contents);

        $subCategories = ContentCategory::where('parent_id', 2)
            ->enabled()
            ->orderBy('sort')
            ->get();

        return view('cmsprohome::help', compact('contents', 'subCategories', 'categoryId'));
    }

    public function show($id)
    {
        $content = Content::where('status', 1)->with('category')->findOrFail($id);

        $subCategories = ContentCategory::where('parent_id', 2)
            ->enabled()
            ->orderBy('sort')
            ->get();

        return view('cmsprohome::help-detail', compact('content', 'subCategories'));
    }

    /**
     * 批量加载内容的扩展字段数据
     */
    protected function loadExtensionData($contents): void
    {
        $modelIds = $contents->pluck('model_id')->unique()->filter();
        $modelTables = [];

        foreach ($modelIds as $modelId) {
            $model = ContentModel::find($modelId);
            if ($model && $model->table_name && Schema::hasTable($model->table_name)) {
                $modelTables[$modelId] = $model->table_name;
            }
        }

        if (empty($modelTables)) {
            return;
        }

        $contentIds = $contents->pluck('id')->toArray();

        foreach ($modelTables as $modelId => $tableName) {
            $extRows = DB::table($tableName)
                ->whereIn('id', $contentIds)
                ->get()
                ->keyBy('id');

            foreach ($contents as $item) {
                if ($item->model_id == $modelId && isset($extRows[$item->id])) {
                    $item->extension = $extRows[$item->id];
                }
            }
        }
    }
}
