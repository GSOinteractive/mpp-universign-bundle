<?php

declare(strict_types=1);

namespace Mpp\UniversignBundle\Tests\Unit\Requester;

use PhpXmlRpc\Client;
use PhpXmlRpc\Request;
use PhpXmlRpc\Response;

final class FakeXmlRpcClient extends Client
{
    public ?Request $lastRequest = null;

    public function __construct(private readonly Response $response)
    {
        parent::__construct('https://example.invalid/sign/rpc/');
    }

    public function send($req, $timeout = 0, $method = '')
    {
        $this->lastRequest = $req;

        return $this->response;
    }
}
