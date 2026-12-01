<?php

namespace Tests\Unit\Features\Auth\Rules;

use App\Features\Auth\Rules\LegalUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LegalUrlTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function acceptedUrls(): array
    {
        return [
            'absolute https' => ['https://example.com/terms'],
            'absolute http' => ['http://example.com/privacy'],
            'uppercase scheme' => ['HTTPS://Example.com/Path'],
            'site path' => ['/terms'],
            'nested site path' => ['/legal/privacy'],
            'site path with query' => ['/legal/privacy?lang=en'],
        ];
    }

    /** @return array<string, array{string, string}> */
    public static function rejectedUrls(): array
    {
        return [
            'javascript scheme' => ['javascript:alert(1)', 'legal_url_scheme'],
            'data scheme' => ['data:text/html,hi', 'legal_url_scheme'],
            'ftp scheme' => ['ftp://example.com', 'legal_url_scheme'],
            'protocol relative' => ['//example.com/path', 'legal_url_protocol_relative'],
            'embedded credentials' => ['https://user:pass@example.com', 'legal_url_credentials'],
            'username only' => ['https://user@example.com', 'legal_url_credentials'],
            'empty' => ['', 'legal_url_invalid'],
            'garbage' => ['not a url', 'legal_url_invalid'],
            'missing host' => ['https://', 'legal_url_invalid'],
            'whitespace' => ['/terms page', 'legal_url_invalid'],
            'backslash' => ['https://example.com\\evil', 'legal_url_invalid'],
        ];
    }

    #[Test]
    #[DataProvider('acceptedUrls')]
    public function acceptsSafeLinks(string $url): void
    {
        self::assertTrue(LegalUrl::isValid($url));
        self::assertNull($this->failureMessage($url));
    }

    #[Test]
    #[DataProvider('rejectedUrls')]
    public function rejectsUnsafeLinks(string $url, string $messageKey): void
    {
        self::assertFalse(LegalUrl::isValid($url));
        self::assertSame(__('app.' . $messageKey), $this->failureMessage($url));
    }

    #[Test]
    public function translatesEveryFailureReason(): void
    {
        app()->setLocale('en');

        self::assertSame(
            'This link uses an unsupported scheme. Use http or https.',
            $this->failureMessage('javascript:alert(1)'),
        );
        self::assertSame(
            'Remove the username and password from the link.',
            $this->failureMessage('https://user:pass@example.com'),
        );
        self::assertSame(
            'Links that start with // are not allowed. Use https:// or a single / for a path on this site.',
            $this->failureMessage('//example.com'),
        );
        self::assertSame(
            'Enter a valid http or https address, or a path on this site.',
            $this->failureMessage('garbage'),
        );

        app()->setLocale('es');

        self::assertSame(
            'Este enlace usa un esquema no admitido. Usá http o https.',
            $this->failureMessage('javascript:alert(1)'),
        );
        self::assertSame(
            'Quitá el usuario y la contraseña del enlace.',
            $this->failureMessage('https://user:pass@example.com'),
        );
        self::assertSame(
            'Los enlaces que empiezan con // no están permitidos. Usá https:// o una sola / para una ruta de este sitio.',
            $this->failureMessage('//example.com'),
        );
        self::assertSame(
            'Ingresá una dirección http o https válida, o una ruta de este sitio.',
            $this->failureMessage('garbage'),
        );
    }

    private function failureMessage(mixed $value): ?string
    {
        $message = null;

        (new LegalUrl())->validate('url', $value, static function (string $failedMessage) use (&$message): void { // @phpstan-ignore argument.type
            $message = $failedMessage;
        });

        return $message;
    }
}
