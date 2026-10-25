<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Parse definitions only. No migration is included and up/down never runs. */
final class Stage16AuthenticationMigrationTest extends TestCase
{
    private function code(string $name): string
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/database/migrations/2026_10_24_'.$name.'.php');
        $code = '';
        foreach (token_get_all($source, TOKEN_PARSE) as $token) {
            if (is_array($token)) {
                self::assertNotContains($token[0], [T_EVAL, T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE, T_EXIT]);
                if (!in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                    $code .= $token[1];
                }
            } else {
                $code .= $token;
            }
        }
        self::assertDoesNotMatchRegularExpression('/(?:DB::|PDO|->(?:insert|update|delete|truncate|change|rename|foreign|constrained)\s*\(|Schema::(?:connection|dropAllTables)|env\s*\()/i', $code);

        return preg_replace('/\s+/', '', $code);
    }

    public function testClientAddsOnlyStatusVerificationAndIdentityUniqueness(): void
    {
        $code = $this->code('000016_add_client_authentication_fields');
        self::assertStringContainsString("Schema::table('client',function(Blueprint\$table)", $code);
        self::assertStringContainsString("\$table->timestamp('email_verified_at')->nullable();", $code);
        self::assertStringContainsString("\$table->string('auth_status',20)->default('pending');", $code);
        self::assertStringContainsString("\$table->unique('email','client_email_unique');", $code);
        self::assertSame(2, substr_count($code, "Schema::table('client'"));
        self::assertSame(1, substr_count($code, '->timestamp('));
        self::assertSame(1, substr_count($code, '->string('));
        self::assertStringNotContainsString('remember_token', $code);
        self::assertStringNotContainsString("->default('active')", $code);
        self::assertStringNotContainsString("->dropColumn('email')", $code);
    }

    public function testAdministratorDefaultsDisabledAndRetainsSingularIdentity(): void
    {
        $code = $this->code('000017_add_administrator_authentication_fields');
        self::assertStringContainsString("Schema::table('user',function(Blueprint\$table)", $code);
        self::assertStringContainsString("\$table->boolean('auth_enabled')->default(false);", $code);
        self::assertStringContainsString("\$table->unique('login','user_login_unique');", $code);
        self::assertSame(1, substr_count($code, '->boolean('));
        self::assertStringNotContainsString("Schema::table('users'", $code);
        self::assertStringNotContainsString('email_verified_at', $code);
        self::assertStringNotContainsString('remember_token', $code);
    }

    public function testClientBrokerHasNativeHashStorageAndNoSpeculativeAdministratorRecovery(): void
    {
        $code = $this->code('000018_create_client_password_reset_tokens_table');
        self::assertStringContainsString("Schema::create('client_password_reset_tokens',function(Blueprint\$table)", $code);
        self::assertStringContainsString("\$table->engine='InnoDB';", $code);
        self::assertStringContainsString("\$table->charset='utf8mb4';", $code);
        self::assertStringContainsString("\$table->collation='utf8mb4_unicode_ci';", $code);
        self::assertStringContainsString("\$table->string('email',255)->primary();", $code);
        self::assertStringContainsString("\$table->string('token',255);", $code);
        self::assertStringContainsString("\$table->timestamp('created_at')->nullable();", $code);
        self::assertSame(2, substr_count($code, '->string('));
        self::assertSame(1, substr_count($code, '->timestamp('));
        self::assertStringNotContainsString('admin_password', $code);
        self::assertStringNotContainsString('foreign', $code);
    }

    public function testFifteenAcceptedMigrationsRemainByteIdenticalToCheckpoint(): void
    {
        $root = dirname(__DIR__, 2);
        // Expected hashes are from the accepted Stage 15 working source, pinned
        // independently by the reviewed plan. This assertion invokes no SQL/Git.
        require_once $root.'/tests/Support/Stage15DevelopmentPlan.php';
        $hashes = \Tests\Support\Stage15DevelopmentPlan::migrationHashes();
        self::assertIsArray($hashes, 'Accepted source manifest must remain available.');
        self::assertCount(15, $hashes);
        foreach ($hashes as $name => $hash) {
            self::assertSame($hash, hash_file('sha256', $root.'/database/migrations/'.$name), $name);
        }
    }
}
