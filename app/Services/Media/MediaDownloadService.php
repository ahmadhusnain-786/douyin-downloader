<?php

namespace App\Services\Media;

use App\DTOs\MediaSource;
use App\Services\Security\DownloadSecurityService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaDownloadService
{
    public function __construct(
        private readonly DownloadSecurityService $security,
    ) {}

    /**
     * Stream a remote media URL to the browser.
     *
     * Streams in 8KB chunks — the whole file never sits in PHP memory,
     * so even 500MB videos work fine.
     */
    public function stream(MediaSource $source, string $filename): StreamedResponse
    {
        // 1. Block SSRF: reject any remote URL that resolves to a private IP.
        $this->security->assertSafeRemoteUrl($source->url);

        // 2. Sanitize the filename — prevent header injection / path traversal.
        $safeFilename = $this->security->sanitizeFilename($filename);

        $url       = $source->url;
        $mime      = $source->mime ?: 'application/octet-stream';
        $userAgent = (string) config('douyin.user_agent');
        $connectTimeout = (int) config('douyin.connect_timeout', 5);

        $headers = [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'attachment; filename="' . $safeFilename . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
            'Pragma'              => 'no-cache',
            'X-Accel-Buffering'   => 'no', // for nginx later
        ];

        return new StreamedResponse(function () use ($url, $userAgent, $connectTimeout) {
            $this->pipeRemoteToOutput($url, $userAgent, $connectTimeout);
        }, 200, $headers);
    }

    /**
     * Pipe a remote URL straight to the PHP output buffer using cURL.
     * The CURLOPT_WRITEFUNCTION callback fires for each chunk cURL reads,
     * so memory usage stays flat regardless of file size.
     */
    private function pipeRemoteToOutput(string $url, string $userAgent, int $connectTimeout): void
    {
        // Turn off PHP output buffering so chunks go out immediately.
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        @ob_implicit_flush(true);
        @set_time_limit(0);
        ignore_user_abort(false);

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_HEADER         => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_CONNECTTIMEOUT => $connectTimeout,
            CURLOPT_TIMEOUT        => 0, // no overall timeout — video can be long
            CURLOPT_USERAGENT      => $userAgent,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_BUFFERSIZE     => 8192,
            CURLOPT_WRITEFUNCTION  => function ($ch, $data) {
                echo $data;

                if (connection_aborted()) {
                    return 0; // returning less than received aborts the transfer
                }

                return strlen($data);
            },
        ]);

        curl_exec($ch);

        $errno = curl_errno($ch);
        if ($errno && ! in_array($errno, [CURLE_ABORTED_BY_CALLBACK, CURLE_OPERATION_TIMEDOUT], true)) {
            \Illuminate\Support\Facades\Log::warning('media.stream.curl_error', [
                'errno'  => $errno,
                'error'  => curl_error($ch),
                'url'    => parse_url($url, PHP_URL_HOST) . parse_url($url, PHP_URL_PATH),
            ]);
        }

        curl_close($ch);
    }
}