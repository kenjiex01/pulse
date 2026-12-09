<?php

namespace Tests\Unit;

use App\Services\SkolarisApiService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SkolarisEmployeeRequestPullSanitizeTest extends TestCase
{
    #[Test]
    public function test_sanitize_strips_signature_payload_from_pull_rows(): void
    {
        $service = app(SkolarisApiService::class);

        $row = $service->sanitizeEmployeeRequestPullRow([
            'request_id' => 1,
            'approvers' => [
                [
                    'name' => 'Dept Head',
                    'signature_data_uri' => 'data:image/png;base64,'.str_repeat('A', 5000),
                ],
            ],
            'prepared_by_signature_data_uri' => 'data:image/png;base64,BBBB',
        ]);

        $this->assertArrayNotHasKey('signature_data_uri', $row['approvers'][0]);
        $this->assertArrayNotHasKey('prepared_by_signature_data_uri', $row);
    }
}