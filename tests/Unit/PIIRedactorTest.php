<?php

namespace Tests\Unit;

use App\Utils\PIIRedactor;
use PHPUnit\Framework\TestCase;

class PIIRedactorTest extends TestCase
{
    /**
     * Test email masking
     */
    public function test_redacts_email_address(): void
    {
        $data = ['email' => 'joao.silva@example.com'];
        $redacted = PIIRedactor::redactByKeys($data);

        // Email should be masked: jo**@ex***le.com (pattern varies)
        $this->assertNotEquals('joao.silva@example.com', $redacted['email']);
        $this->assertStringContainsString('@', $redacted['email']);
        // First 2 and last 2 characters should be visible
        $this->assertStringContainsString('jo', $redacted['email']);
    }

    /**
     * Test phone masking
     */
    public function test_redacts_phone_number(): void
    {
        $data = ['phone' => '11998765432'];
        $redacted = PIIRedactor::redactByKeys($data);

        // Phone should be masked
        $this->assertNotEquals('11998765432', $redacted['phone']);
        // First 2 digits and last 4 should be visible
        $this->assertStringContainsString('11', $redacted['phone']);
    }

    /**
     * Test CPF masking
     */
    public function test_redacts_cpf(): void
    {
        $data = ['cpf' => '123.456.789-01'];
        $redacted = PIIRedactor::redactByKeys($data);

        // CPF should be masked
        $this->assertNotEquals('123.456.789-01', $redacted['cpf']);
        // First 8 characters should be visible
        $this->assertStringContainsString('123.456.', $redacted['cpf']);
    }

    /**
     * Test nested array redaction
     */
    public function test_redacts_nested_arrays(): void
    {
        $data = [
            'customer' => [
                'name' => 'João Silva',
                'email' => 'joao@example.com',
                'contact' => [
                    'phone' => '11998765432',
                    'alternate_email' => 'alternate@example.com',
                ]
            ]
        ];

        $redacted = PIIRedactor::redactByKeys($data);

        // All emails should be masked
        $this->assertNotEquals('joao@example.com', $redacted['customer']['email']);
        $this->assertNotEquals('alternate@example.com', $redacted['customer']['contact']['alternate_email']);
    }

    /**
     * Test non-sensitive fields are not masked
     */
    public function test_does_not_mask_non_sensitive_fields(): void
    {
        $data = [
            'id' => 123,
            'hotel_name' => 'Hotel Example',
            'room_number' => 'A101',
        ];

        $redacted = PIIRedactor::redactByKeys($data);

        // Non-sensitive fields should remain unchanged
        $this->assertEquals(123, $redacted['id']);
        $this->assertEquals('Hotel Example', $redacted['hotel_name']);
        $this->assertEquals('A101', $redacted['room_number']);
    }

    /**
     * Test custom keys can be redacted
     */
    public function test_redacts_custom_keys(): void
    {
        $data = [
            'username' => 'joao_silva',
            'password' => 'secret123',
            'api_token' => 'token_abc123def456',
        ];

        $redacted = PIIRedactor::redactByKeys($data, ['username', 'password']);

        // Default sensitive keys + custom keys should be masked
        $this->assertNotEquals('joao_silva', $redacted['username']);
        $this->assertNotEquals('secret123', $redacted['password']);
    }

    /**
     * Test empty and null values
     */
    public function test_handles_empty_and_null_values(): void
    {
        $data = [
            'email' => null,
            'phone' => '',
            'cpf' => 'invalid_format',
        ];

        $redacted = PIIRedactor::redactByKeys($data);

        // Should handle null and empty gracefully
        $this->assertNull($redacted['email']);
        $this->assertEquals('', $redacted['phone']);
    }
}
