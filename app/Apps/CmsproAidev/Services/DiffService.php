<?php

namespace App\Apps\CmsproAidev\Services;

class DiffService
{
    /**
     * 生成两个文本的 Diff
     *
     * @return array{type: string, old_line?: int, new_line?: int, content: string}[]
     */
    public function diff(string $oldText, string $newText): array
    {
        $oldLines = explode("\n", $oldText);
        $newLines = explode("\n", $newText);

        $lcs = $this->lcsTable($oldLines, $newLines);
        $diff = [];
        $this->buildDiff($lcs, $oldLines, $newLines, count($oldLines), count($newLines), $diff);

        return $diff;
    }

    /**
     * 生成结构化 Diff（带行号）
     */
    public function structuredDiff(string $oldText, string $newText): array
    {
        $diff = $this->diff($oldText, $newText);
        $result = [];
        $oldLineNum = 0;
        $newLineNum = 0;

        foreach ($diff as $item) {
            switch ($item['type']) {
                case 'context':
                    $oldLineNum++;
                    $newLineNum++;
                    $result[] = [
                        'type' => 'context',
                        'old_line' => $oldLineNum,
                        'new_line' => $newLineNum,
                        'content' => $item['content'],
                    ];
                    break;
                case 'added':
                    $newLineNum++;
                    $result[] = [
                        'type' => 'added',
                        'old_line' => null,
                        'new_line' => $newLineNum,
                        'content' => $item['content'],
                    ];
                    break;
                case 'removed':
                    $oldLineNum++;
                    $result[] = [
                        'type' => 'removed',
                        'old_line' => $oldLineNum,
                        'new_line' => null,
                        'content' => $item['content'],
                    ];
                    break;
            }
        }

        return $result;
    }

    private function lcsTable(array $a, array $b): array
    {
        $m = count($a);
        $n = count($b);
        $dp = array_fill(0, $m + 1, array_fill(0, $n + 1, 0));

        for ($i = 1; $i <= $m; $i++) {
            for ($j = 1; $j <= $n; $j++) {
                if ($a[$i - 1] === $b[$j - 1]) {
                    $dp[$i][$j] = $dp[$i - 1][$j - 1] + 1;
                } else {
                    $dp[$i][$j] = max($dp[$i - 1][$j], $dp[$i][$j - 1]);
                }
            }
        }

        return $dp;
    }

    private function buildDiff(array $dp, array $a, array $b, int $i, int $j, array &$diff): void
    {
        if ($i > 0 && $j > 0 && $a[$i - 1] === $b[$j - 1]) {
            $this->buildDiff($dp, $a, $b, $i - 1, $j - 1, $diff);
            $diff[] = ['type' => 'context', 'content' => $a[$i - 1]];
        } elseif ($j > 0 && ($i === 0 || $dp[$i][$j - 1] >= $dp[$i - 1][$j])) {
            $this->buildDiff($dp, $a, $b, $i, $j - 1, $diff);
            $diff[] = ['type' => 'added', 'content' => $b[$j - 1]];
        } elseif ($i > 0 && ($j === 0 || $dp[$i - 1][$j] > $dp[$i][$j - 1])) {
            $this->buildDiff($dp, $a, $b, $i - 1, $j, $diff);
            $diff[] = ['type' => 'removed', 'content' => $a[$i - 1]];
        }
    }
}
