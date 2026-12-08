<?php

declare(strict_types=1);

namespace Gemvc\Response\Csv\Tests\Unit;

use Gemvc\Response\Contracts\DocumentableResponseInterface;
use Gemvc\Response\Contracts\ResponseDocSpec;
use Gemvc\Response\Contracts\ResponseInterface;
use Gemvc\Response\Csv\CsvResponse;
use PHPUnit\Framework\TestCase;

final class CsvResponseTest extends TestCase
{
    public function testEncodesRowsWithHeadersAndOptionalBom(): void
    {
        $response = CsvResponse::download([
            ['id' => 1, 'name' => 'Alice, Admin', 'active' => true],
            ['id' => 2, 'name' => 'Bob', 'active' => false],
        ], 'users.csv', null, true);

        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertInstanceOf(DocumentableResponseInterface::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text/csv; charset=utf-8', $response->getContentType());
        $this->assertSame('attachment; filename="users.csv"', $response->getHeaders()['Content-Disposition']);
        $this->assertStringStartsWith("\xEF\xBB\xBFid,name,active\n", $response->getBody());
        $this->assertStringContainsString('1,"Alice, Admin",true', $response->getBody());
    }

    public function testDocumentExampleFormatsEnvelopeDataAsCsv(): void
    {
        $spec = CsvResponse::documentExample([
            'response_code' => 200,
            'data' => [['id' => 1, 'email' => 'dev@gemvc.de']],
        ]);

        $this->assertSame('text/csv; charset=utf-8', $spec->mediaType);
        $this->assertSame(ResponseDocSpec::SYNTAX_CSV, $spec->syntaxHint);
        $this->assertStringContainsString("id,email\n1,dev@gemvc.de", $spec->exampleBody);
    }
}
