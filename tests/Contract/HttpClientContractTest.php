<?php

namespace Tests\Contract;

use App\Exceptions\HttpClientException;
use App\Services\Contracts\HttpClientInterface;
use App\Services\HttpClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HttpClientContractTest extends TestCase
{
    private function client(int $retry = 1): HttpClient
    {
        $client = new HttpClient();
        $client->config($retry, 0, 5, []);

        return $client;
    }

    public function test_is_bound_to_interface_in_container(): void
    {
        $this->assertInstanceOf(HttpClient::class, app(HttpClientInterface::class));
    }

    public function test_post_sends_json_body_and_decodes_json_response(): void
    {
        Http::fake(['*' => Http::response(['a' => 1], 200)]);

        $result = $this->client()->makeRequest('https://example.test/x', 'post', ['k' => 'v']);

        $this->assertSame(['a' => 1], $result);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === 'https://example.test/x'
            && $r->data() === ['k' => 'v']);
    }

    public function test_get_sends_params_as_query_string(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->client()->makeRequest('https://example.test/x', 'GET', ['k' => 'v']);

        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && str_contains($r->url(), 'k=v'));
    }

    public function test_auto_convert_false_returns_raw_body(): void
    {
        Http::fake(['*' => Http::response('raw-bytes', 200)]);

        $client = $this->client();

        $this->assertSame('raw-bytes', $client->makeRequest('https://example.test/x', 'post', [], false));
        $this->assertSame(200, $client->response->status());
    }

    public function test_unsupported_method_throws_http_client_exception(): void
    {
        Http::fake();

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('Invalid Method In makeRequest');
        $this->client()->makeRequest('https://example.test/x', 'put', []);
    }

    public function test_headers_from_config_are_sent(): void
    {
        Http::fake(['*' => Http::response([], 200)]);
        $client = new HttpClient();
        $client->config(1, 0, 5, ['X-Test' => 'yes']);

        $client->makeRequest('https://example.test/x', 'post', []);

        Http::assertSent(fn (Request $r) => $r->header('X-Test') === ['yes']);
    }

    public function test_server_error_without_retries_throws_http_client_exception(): void
    {
        Http::fake(['*' => Http::response('boom', 500)]);

        $this->expectException(HttpClientException::class);
        $this->expectExceptionMessage('HTTP request failed with status code: 500');
        $this->client(1)->makeRequest('https://example.test/x', 'post', []);
    }

    public function test_server_error_with_retries_pinned_throws_laravel_request_exception(): void
    {
        Http::fake(['*' => Http::response('boom', 500)]);

        $this->expectException(RequestException::class);
        $this->client(3)->makeRequest('https://example.test/x', 'post', []);
    }

    public function test_server_error_with_retries_retries_before_giving_up(): void
    {
        Http::fake(['*' => Http::response('boom', 500)]);

        try {
            $this->client(3)->makeRequest('https://example.test/x', 'post', []);
        } catch (RequestException) {
        }

        Http::assertSentCount(3);
    }

    public function test_connection_failure_propagates_connection_exception(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('timeout')]);

        $this->expectException(ConnectionException::class);
        $this->client(1)->makeRequest('https://example.test/x', 'post', []);
    }
}
