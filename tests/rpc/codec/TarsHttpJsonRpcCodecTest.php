<?php

declare(strict_types=1);

namespace kuiper\rpc\tests\codec;

use kuiper\rpc\codec\HttpJsonRpcCodec;
use kuiper\rpc\codec\TarsHttpJsonRpcCodec;
use kuiper\rpc\exception\JsonRpcServerException;
use kuiper\rpc\exception\RpcResponseException;
use kuiper\rpc\JsonRpcErrorCode;
use kuiper\rpc\message\RpcMethod;
use kuiper\rpc\message\RpcRequest;
use kuiper\rpc\message\RpcResponse;
use kuiper\rpc\message\ServiceLocatorImpl;
use kuiper\rpc\transporter\message\HttpTransportRequest;
use kuiper\rpc\transporter\message\HttpTransportResponse;
use PHPUnit\Framework\TestCase;

/**
 * TARS RPC 报文：多返回值、out 参数、业务错误码.
 */
class TarsHttpJsonRpcCodecTest extends TestCase
{
    private TarsHttpJsonRpcCodec $codec;

    private RpcRequest $request;

    protected function setUp(): void
    {
        $this->codec = new TarsHttpJsonRpcCodec();
        $this->request = new RpcRequest(
            new RpcMethod('Demo', new ServiceLocatorImpl('Demo', '', '1.0'), 'query', ['ip' => '1.1.1.1'])
        );
    }

    // --- 服务端：响应编码 ---

    public function testSingleReturnValueIsNotWrappedInArray(): void
    {
        $content = $this->encode(new RpcResponse($this->request, [['id' => 1]]));

        $this->assertSame(['id' => 1], $content['result']);
    }

    public function testMultipleReturnValuesAreKeptAsArray(): void
    {
        $content = $this->encode(new RpcResponse($this->request, [true, 'ok', 3]));

        $this->assertSame([true, 'ok', 3], $content['result']);
    }

    public function testNamedOutParamsAreKeptAsObject(): void
    {
        $content = $this->encode(new RpcResponse($this->request, ['' => true, 'errorMsg' => 'ok', 'count' => 3]));

        $this->assertSame(['' => true, 'errorMsg' => 'ok', 'count' => 3], $content['result']);
    }

    public function testEmptyResultBecomesNull(): void
    {
        $this->assertNull($this->encode(new RpcResponse($this->request, []))['result']);
    }

    public function testExtendedFieldIsEchoed(): void
    {
        $request = $this->request->withAttribute('jsonrpc.extended', ['traceId' => 'abc']);
        $content = $this->encode(new RpcResponse($request, [true], new \RuntimeException('boom')));

        $this->assertSame(['traceId' => 'abc'], $content['@extended']);
        $this->assertSame(-32603, $content['error']['code']);
    }

    public function testBusinessExceptionCodeIsPreserved(): void
    {
        $content = $this->encode(new RpcResponse($this->request, [], new \RuntimeException('biz', 1011400)));

        $this->assertSame(1011400, $content['error']['code']);
        $this->assertSame('biz', $content['error']['message']);
    }

    public function testBusinessCodeOfWrappedServerExceptionIsPreserved(): void
    {
        // 服务端把业务异常包装成 JsonRpcServerException(INTERNAL_ERROR)，TARS 报文要还原业务错误码
        $error = new JsonRpcServerException(JsonRpcErrorCode::INTERNAL_ERROR, 'invalid ip', new \RuntimeException('invalid ip', 1011401));
        $content = $this->encode(new RpcResponse($this->request, [], $error));

        $this->assertSame(1011401, $content['error']['code']);
        $this->assertSame('invalid ip', $content['error']['message']);
    }

    public function testProtocolLevelErrorKeepsStandardCode(): void
    {
        $error = new JsonRpcServerException(JsonRpcErrorCode::METHOD_NOT_FOUND, 'not found', new \TypeError('bad args'));
        $content = $this->encode(new RpcResponse($this->request, [], $error));

        $this->assertSame(-32601, $content['error']['code']);
    }

    // --- 服务端：请求解码 ---

    public function testDecodeRequestKeepsExtendedField(): void
    {
        $request = $this->codec->decodeRequest($this->transportRequest('{"jsonrpc":"2.0","method":"Demo.query","params":["1.1.1.1"],"id":1,"@extended":{"traceId":"abc"}}'));

        $this->assertSame(['traceId' => 'abc'], $request->getAttribute('jsonrpc.extended'));
        $this->assertSame(['1.1.1.1'], $request->getRpcMethod()->getArguments());
    }

    // --- 客户端：响应解码 ---

    public function testClientDecodesBareObjectAsSingleReturnValue(): void
    {
        $response = $this->decode('{"jsonrpc":"2.0","id":1,"result":{"country":"US","longitude":-77}}');

        $this->assertSame([['country' => 'US', 'longitude' => -77]], $response->getResult());
    }

