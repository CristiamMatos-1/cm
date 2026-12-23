<?php
declare(strict_types=1);

namespace Modules\AgenteNotificacoes\Channels;

interface NotificationChannelInterface
{
    public function name(): string;

    public function isEnabled(): bool;

    /**
     * @param array{to:string, name:string, subject:string, html:string, text:string} $payload
     * @return array{ok:bool, error:?string}
     */
    public function send(array $payload): array;
}
