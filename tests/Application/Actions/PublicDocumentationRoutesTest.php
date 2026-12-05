<?php

declare(strict_types=1);

namespace Tests\Application\Actions;

use Tests\TestCase;

final class PublicDocumentationRoutesTest extends TestCase
{
    /**
     * @dataProvider documentationPages
     */
    public function testDocumentationPagesRenderTheirSourceContent(string $path, string $expectedContent): void
    {
        $app = $this->getAppInstance();

        $response = $app->handle($this->createRequest('GET', $path));
        $body = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString($expectedContent, $body);
        self::assertStringNotContainsString('não encontrado', $body);
    }

    /**
     * @dataProvider documentationSummaries
     */
    public function testDocumentationSummaryLinksTargetRenderedHeadings(string $path, string $anchor): void
    {
        $app = $this->getAppInstance();
        $response = $app->handle($this->createRequest('GET', $path));
        $body = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('href="#' . $anchor . '"', $body);
        self::assertStringContainsString('id="' . $anchor . '"', $body);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function documentationPages(): array
    {
        return [
            'user guide' => ['/itapiru/readme', '<h1>Itapiru</h1>'],
            'seed guide' => ['/itapiru/readme-seed', '<h1>Guia de Conteúdo (Seed)</h1>'],
            'database guide' => ['/itapiru/readme-sqlite', 'Operação do banco SQLite'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function documentationSummaries(): array
    {
        return [
            'user guide' => ['/itapiru/readme', 'acesso-publicado'],
            'seed guide' => ['/itapiru/readme-seed', 'arquivo-principal'],
            'database guide' => ['/itapiru/readme-sqlite', 'estrutura-e-regras-atuais'],
        ];
    }
}
