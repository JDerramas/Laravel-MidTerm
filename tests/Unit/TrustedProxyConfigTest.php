<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class TrustedProxyConfigTest extends TestCase
{
    public static function hostingSettings(): array
    {
        return [
            'Render automatic ingress' => ['true', false, ['REMOTE_ADDR', '10.0.0.0/8']],
            'direct host default' => [false, false, []],
            'disabled Render flag' => ['false', false, []],
            'explicit proxy ranges override Render' => ['true', ' 203.0.113.10, 10.0.0.0/8 ', ['203.0.113.10', '10.0.0.0/8']],
            'explicit empty override disables trust' => ['true', '', []],
        ];
    }

    #[DataProvider('hostingSettings')]
    public function test_proxy_config_respects_host_and_explicit_overrides(string|false $render, string|false $proxies, array $expected): void
    {
        $process = new Process([
            PHP_BINARY, '-r',
            'require "vendor/autoload.php"; echo json_encode(require "config/trustedproxy.php", JSON_THROW_ON_ERROR);',
        ], dirname(__DIR__, 2), ['RENDER' => $render, 'TRUSTED_PROXIES' => $proxies]);
        $process->mustRun();

        $this->assertSame(['render' => $render === 'true', 'proxies' => $expected], json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR));
    }
}
