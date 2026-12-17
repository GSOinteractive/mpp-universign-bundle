<?php

declare(strict_types=1);

namespace Mpp\UniversignBundle\Tests\Unit\Requester;

use Mpp\UniversignBundle\Model\Document;
use Mpp\UniversignBundle\Requester\XmlRpcRequester;
use PHPUnit\Framework\TestCase;

final class XmlRpcRequesterTest extends TestCase
{
    public function testASepaDocumentIsSentWithTheFieldNamesUniversignExpects(): void
    {
        $document = Document::createFromArray([
            'documentType' => 'sepa',
            'SEPAData' => [
                'rum' => 'RUM-1',
                'ics' => 'FR12ZZZ123456',
                'iban' => 'FR7630006000011234567890189',
                'bic' => 'BREDFRPPXXX',
                'recurring' => true,
                'debtor' => self::thirdParty('Debtor'),
                'creditor' => self::thirdParty('Creditor'),
            ],
        ]);

        $sent = self::requester()->dismount($document);

        self::assertArrayHasKey('SEPAData', $sent);
        self::assertArrayNotHasKey('sepaData', $sent);
        self::assertIsArray($sent['SEPAData']);
        self::assertArrayHasKey('recurring', $sent['SEPAData']);
        self::assertArrayNotHasKey('recuring', $sent['SEPAData']);
        self::assertTrue($sent['SEPAData']['recurring']->scalarVal());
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

    private static function requester(): XmlRpcRequester
    {
        return new class() extends XmlRpcRequester {
            public function getUrl(): string
            {
                return 'https://example.invalid/sign/rpc/';
            }
        };
    }
}
