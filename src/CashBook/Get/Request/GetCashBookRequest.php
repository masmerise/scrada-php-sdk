<?php declare(strict_types=1);

namespace Scrada\CashBook\Get\Request;

use Saloon\Enums\Method;
use Saloon\Http\Request;
use Scrada\CashBook\Type\Primitive\CashBookId;
use Scrada\Company\Type\Primitive\CompanyId;
use Scrada\Core\Http\Idempotent;

/** @internal */
final class GetCashBookRequest extends Request implements Idempotent
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly CompanyId $companyId,
        private readonly CashBookId $cashBookId,
    ) {}

    public function resolveEndpoint(): string
    {
        $companyId = $this->companyId->toString();
        $cashBookId = $this->cashBookId->toString();

        return "company/{$companyId}/cashBook/{$cashBookId}";
    }
}
