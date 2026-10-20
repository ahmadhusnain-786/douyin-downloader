<?php

namespace Tests\Unit;

use App\Exceptions\Douyin\InvalidUrlException;
use App\Exceptions\Douyin\UnsupportedUrlException;
use App\Services\Douyin\DouyinUrlParser;
use Tests\TestCase;

class UrlParserTest extends TestCase
{
    private DouyinUrlParser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new DouyinUrlParser();
    }

    public function test_it_extracts_url_from_share_text(): void
    {
        $text = '7.63 复制打开抖音 https://v.douyin.com/iRabc123/ 看看作品';
        $this->assertEquals('https://v.douyin.com/iRabc123/', $this->parser->extract($text));
    }

    public function test_it_normalizes_short_links(): void
    {
        $this->assertEquals('https://v.douyin.com/iRabc123/', $this->parser->normalize('https://v.douyin.com/iRabc123'));
    }

    public function test_it_extracts_video_id(): void
    {
        $url = 'https://www.douyin.com/video/7123456789012345678';
        $this->assertEquals('7123456789012345678', $this->parser->extractVideoId($url));
    }

    public function test_it_rejects_private_ips(): void
    {
        $this->expectException(InvalidUrlException::class);
        $this->parser->normalize('https://192.168.1.1/video/7123456789012345678');
    }

    public function test_it_rejects_non_douyin_hosts(): void
    {
        $this->expectException(UnsupportedUrlException::class);
        $this->parser->normalize('https://youtube.com/watch?v=123');
    }
}