<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * 传统后台应用升级弹窗版本排序契约测试（2.1.192）
 *
 * 用户需求：应用中心 → 应用更新 → 点击更新弹层，升级版本列表按最新版本号列到最上面，
 * 默认显示并选中最新的版本，其它版本默认收起；
 * 传统后台 resources/views/admin/app/index.blade.php 与 market.blade.php 需同步一致。
 */
class AdminAppUpgradeVersionOrderTest extends TestCase
{
    private function indexBlade(): string
    {
        $content = file_get_contents(resource_path('views/admin/app/index.blade.php'));
        $this->assertIsString($content);

        return $content;
    }

    private function marketBlade(): string
    {
        $content = file_get_contents(resource_path('views/admin/app/market.blade.php'));
        $this->assertIsString($content);

        return $content;
    }

    /** 已安装应用页：版本号降序、最新版本置顶默认选中、其它版本折叠收起 */
    public function test_已安装应用页升级弹窗最新版本置顶默认选中且其它版本收起(): void
    {
        $script = $this->indexBlade();

        $this->assertStringContainsString('function compareUpgradeVersions(v1, v2)', $script);
        $this->assertStringContainsString('return compareUpgradeVersions(b.item.version, a.item.version);', $script);
        $this->assertStringContainsString('var latestUpgrade = sortedUpgradeVersions.length ? sortedUpgradeVersions[0] : null;', $script);
        $this->assertStringContainsString('var olderUpgradeVersions = sortedUpgradeVersions.slice(1);', $script);
        // 最新版本置顶并默认选中（checked）
        $this->assertStringContainsString("renderUpgradeOption(latestUpgrade, '（最新版本）', true)", $script);
        $this->assertStringContainsString("(checked ? 'checked' : '')", $script);
        // 其它版本默认收起（display:none + 折叠条），且不再默认选中
        $this->assertStringContainsString('data-upgrade-older-toggle', $script);
        $this->assertStringContainsString("'<span>其它版本（' + olderUpgradeVersions.length + ' 个）</span>", $script);
        $this->assertStringContainsString('<div class="upgrade-older-list" data-upgrade-older-list style="display:none;max-height:300px;overflow-y:auto;">', $script);
        $this->assertStringContainsString("renderUpgradeOption(entry, label, false)", $script);
        $this->assertStringContainsString("var label = i === olderUpgradeVersions.length - 1 ? '（单步升级，推荐）' : '（跳跃升级）';", $script);
        // 折叠条点击展开/收起，展开后为隐藏时未测量的更新日志补挂「查看详情」
        $this->assertStringContainsString("layero.find('[data-upgrade-older-toggle]').off('click').on('click', function() {", $script);
        $this->assertStringContainsString("\$toggle.toggleClass('is-open', expand).attr('aria-expanded', expand ? 'true' : 'false');", $script);
        $this->assertStringContainsString('if (expand) setupUpgradeChangelogDetails();', $script);
        // 样式：折叠条、展开箭头旋转
        $this->assertStringContainsString('.upgrade-older-toggle {', $script);
        $this->assertStringContainsString('.upgrade-older-toggle.is-open i { transform: rotate(180deg); }', $script);
    }

    /** 应用市场页：升级弹窗与已安装应用页口径一致 */
    public function test_应用市场页升级弹窗最新版本置顶默认选中且其它版本收起(): void
    {
        $script = $this->marketBlade();

        $this->assertStringContainsString('function showMarketUpgradeDialog(appId, appName, currentVersion, availableVersions)', $script);
        $this->assertStringContainsString('return compareVersions(b.version, a.version);', $script);
        $this->assertStringContainsString('var latestVersion = sortedVersions.length ? sortedVersions[0] : null;', $script);
        $this->assertStringContainsString('var olderVersions = sortedVersions.slice(1);', $script);
        // 最新版本置顶并默认选中（checked）
        $this->assertStringContainsString("renderUpgradeOption(latestVersion, '（最新版本）', true)", $script);
        $this->assertStringContainsString("(checked ? 'checked' : '')", $script);
        // 其它版本默认收起（display:none + 折叠条）
        $this->assertStringContainsString('data-upgrade-older-toggle', $script);
        $this->assertStringContainsString("'<span>其它版本（' + olderVersions.length + ' 个）</span>", $script);
        $this->assertStringContainsString('<div class="upgrade-older-list" data-upgrade-older-list style="display:none;max-height:300px;overflow-y:auto;">', $script);
        $this->assertStringContainsString("renderUpgradeOption(v, label, false)", $script);
        $this->assertStringContainsString("var label = idx === olderVersions.length - 1 ? '（单步升级，推荐）' : '（跳跃升级）';", $script);
        // 折叠条点击展开/收起
        $this->assertStringContainsString("layero.find('[data-upgrade-older-toggle]').off('click').on('click', function() {", $script);
        $this->assertStringContainsString("\$toggle.toggleClass('is-open', expand).attr('aria-expanded', expand ? 'true' : 'false');", $script);
        // 样式：折叠条、展开箭头旋转
        $this->assertStringContainsString('.upgrade-older-toggle {', $script);
        $this->assertStringContainsString('.upgrade-older-toggle.is-open i { transform: rotate(180deg); }', $script);
    }
}