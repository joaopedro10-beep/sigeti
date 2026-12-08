<?php

namespace App\Core;

/**
 * Erro de banco de dados com mensagem segura para exibir ao usuário.
 * O detalhe técnico (SQL, mensagem do driver) vai apenas para o log.
 *
 * Estende InvalidArgumentException para manter compatível com os controllers,
 * que já tratam essa exceção exibindo getMessage() ao usuário.
 */
class DatabaseException extends \InvalidArgumentException
{
    public static function from(string $context, \PDOException $exception): self
    {
        Log::error($context, $exception);

        return new self(
            "Não foi possível concluir a operação no banco de dados. Tente novamente ou contate o suporte.",
            0,
            $exception
        );
    }
}
