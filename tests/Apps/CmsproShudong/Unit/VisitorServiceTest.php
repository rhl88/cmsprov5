<?php

namespace Tests\Apps\CmsproShudong\Unit;

use App\Apps\CmsproShudong\Models\Visitor;
use App\Apps\CmsproShudong\Services\VisitorService;
use Tests\Apps\CmsproShudong\TestCase;

class VisitorServiceTest extends TestCase
{
    public function test_generate_hash_is_deterministic_for_same_input_same_day(): void
    {
        // 同一请求同一天生成的哈希应稳定
        $service1 = app(VisitorService::class);
        $hash1 = $service1->generateHash();
        $hash2 = $service1->generateHash();
        $this->assertEquals($hash1, $hash2);
        $this->assertEquals(64, strlen($hash1)); // sha256 = 64 hex chars
    }

    public function test_get_or_create_visitor_persists_visitor(): void
    {
        $service = app(VisitorService::class);
        $visitor = $service->getOrCreate();
        $this->assertDatabaseHas('app_cmspro_shudong_visitors', ['id' => $visitor->id]);
        $this->assertNotEmpty($visitor->visitor_hash);
        $this->assertNotEmpty($visitor->nickname);
    }

    public function test_get_or_create_returns_existing_visitor(): void
    {
        $service = app(VisitorService::class);
        $visitor1 = $service->getOrCreate();
        $visitor2 = $service->getOrCreate();
        $this->assertEquals($visitor1->id, $visitor2->id);
    }

    public function test_nickname_format(): void
    {
        $service = app(VisitorService::class);
        $visitor = $service->getOrCreate();
        $this->assertMatchesRegularExpression('/^匿名同学#\d{5}$/', $visitor->nickname);
    }
}
