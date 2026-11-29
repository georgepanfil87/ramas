<?php

namespace App\Domain\Fx;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;

/**
 * Downloads the BNR XML files over HTTPS, with the BNR_TIMEOUT_SECONDS timeout (docs/arhitectura.md §5).
 * Every failure becomes BnrUnavailable, which the FX service turns into `fx_status = pending`.
 */
final class HttpBnrClient implements BnrClient
{
    /** A yearly file is well under 1 MB; anything much larger is not a BNR file. */
    private const MAX_BYTES = 5 * 1024 * 1024;

    public function __construct(
        private readonly HttpFactory $http,
        private readonly string $baseUrl,
        private readonly int $timeoutSeconds,
    ) {}

    public function lastTenDays(): string
    {
        return $this->get('/nbrfxrates10days.xml');
    }

    public function year(int $year): string
    {
        return $this->get("/files/xml/years/nbrfxrates{$year}.xml");
    }

    private function get(string $path): string
    {
        try {
            $response = $this->http
                ->timeout($this->timeoutSeconds)
                ->connectTimeout($this->timeoutSeconds)
                ->accept('application/xml')
                // Never follow a redirect to plain HTTP, and not far.
                ->withOptions(['allow_redirects' => ['max' => 2, 'protocols' => ['https']]])
                ->get(rtrim($this->baseUrl, '/').$path)
                ->throw();
        } catch (ConnectionException $e) {
            throw BnrUnavailable::because('connection failed', $e);
        } catch (RequestException $e) {
            throw BnrUnavailable::because('HTTP '.$e->response->status(), $e);
        }

        $length = $response->header('Content-Length');
        if ($length !== '' && (int) $length > self::MAX_BYTES) {
            throw BnrUnavailable::because('response too large');
        }

        $body = $response->body();
        if (strlen($body) > self::MAX_BYTES) {
            throw BnrUnavailable::because('response too large');
        }

        return $body;
    }
}
