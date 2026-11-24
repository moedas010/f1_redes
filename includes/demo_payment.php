<?php
declare(strict_types=1);

/** Local checkout simulation. Only published test card numbers are accepted. */
function validateDemoPayment(array $input): ?string
{
    $name = trim((string)($input['pagamento_nome'] ?? ''));
    $card = preg_replace('/[\s-]+/', '', (string)($input['pagamento_cartao'] ?? '')) ?? '';
    $expiry = trim((string)($input['pagamento_validade'] ?? ''));
    $cvv = trim((string)($input['pagamento_cvv'] ?? ''));

    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        return 'Indica o nome de demonstração no cartão.';
    }
    if (!in_array($card, ['4242424242424242', '5555555555554444'], true)) {
        return 'Esta simulação só aceita os cartões de teste indicados no formulário. Não uses dados reais.';
    }
    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiry, $matches)) {
        return 'Indica a validade no formato MM/AA.';
    }
    $expiryDate = DateTimeImmutable::createFromFormat('!m/y', $expiry);
    if (!$expiryDate || $expiryDate->modify('last day of this month')->setTime(23, 59, 59) < new DateTimeImmutable('now')) {
        return 'A validade de demonstração tem de estar no futuro.';
    }
    if (!preg_match('/^\d{3,4}$/', $cvv)) {
        return 'Indica um CVV de teste com 3 ou 4 algarismos.';
    }
    return null;
}
