<?php

declare(strict_types=1);

/*
 * This file is a part of the DiscordPHP-Bridge project.
 *
 * Copyright (c) 2026-present Valithor Obsidion <valithor@discordphp.org>
 *
 * This file is subject to the MIT license that is bundled
 * with this source code in the LICENSE.md file.
 */

namespace Bridge\Tests;

use Bridge\Bot;
use Bridge\Config;
use Bridge\Environment;
use Bridge\Store;
use Bridge\Support\Filesystem;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use React\Dns\Config\Config as DnsConfig;
use React\Dns\Resolver\ResolverInterface;
use React\EventLoop\StreamSelectLoop;

final class WindowsDnsAndVoiceDefaultsTest extends TestCase
{
    public function testDnsSocketOptionsFromAcceptsStringConfigAndResolver(): void
    {
        $config = new DnsConfig();
        $config->nameservers = ['192.0.2.53', '192.0.2.54'];
        $resolver = $this->createMock(ResolverInterface::class);

        $this->assertSame(['dns' => '192.0.2.53'], Bot::dnsSocketOptionsFrom('192.0.2.53'));
        $this->assertSame(['dns' => $config], Bot::dnsSocketOptionsFrom($config));
        $this->assertSame(['dns' => $resolver], Bot::dnsSocketOptionsFrom($resolver));
    }

    public function testDnsSocketOptionsFromRejectsEmptyOrInvalidValues(): void
    {
        $emptyConfig = new DnsConfig();

        $this->assertSame([], Bot::dnsSocketOptionsFrom(''));
        $this->assertSame([], Bot::dnsSocketOptionsFrom(null));
        $this->assertSame([], Bot::dnsSocketOptionsFrom(true));
        $this->assertSame([], Bot::dnsSocketOptionsFrom(false));
        $this->assertSame([], Bot::dnsSocketOptionsFrom($emptyConfig));
    }

    public function testVoiceClientIsDisabledByDefaultAndCanBeOverridden(): void
    {
        $dir = sys_get_temp_dir() . '/bridge-dns-voice-' . bin2hex(random_bytes(6));
        mkdir($dir);

        try {
            $environment = Environment::fromArray(['DISCORD_TOKEN' => 'test.token.here'], $dir . '/.env');
            $config = Config::fromEnvironment($environment, $dir . '/bridges.json');
            $store = new Store($config->storePath, Filesystem::blocking());

            $defaultBot = new Bot($config, $store, [
                'logger' => new NullLogger(),
                'loop' => new StreamSelectLoop(),
                'socket_options' => ['dns' => '192.0.2.53'],
            ]);
            $this->assertTrue($defaultBot->options['disableVoiceClient']);

            $voiceBot = new Bot($config, $store, [
                'logger' => new NullLogger(),
                'loop' => new StreamSelectLoop(),
                'disableVoiceClient' => false,
                'socket_options' => ['dns' => '192.0.2.53'],
            ]);
            $this->assertFalse($voiceBot->options['disableVoiceClient']);
        } finally {
            array_map('unlink', glob($dir . '/*') ?: []);
            rmdir($dir);
        }
    }
}
