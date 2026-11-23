<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\Auditoria\AcaoAuditoriaEnum;
use App\Exceptions\Auth\CodigoDuasEtapasInvalidoException;
use App\Exceptions\Auth\OperacaoDuasEtapasNaoPermitidaException;
use App\Models\User;
use App\Services\Auth\Contracts\DuasEtapasServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use OwenIt\Auditing\Events\AuditCustom;
use PragmaRX\Google2FA\Google2FA;

/**
 * Verificação em duas etapas por TOTP (RFC 6238), compatível com Google
 * Authenticator, 1Password, Authy etc. O segredo fica cifrado no banco; os
 * códigos de recuperação só como HMAC.
 */
readonly class DuasEtapasService implements DuasEtapasServiceInterface
{
    private const string ALFABETO_RECUPERACAO = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private Google2FA $google2fa) {}

    public function iniciarConfiguracao(User $usuario): array
    {
        if ($usuario->temDuasEtapas()) {
            throw new OperacaoDuasEtapasNaoPermitidaException('A verificação em duas etapas já está ativa.');
        }

        $segredo = $this->google2fa->generateSecretKey();
        $usuario->forceFill(['totp_segredo' => $segredo, 'totp_ultimo_passo' => null])->saveQuietly();

        return ['segredo' => $segredo, 'uri' => $this->uri($usuario, $segredo)];
    }

    public function confirmarConfiguracao(User $usuario, string $codigo): array
    {
        if ($usuario->temDuasEtapas()) {
            throw new OperacaoDuasEtapasNaoPermitidaException('A verificação em duas etapas já está ativa.');
        }

        if ($usuario->totp_segredo === null) {
            throw new OperacaoDuasEtapasNaoPermitidaException('Comece a configuração de novo.');
        }

        $passo = $this->passoValido($usuario, $codigo);

        if ($passo === null) {
            throw new CodigoDuasEtapasInvalidoException;
        }

        [$codigos, $hashes] = $this->novosCodigosRecuperacao();

        $usuario->forceFill([
            'totp_confirmado_em' => now(),
            'totp_ultimo_passo' => $passo,
            'codigos_recuperacao' => $hashes,
        ])->saveQuietly();

        $this->auditar($usuario, AcaoAuditoriaEnum::DUAS_ETAPAS_ATIVADA);

        return $codigos;
    }

    public function verificarCodigo(User $usuario, string $codigo): bool
    {
        if (!$usuario->temDuasEtapas()) {
            return false;
        }

        // Linha travada: dois pedidos com o mesmo código ao mesmo tempo não passam os dois.
        return DB::transaction(function () use ($usuario, $codigo): bool {
            $travado = User::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($usuario->id);

            $passo = $this->passoValido($travado, $codigo);

            if ($passo !== null) {
                $travado->forceFill(['totp_ultimo_passo' => $passo])->saveQuietly();
                $usuario->setRawAttributes($travado->getAttributes(), true);

                return true;
            }

            return $this->consumirCodigoRecuperacao($travado, $codigo, $usuario);
        });
    }

    public function gerarNovosCodigosRecuperacao(User $usuario): array
    {
        if (!$usuario->temDuasEtapas()) {
            throw new OperacaoDuasEtapasNaoPermitidaException('Ative a verificação em duas etapas primeiro.');
        }

        [$codigos, $hashes] = $this->novosCodigosRecuperacao();
        $usuario->forceFill(['codigos_recuperacao' => $hashes])->saveQuietly();
        $this->auditar($usuario, AcaoAuditoriaEnum::CODIGOS_RECUPERACAO_GERADOS);

        return $codigos;
    }

    public function desativar(User $usuario): void
    {
        if ($usuario->tipo->exigeDuasEtapas()) {
            throw new OperacaoDuasEtapasNaoPermitidaException('Para quem é do escritório, a verificação em duas etapas é obrigatória.');
        }

        if (!$usuario->temDuasEtapas()) {
            return;
        }

        $usuario->forceFill([
            'totp_segredo' => null,
            'totp_confirmado_em' => null,
            'totp_ultimo_passo' => null,
            'codigos_recuperacao' => null,
        ])->saveQuietly();

        $this->auditar($usuario, AcaoAuditoriaEnum::DUAS_ETAPAS_DESATIVADA);
    }

    /** Passo de 30 s do código, se for válido e mais novo que o último usado. */
    private function passoValido(User $usuario, string $codigo): ?int
    {
        $codigo = preg_replace('/\s+/', '', $codigo) ?? '';

        if ($usuario->totp_segredo === null || preg_match('/^\d{6}$/', $codigo) !== 1) {
            return null;
        }

        $passo = $this->google2fa->verifyKeyNewer(
            $usuario->totp_segredo,
            $codigo,
            $usuario->totp_ultimo_passo ?? 0,
            (int) config('seguranca.janela_totp', 1),
        );

        return is_int($passo) ? $passo : null;
    }

    private function consumirCodigoRecuperacao(User $travado, string $codigo, User $usuario): bool
    {
        $hash = $this->hashRecuperacao($codigo);
        $restantes = $travado->codigos_recuperacao ?? [];

        foreach ($restantes as $indice => $guardado) {
            if (hash_equals($guardado, $hash)) {
                unset($restantes[$indice]);
                $travado->forceFill(['codigos_recuperacao' => array_values($restantes)])->saveQuietly();
                $usuario->setRawAttributes($travado->getAttributes(), true);

                return true;
            }
        }

        return false;
    }

    /**
     * @return array{0: list<string>, 1: list<string>} Códigos para mostrar e os HMAC para guardar
     */
    private function novosCodigosRecuperacao(): array
    {
        $codigos = [];

        for ($i = 0; $i < (int) config('seguranca.quantidade_codigos_recuperacao', 8); $i++) {
            $codigos[] = $this->trechoAleatorio(5).'-'.$this->trechoAleatorio(5);
        }

        return [$codigos, array_map(fn (string $c): string => $this->hashRecuperacao($c), $codigos)];
    }

    private function trechoAleatorio(int $tamanho): string
    {
        $trecho = '';
        $ultimo = strlen(self::ALFABETO_RECUPERACAO) - 1;

        for ($i = 0; $i < $tamanho; $i++) {
            $trecho .= self::ALFABETO_RECUPERACAO[random_int(0, $ultimo)];
        }

        return $trecho;
    }

    /** Aceita o código com ou sem hífen, em maiúsculas ou minúsculas. */
    private function hashRecuperacao(string $codigo): string
    {
        $normalizado = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $codigo) ?? '');

        return hash_hmac('sha256', $normalizado, (string) config('app.key'));
    }

    private function uri(User $usuario, string $segredo): string
    {
        $emissor = (string) config('seguranca.emissor_totp');
        $rotulo = rawurlencode($emissor).':'.rawurlencode($usuario->email);

        return "otpauth://totp/{$rotulo}?".http_build_query([
            'secret' => $segredo,
            'issuer' => $emissor,
            'algorithm' => 'SHA1',
            'digits' => 6,
            'period' => 30,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** Os campos de duas etapas ficam fora da auditoria automática; o fato em si entra no log. */
    private function auditar(User $usuario, AcaoAuditoriaEnum $acao): void
    {
        $usuario->auditEvent = $acao->value;
        $usuario->isCustomEvent = true;
        $usuario->auditCustomOld = [];
        $usuario->auditCustomNew = [];
        Event::dispatch(new AuditCustom($usuario));

        $usuario->isCustomEvent = false;
        $usuario->auditCustomOld = $usuario->auditCustomNew = null;
        $usuario->auditEvent = null;
    }
}
