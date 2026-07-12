<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

/**
 * 文件导入节点处理器
 *
 * 读取指定路径的文件内容，支持多种驱动方式（XML/JSON/逐个/文件夹）。
 * 将文件内容传递给下游节点。
 */
class FileImportHandler extends FileHandlerBase
{
    protected string $alias = 'file_import';
    protected string $name = '文件导入';

    public function execute(array $formData, array $context): array
    {
        $path = $this->getField($formData, 'path', '');
        $driver = (int) $this->getField($formData, 'driver', 1);
        $amount = (int) $this->getField($formData, 'amount', 3);
        $interval = (int) $this->getField($formData, 'interval', 10);
        $flowData = (int) $this->getField($formData, 'flow_data', 0);

        if (empty($path)) {
            return $this->failure('读取路径不能为空');
        }

        if (!$this->isPathSafe($path)) {
            return $this->failure('路径不安全：禁止访问允许范围外的路径');
        }

        // 驱动方式：1=XML, 2=JSON, 3=逐个, 4=文件夹+XML, 5=文件夹+JSON, 6=文件锁
        $driverNames = [1 => 'XML', 2 => 'JSON', 3 => '逐个', 4 => '文件夹+XML', 5 => '文件夹+JSON', 6 => '文件锁'];

        try {
            // 单文件读取
            if (is_file($path)) {
                $content = @file_get_contents($path);
                if ($content === false) {
                    return $this->failure('文件读取失败：' . $path);
                }

                $data = $this->parseContent($content, $driver, $flowData);
                $driverName = $driverNames[$driver] ?? '未知';
                return $this->success("文件导入成功（{$driverName}方式）", $data);
            }

            // 文件夹批量读取
            if (is_dir($path)) {
                $files = glob(rtrim($path, '/') . '/*');
                if (empty($files)) {
                    return $this->failure('目录为空：' . $path);
                }

                // 限制并行数量
                $files = array_slice($files, 0, max(1, $amount) * 10);

                $results = [];
                foreach ($files as $file) {
                    if (!is_file($file)) {
                        continue;
                    }
                    $content = @file_get_contents($file);
                    if ($content === false) {
                        continue;
                    }
                    $results[] = [
                        'file' => basename($file),
                        'path' => $file,
                        'content' => $this->parseContent($content, $driver, $flowData),
                    ];
                }

                return $this->success("批量导入成功，共 " . count($results) . " 个文件", $results);
            }

            return $this->failure('路径不存在：' . $path);
        } catch (\Throwable $e) {
            $this->log('error', '文件导入异常', ['path' => $path, 'error' => $e->getMessage()]);
            return $this->failure('文件导入异常：' . $e->getMessage());
        }
    }

    /**
     * 根据驱动方式解析内容
     */
    protected function parseContent(string $content, int $driver, int $flowData): mixed
    {
        // flowData=0 不转换，直接返回原始内容
        if ($flowData === 0) {
            return $content;
        }

        // flowData=1 转 XML
        if ($flowData === 1) {
            $xml = @simplexml_load_string($content);
            return $xml === false ? $content : json_decode(json_encode($xml), true);
        }

        // flowData=2 转 JSON
        if ($flowData === 2) {
            $json = json_decode($content, true);
            return $json === null ? $content : $json;
        }

        return $content;
    }
}
