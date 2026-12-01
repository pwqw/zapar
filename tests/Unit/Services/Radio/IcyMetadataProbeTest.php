<?php

namespace Tests\Unit\Services\Radio;

use App\Models\RadioStation;
use App\Services\Network\Network;
use App\Services\Radio\IcyMetadataProbe;
use App\Services\Radio\RadioStreamConnector;
use App\Services\Radio\RadioStreamMetadata;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class IcyMetadataProbeTest extends TestCase
{
    #[Test]
    public function readsTheIcyTitleWithoutWaitingForOrReturningAudio(): void
    {
        ['stream' => $stream, 'process' => $process, 'stdout' => $stdout] = $this->openIcyStream(
            metaInt: 4,
            audioBytes: 4,
            blockUnits: 3,
            title: 'Daft Punk - Around the World',
        );

        $station = RadioStation::factory()->createOne();
        $connector = Mockery::mock(RadioStreamConnector::class);
        $connector->expects('connect')->once()->andReturn($stream);

        $startedAt = microtime(true);
        $title = (new IcyMetadataProbe($connector, timeoutSeconds: 5))->probe($station);
        $elapsed = microtime(true) - $startedAt;

        self::assertSame('Daft Punk - Around the World', $title);
        self::assertLessThan(1.0, $elapsed, 'The probe should stop reading once the metadata block is complete.');
        self::assertSame('Daft Punk - Around the World', RadioStreamMetadata::getCached($station)['stream_title']);
        self::assertSame('closed', $this->readLine($stdout), 'The probe should close the connection after the block.');

        $this->stopResponder($process, $stdout);
    }

    #[Test]
    public function doesNotConnectAgainWithinTheCacheTtl(): void
    {
        ['stream' => $stream, 'process' => $process, 'stdout' => $stdout] = $this->openIcyStream(
            metaInt: 4,
            audioBytes: 4,
            blockUnits: 3,
            title: 'Cached Once',
        );

        $station = RadioStation::factory()->createOne();
        $connector = Mockery::mock(RadioStreamConnector::class);
        $connector->expects('connect')->once()->andReturn($stream);

        $probe = new IcyMetadataProbe($connector, timeoutSeconds: 5);

        self::assertSame('Cached Once', $probe->probe($station));
        self::assertSame('Cached Once', $probe->probe($station));

        $this->readLine($stdout);
        $this->stopResponder($process, $stdout);
    }

    #[Test]
    public function returnsCachedTitleWithoutConnectingWhenFresh(): void
    {
        $station = RadioStation::factory()->createOne();

        RadioStreamMetadata::cache($station, 'Already Cached');

        $connector = Mockery::mock(RadioStreamConnector::class);
        $connector->shouldNotReceive('connect');

        self::assertSame('Already Cached', (new IcyMetadataProbe($connector))->probe($station));
    }

    #[Test]
    public function cachesTheAbsenceOfMetadataWhenTheStationDoesNotAdvertiseIcy(): void
    {
        ['stream' => $stream, 'process' => $process, 'stdout' => $stdout] = $this->openIcyStream(metaInt: null);

        $station = RadioStation::factory()->createOne();
        $connector = Mockery::mock(RadioStreamConnector::class);
        $connector->expects('connect')->once()->andReturn($stream);

        self::assertNull((new IcyMetadataProbe($connector))->probe($station));
        self::assertTrue(Cache::has(RadioStreamMetadata::cacheKey($station)));
        self::assertNull(RadioStreamMetadata::getCached($station)['stream_title']);

        $this->readLine($stdout);
        $this->stopResponder($process, $stdout);
    }

    #[Test]
    public function returnsNullWhenTheStreamEndsBeforeTheMetadataBlock(): void
    {
        ['stream' => $stream, 'process' => $process, 'stdout' => $stdout] = $this->openIcyStream(
            metaInt: 8,
            audioBytes: 2,
            closeImmediately: true,
        );

        $station = RadioStation::factory()->createOne();
        $connector = Mockery::mock(RadioStreamConnector::class);
        $connector->expects('connect')->once()->andReturn($stream);

        self::assertNull((new IcyMetadataProbe($connector))->probe($station));

        $this->stopResponder($process, $stdout);
    }

    #[Test]
    public function returnsNullWhenTheStreamTimesOut(): void
    {
        ['stream' => $stream, 'process' => $process, 'stdout' => $stdout] = $this->openIcyStream(
            metaInt: 8,
            audioBytes: 0,
            closeDelay: 2.0,
        );

        $station = RadioStation::factory()->createOne();
        $connector = Mockery::mock(RadioStreamConnector::class);
        $connector->expects('connect')->once()->andReturn($stream);

        self::assertNull((new IcyMetadataProbe($connector, timeoutSeconds: 1))->probe($station));

        $this->stopResponder($process, $stdout);
    }

    #[Test]
    public function returnsNullWhenTheMetadataBlockHasZeroLength(): void
    {
        ['stream' => $stream, 'process' => $process, 'stdout' => $stdout] = $this->openIcyStream(
            metaInt: 4,
            audioBytes: 4,
            blockUnits: 0,
        );

        $station = RadioStation::factory()->createOne();
        $connector = Mockery::mock(RadioStreamConnector::class);
        $connector->expects('connect')->once()->andReturn($stream);

        self::assertNull((new IcyMetadataProbe($connector))->probe($station));

        $this->readLine($stdout);
        $this->stopResponder($process, $stdout);
    }

    #[Test]
    public function returnsNullWhenTheIcyTitleIsEmpty(): void
    {
        ['stream' => $stream, 'process' => $process, 'stdout' => $stdout] = $this->openIcyStream(
            metaInt: 4,
            audioBytes: 4,
            blockUnits: 1,
            title: '',
        );

        $station = RadioStation::factory()->createOne();
        $connector = Mockery::mock(RadioStreamConnector::class);
        $connector->expects('connect')->once()->andReturn($stream);

        self::assertNull((new IcyMetadataProbe($connector))->probe($station));

        $this->readLine($stdout);
        $this->stopResponder($process, $stdout);
    }

    #[Test]
    public function returnsNullWithoutConnectingWhenTheHostIsNotPublic(): void
    {
        $station = RadioStation::factory()->createOne(['url' => 'http://127.0.0.1:1/stream']);

        $network = Mockery::mock(Network::class);
        $network->expects('resolveUrlToPublicIps')->with($station->url)->andReturn([]);

        self::assertNull((new IcyMetadataProbe(new RadioStreamConnector($network)))->probe($station));
    }

    #[Test]
    public function doesNotLogTheStreamUrlOrCredentials(): void
    {
        Log::spy();

        $station = RadioStation::factory()->createOne(['url' => 'http://user:secret@radio.test/stream']);

        $connector = Mockery::mock(RadioStreamConnector::class);
        $connector
            ->expects('connect')
            ->andThrow(new RuntimeException('failed to open http://user:secret@radio.test/stream'));

        self::assertNull((new IcyMetadataProbe($connector))->probe($station));

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(static function (string $message): bool {
                return !str_contains($message, 'radio.test') && !str_contains($message, 'secret');
            });
    }

    #[Test]
    public function doesNotOpenASecondConnectionWhileAnotherProbeHoldsTheLock(): void
    {
        $station = RadioStation::factory()->createOne();

        $heldLock = Cache::lock("radio.icy-probe.{$station->id}", 30);
        self::assertTrue($heldLock->get());

        $connector = Mockery::mock(RadioStreamConnector::class);
        $connector->shouldNotReceive('connect');

        $result = (new IcyMetadataProbe($connector))->probe($station);

        self::assertNull($result);
        self::assertFalse(Cache::has(RadioStreamMetadata::cacheKey($station)));

        $heldLock->release();
    }

    /**
     * @return array{process: resource, stdout: resource, stream: resource|false}
     */
    private function openIcyStream(
        ?int $metaInt,
        int $audioBytes = 0,
        int $blockUnits = 0,
        string $title = 'Artist - Song',
        int $trailingBytes = 0,
        float $closeDelay = 0.0,
        bool $closeImmediately = false,
    ): array {
        $config = json_encode([
            'metaInt' => $metaInt,
            'audioBytes' => $audioBytes,
            'blockUnits' => $blockUnits,
            'title' => $title,
            'trailingBytes' => $trailingBytes,
            'closeDelay' => $closeDelay,
            'closeImmediately' => $closeImmediately,
        ]);

        $script = <<<'PHP'
            $config = json_decode($argv[1], true);

            $server = stream_socket_server('tcp://127.0.0.1:0');
            echo explode(':', stream_socket_get_name($server, false))[1] . PHP_EOL;
            flush();

            $connection = stream_socket_accept($server, 10);
            stream_get_line($connection, 8192, "\r\n\r\n");

            $headers = "HTTP/1.0 200 OK\r\nContent-Type: audio/mpeg\r\n";

            if ($config['metaInt'] !== null) {
                $headers .= 'icy-metaint: ' . $config['metaInt'] . "\r\n";
            }

            if ($config['closeImmediately']) {
                fwrite($connection, $headers . "\r\n");
                fclose($connection);
                exit(0);
            }

            $body = str_repeat('a', $config['audioBytes']);

            if ($config['blockUnits'] > 0) {
                $body .= chr($config['blockUnits']);
                $body .= str_pad("StreamTitle='" . $config['title'] . "';", $config['blockUnits'] * 16, "\0");
            } elseif ($config['blockUnits'] === 0 && $config['audioBytes'] > 0) {
                $body .= chr(0);
            }

            $body .= str_repeat('b', $config['trailingBytes']);

            fwrite($connection, $headers . "\r\n" . $body);

            if ($config['closeDelay'] > 0) {
                usleep((int) ($config['closeDelay'] * 1_000_000));
            }

            stream_set_timeout($connection, 3);
            fread($connection, 1);
            echo stream_get_meta_data($connection)['timed_out'] ? 'open' : 'closed';
            echo PHP_EOL;

            fclose($connection);
            PHP;

        $process = proc_open(
            [PHP_BINARY, '-r', $script, $config],
            [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
        );

        $stdout = $pipes[1];
        $port = (int) trim((string) fgets($stdout));
        $stream = fopen("http://127.0.0.1:$port/stream", 'r');

        return ['process' => $process, 'stdout' => $stdout, 'stream' => $stream];
    }

    /**
     * @param resource $stdout
     */
    private function readLine(mixed $stdout): string
    {
        return trim((string) fgets($stdout));
    }

    /**
     * @param resource $process
     * @param resource $stdout
     */
    private function stopResponder(mixed $process, mixed $stdout): void
    {
        proc_terminate($process);
        fclose($stdout);
        proc_close($process);
    }
}
