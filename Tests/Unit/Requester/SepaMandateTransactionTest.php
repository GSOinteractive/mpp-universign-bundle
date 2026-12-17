<?php

declare(strict_types=1);

namespace Mpp\UniversignBundle\Tests\Unit\Requester;

use Mpp\UniversignBundle\Model\TransactionResponse;
use Mpp\UniversignBundle\Requester\Signer;
use PhpXmlRpc\Response;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Routing\Router;

final class SepaMandateTransactionTest extends TestCase
{
    public function testASepaMandateWithAQuickRedirectionAndASignatureFieldIsRequested(): void
    {
        $client = new FakeXmlRpcClient(new Response(['id' => 'tx-1', 'url' => 'https://sign.example/tx-1']));
        $signer = $this->signer($client);

        $response = $signer->requestTransaction($signer->initiateTransactionRequest(self::mandateOptions()));

        self::assertSame(TransactionResponse::STATE_SUCCESS, $response->getState(), (string) $response->getErrorMessage());
        self::assertNotNull($client->lastRequest);
        $transaction = $client->lastRequest->getParam(0)->scalarVal();
        $signers = $transaction['signers']->scalarVal();
        self::assertSame('quick', $signers[0]->scalarVal()['redirectPolicy']->scalarVal());
        $document = $transaction['documents']->scalarVal()[0]->scalarVal();
        self::assertSame('sepa', $document['documentType']->scalarVal());
        self::assertArrayHasKey('SEPAData', $document);
        $field = $document['signatureFields']->scalarVal()[0]->scalarVal();
        self::assertSame(1, $field['page']->scalarVal());
        self::assertSame(180, $field['x']->scalarVal());
        self::assertSame(120, $field['y']->scalarVal());
    }

    /**
     * The editor configuration merged with one mandate, as an application builds it.
     *
     * @return array<string, mixed>
     */
    private static function mandateOptions(): array
    {
        return [
            'language' => 'fr',
            'handwrittenSignatureMode' => '0',
            'finalDocSent' => true,
            'signers' => [[
                'organization' => null,
                'language' => 'fr',
                'redirectPolicy' => 'quick',
                'firstname' => 'Jane',
                'lastname' => 'Doe',
                'emailAddress' => 'jane@example.invalid',
                'phoneNum' => '+33600000000',
                'birthDate' => new \DateTime('1980-01-01'),
            ]],
            'documents' => [
                'mandate' => [
                    'documentType' => 'sepa',
                    'SEPAData' => [
                        'rum' => 'RUM-1',
                        'ics' => 'FR12ZZZ123456',
                        'iban' => 'FR7630006000011234567890189',
                        'bic' => 'BREDFRPPXXX',
                        'recurring' => true,
                        'debtor' => [
                            'name' => 'Jane Doe',
                            'address' => '1 rue du Test',
                            'postalCode' => '33000',
                            'city' => 'Bordeaux',
                            'country' => 'FR',
                        ],
                        'creditor' => [
                            'name' => 'Creditor',
                            'address' => '2 quai du Test',
                            'postalCode' => '33100',
                            'city' => 'Bordeaux',
                            'country' => 'FRANCE',
                        ],
                    ],
                    'signatureFields' => [[
                        'name' => 'Signature:',
                        'page' => 1,
                        'signerIndex' => 0,
                        'x' => 180,
                        'y' => 120,
                    ]],
                ],
            ],
        ];
    }

    private function signer(FakeXmlRpcClient $client): Signer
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
