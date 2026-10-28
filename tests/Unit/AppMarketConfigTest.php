<?php

namespace Tests\Unit;

use Tests\TestCase;

class AppMarketConfigTest extends TestCase
{
    public function test_应用市场默认服务域名为v5服务域名(): void
    {
        $contents = file_get_contents(config_path('apps.php'));

        $this->assertStringContainsString(
            "env('APP_MARKET_URL', 'https://v5.cmspro.cn')",
            $contents
        );
        $this->assertStringNotContainsString('https://market.cmspro.com', $contents);
    }
}
