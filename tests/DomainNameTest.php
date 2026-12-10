<?php

/*
 * This file is part of Chevere.
 *
 * (c) Rodolfo Berrios <rodolfo@chevere.org>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Chevere\Tests;

use Chevere\Standard\DomainName;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DomainNameTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function dataProviderValid(): array
    {
        return [
            'lowercase' => ['img.example.com', 'img.example.com'],
            'uppercase' => ['IMG.Example.COM', 'img.example.com'],
            'trailing dot' => ['img.example.com.', 'img.example.com'],
            'whitespace' => ['  img.example.com ', 'img.example.com'],
            'idn' => ['Café.Example.com', 'xn--caf-dma.example.com'],
            'punycode uppercase' => ['XN--CAF-DMA.example.com', 'xn--caf-dma.example.com'],
            'hyphen' => ['my-images.example.co.uk', 'my-images.example.co.uk'],
        ];
    }

    #[DataProvider('dataProviderValid')]
    public function testNormalize(string $input, string $expected): void
    {
        $this->assertSame($expected, DomainName::normalize($input));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function dataProviderInvalid(): array
    {
        return [
            'empty' => ['', 'Empty domain name'],
            'whitespace only' => ['   ', 'Empty domain name'],
            'dot only' => [' . ', 'Empty domain name'],
            'no dot' => ['localhost', 'Invalid domain name `localhost`'],
            'no dot normalized' => [' LOCALHOST. ', 'Invalid domain name `localhost`'],
            'space inside' => ['Img Example.com', 'Invalid domain name `img example.com`'],
            'underscore' => ['img_x.example.com', 'Invalid domain name `img_x.example.com`'],
            'underscore idn' => ['Ünder_score.com', 'Invalid domain name `xn--nder_score-8db.com`'],
            'leading hyphen' => ['-img.example.com', 'Invalid domain name `-img.example.com`'],
            'empty label' => [' IMG..Example.com. ', 'Invalid domain name `IMG..Example.com`'],
            'empty label idn' => ['Café..com', 'Invalid domain name `Café..com`'],
            'scheme' => ['https://img.example.com', 'Invalid domain name `https://img.example.com`'],
            'path' => ['img.example.com/path', 'Invalid domain name `img.example.com/path`'],
            'label too long' => [
                str_repeat('a', 64) . '.example.com',
                'Invalid domain name `' . str_repeat('a', 64) . '.example.com`',
            ],
            'ending numeric' => ['Example.123', 'Invalid domain name `example.123`'],
            'IPv4' => ['127.0.0.1', 'Invalid domain name `127.0.0.1`'],
            'IPv6' => ['[::1]', 'Invalid domain name `[::1]`'],
        ];
    }

    #[DataProvider('dataProviderInvalid')]
    public function testNormalizeInvalid(string $input, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        DomainName::normalize($input);
    }
}
