<?php declare(strict_types=1);

namespace Scrada\CashBook\AddLines\Request;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;
use Scrada\CashBook\AddLines\AddCashBookLines;
use Scrada\CashBook\Type\Primitive\CashBookId;
use Scrada\Company\Type\Primitive\CompanyId;
use Scrada\Core\Http\Idempotent;

/** @internal */
final class AddCashBookLinesRequest extends Request implements HasBody, Idempotent
{
    use HasJsonBody;

    protected Method $method = Method::PUT;

    public function __construct(
        private readonly CompanyId $companyId,
        private readonly CashBookId $cashBookId,
        private readonly AddCashBookLines $data,
    ) {}

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->data->toArray();
    }

    public function resolveEndpoint(): string
    {
        $companyId = $this->companyId->toString();
        $cashBookId = $this->cashBookId->toString();

        return "company/{$companyId}/cashBook/{$cashBookId}/lines";
    }
}