    public function testClientDecodesScalarResult(): void
    {
        $this->assertSame([42], $this->decode('{"jsonrpc":"2.0","id":1,"result":42}')->getResult());
        $this->assertSame([], $this->decode('{"jsonrpc":"2.0","id":1,"result":null}')->getResult());
    }

    public function testClientKeepsBareArrayReturnValueWhenMethodHasNoOutParams(): void
    {
        // 方法本身返回数组：不能被误判成多返回值
        $this->assertSame([['a', 'b']], $this->decode('{"jsonrpc":"2.0","id":1,"result":["a","b"]}')->getResult());
    }

    public function testClientDecodesPositionalOutParams(): void
    {
        $request = $this->requestFor('multi', ['id' => 1]);
        $response = $this->codec->decodeResponse($this->transportResponse('{"jsonrpc":"2.0","id":1,"result":[true,"ok",3]}'), $request);

        $this->assertSame([true, 'ok', 3], $response->getResult());
    }

    public function testClientDecodesNamedOutParams(): void
    {
        $request = $this->requestFor('multi', ['id' => 1]);
        $response = $this->codec->decodeResponse($this->transportResponse('{"jsonrpc":"2.0","id":1,"result":{"":true,"errorMsg":"ok","count":3}}'), $request);

        $this->assertSame(['' => true, 'errorMsg' => 'ok', 'count' => 3], $response->getResult());
    }

    public function testClientEchoesExtendedFieldOnResponse(): void
    {
        $response = $this->decode('{"jsonrpc":"2.0","id":1,"result":1,"@extended":{"traceId":"abc"}}');

        $this->assertSame(['traceId' => 'abc'], $response->getRequest()->getAttribute('jsonrpc.extended'));
    }

    public function testClientReceivesBusinessErrorCode(): void
    {
        $response = $this->decode('{"jsonrpc":"2.0","id":1,"error":{"code":1011401,"message":"IP地址不合法"}}');

        $error = $response->getError();
        $this->assertInstanceOf(RpcResponseException::class, $error);
        $this->assertSame(1011401, $error->getRpcCode());
        $this->assertSame('IP地址不合法', $error->getMessage());
    }

    // --- 客户端：请求编码 ---

    public function testRequestParamsArePositional(): void
    {
        $content = json_decode($this->codec->encodeRequest($this->request)->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('Demo.query', $content['method']);
        $this->assertSame(['1.1.1.1'], $content['params']);
        $this->assertSame('2.0', $content['jsonrpc']);
    }

    public function testRequestCarriesExtendedField(): void
    {
        $request = $this->request->withAttribute('jsonrpc.extended', ['traceId' => 'abc']);
        $content = json_decode($this->codec->encodeRequest($request)->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(['traceId' => 'abc'], $content['@extended']);
    }

    // --- codec 选择 ---

    public function testSupports(): void
    {
        $this->assertTrue($this->codec->supports('http', 'jsonrpc'));
        $this->assertTrue($this->codec->supports('http', 'tars'));
        $this->assertFalse($this->codec->supports('tcp', 'tars'));
        $this->assertFalse($this->codec->supports('http', 'hessian'));
        // v08 / legacy-v08 别名已移除
        $this->assertFalse($this->codec->supports('http', 'v08'));
        $this->assertFalse($this->codec->supports('http', 'legacy-v08'));
    }

    public function testDefaultCodecOnlySupportsJsonRpc(): void
    {
        $codec = new HttpJsonRpcCodec();

        $this->assertTrue($codec->supports('http', 'jsonrpc'));
        $this->assertFalse($codec->supports('http', 'tars'));
    }

    public function testDefaultCodecStillWrapsResult(): void
    {
        // 对照：JSON-RPC 2.0 codec 的 result 始终是数组
        $codec = new HttpJsonRpcCodec();
        $content = json_decode(
            $codec->encodeResponse(new RpcResponse($this->request, ['id' => 1]))->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->assertSame(['id' => 1], $content['result']);
    }

    // --- 辅助 ---

    private function requestFor(string $method, array $arguments): RpcRequest
    {
        return new RpcRequest(new RpcMethod(new TarsCodecFixtureService(), new ServiceLocatorImpl('Demo', '', '1.0'), $method, $arguments));
    }

    private function decode(string $content): \kuiper\rpc\message\RpcResponseInterface
    {
        return $this->codec->decodeResponse($this->transportResponse($content), $this->request);
    }

    private function transportRequest(string $content): HttpTransportRequest
    {
        return new HttpTransportRequest('http://rpc.test/rpc', 'POST', $content, ['Content-Type' => 'application/json']);
    }

    private function transportResponse(string $content): HttpTransportResponse
    {
        return new HttpTransportResponse(200, $content, ['Content-Type' => 'application/json']);
    }

    /**
     * @return array<string, mixed>
     */
    private function encode(RpcResponse $response): array
    {
        $transport = $this->codec->encodeResponse($response);
        $this->assertInstanceOf(HttpTransportResponse::class, $transport);

        return json_decode($transport->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}

class TarsCodecFixtureService
{
    public function multi(int $_id, ?string &$_errorMsg, ?int &$_count): bool
    {
        return true;
    }
}
