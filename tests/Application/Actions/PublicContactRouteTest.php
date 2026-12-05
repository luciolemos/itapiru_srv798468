<?php

declare(strict_types=1);

namespace Tests\Application\Actions;

use Tests\TestCase;

final class PublicContactRouteTest extends TestCase
{
    public function testContactFormDoesNotConfirmDeliveryWhenSmtpIsNotConfigured(): void
    {
        $response = $this->getAppInstance()->handle($this->createRequest('POST', '/itapiru/contato')->withParsedBody([
            'name' => 'Usuário de teste',
            'email' => 'teste@example.com',
            'subject' => 'Mensagem de teste',
            'message' => 'Conteúdo de teste.',
        ]));

        $body = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Não foi possível enviar a mensagem agora.', $body);
        self::assertStringNotContainsString('Mensagem enviada com sucesso.', $body);
    }

    public function testContactFormRejectsSubjectWithLineBreak(): void
    {
        $response = $this->getAppInstance()->handle($this->createRequest('POST', '/itapiru/contato')->withParsedBody([
            'name' => 'Usuário de teste',
            'email' => 'teste@example.com',
            'subject' => "Assunto válido\r\nBcc: pessoa@example.com",
            'message' => 'Conteúdo de teste.',
        ]));

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('O assunto não pode conter quebras de linha.', (string) $response->getBody());
    }
}
