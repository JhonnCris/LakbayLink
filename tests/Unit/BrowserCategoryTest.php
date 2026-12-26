<?php

namespace Tests\Unit;

use App\Domains\Administration\VisitorAnalyticsService;
use PHPUnit\Framework\TestCase;

class BrowserCategoryTest extends TestCase
{
    public function test_browser_specific_tokens_take_precedence_over_shared_engine_tokens(): void
    {
        $service = new VisitorAnalyticsService;
        $common = 'Mozilla/5.0 Chrome/125.0 Safari/537.36';
        $this->assertSame('Opera', $service->detectBrowserCategory($common.' OPR/109.0'));
        $this->assertSame('Edge', $service->detectBrowserCategory($common.' Edg/125.0'));
        $this->assertSame('Chrome', $service->detectBrowserCategory($common));
    }
}
