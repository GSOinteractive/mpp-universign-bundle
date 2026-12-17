<?php

declare(strict_types=1);

namespace Mpp\UniversignBundle\Tests\Unit\Requester;

use Mpp\UniversignBundle\Model\TransactionInfo;
use Mpp\UniversignBundle\Model\TransactionResponse;
use Mpp\UniversignBundle\Requester\Signer;
use PhpXmlRpc\Client;
use PhpXmlRpc\PhpXmlRpc;
use PhpXmlRpc\Request;
use PhpXmlRpc\Response;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Routing\Router;

final class SignerTest extends TestCase
{
    public function testATransactionRequestedFromUniversignReturnsItsIdAndUrl(): void
    {
        $client = new FakeXmlRpcClient(new Response(['id' => 'tx-1', 'url' => 'https://sign.example/tx-1']));
        $signer = $this->signer($client);

        $response = $signer->requestTransaction($signer->initiateTransactionRequest(self::transactionOptions()));

        self::assertSame(TransactionResponse::STATE_SUCCESS, $response->getState());
        self::assertSame('tx-1', $response->getId());
        self::assertSame('https://sign.example/tx-1', $response->getUrl());
        self::assertNotNull($client->lastRequest);
        self::assertSame('requester.requestTransaction', $client->lastRequest->method());
    }

    public function testATransactionRefusedByUniversignComesBackAsAnError(): void
    {
        $signer = $this->signer(new FakeXmlRpcClient(new Response(0, 73010, 'Invalid IBAN')));

        $response = $signer->requestTransaction($signer->initiateTransactionRequest(self::transactionOptions()));

        self::assertSame(TransactionResponse::STATE_ERROR, $response->getState());
        self::assertSame('73010', $response->getErrorCode());
        self::assertStringContainsString('Invalid IBAN', (string) $response->getErrorMessage());
    }

    public function testUniversignUnreachableIsNotMistakenForARefusal(): void
    {
        $signer = $this->signer(new FakeXmlRpcClient(
            new Response(0, PhpXmlRpc::$xmlrpcerr['http_error'], "Didn't receive 200 OK from remote server")
        ));

        $this->expectException(\UnexpectedValueException::class);

        $signer->requestTransaction($signer->initiateTransactionRequest(self::transactionOptions()));
    }

    public function testTheTransactionInfoReadFromUniversignGivesItsStatus(): void
    {
        $signer = $this->signer(new FakeXmlRpcClient(new Response([
            'status' => 'completed',
            'currentSigner' => 0,
            'creationDate' => '20261217T10:00:00',
            'description' => 'Mandat SEPA',
            'initiatorInfo' => ['email' => 'initiator@example.invalid', 'firstName' => 'Init', 'lastName' => 'Iator'],
            'transactionId' => 'tx-1',
            'signerInfos' => [],
        ])));

        $info = $signer->getTransactionInfo('tx-1');

        self::assertSame(TransactionInfo::STATE_SUCCESS, $info->getState());
        self::assertSame('completed', $info->getStatus());
        self::assertSame('tx-1', $info->getTransactionId());
    }

    public function testTransactionInfoRefusedByUniversignComesBackAsAnError(): void
    {
        $signer = $this->signer(new FakeXmlRpcClient(new Response(0, 73002, 'Unknown transaction')));

        $info = $signer->getTransactionInfo('tx-unknown');

        self::assertSame(TransactionInfo::STATE_ERROR, $info->getState());
        self::assertSame(73002, $info->getErrorCode());
    }

    /**
     * @return array<string, mixed>
     */
    private static function transactionOptions(): array
    {
        return [
            'signers' => [[
                'firstname' => 'Jane',
                'lastname' => 'Doe',
                'emailAddress' => 'jane@example.invalid',
            ]],
            'documents' => [[
                'documentType' => 'sepa',
                'fileName' => 'mandat.pdf',
                'SEPAData' => [
                    'rum' => 'RUM-1',
                    'ics' => 'FR12ZZZ123456',
                    'iban' => 'FR7630006000011234567890189',
                    'bic' => 'BREDFRPPXXX',
                    'recurring' => true,
                    'debtor' => self::thirdParty('Debtor'),
                    'creditor' => self::thirdParty('Creditor'),
                ],
            ]],
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function thirdParty(string $name): array
    {
        return [
            'name' => $name,
            'address' => '1 rue du Test',
            'postalCode' => '33000',
            'city' => 'Bordeaux',
            'country' => 'France',
        ];
    }

    private function signer(Client $client): Signer
    {
        $signer = new Signer(
            new NullLogger(),
            $this->createMock(Router::class),
            ['sign' => 'https://example.invalid/sign/rpc/', 'ra' => 'https://example.invalid/ra/rpc/'],
            [
                'registration_callback_route_name' => null,
                'success_redirection_route_name' => null,
                'cancel_redirection_route_name' => null,
                'fail_redirection_route_name' => null,
            ],
            []
        );
        (fn () => $this->xmlRpcClient = $client)->call($signer);

        return $signer;
    }
}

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
