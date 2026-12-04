<?php declare(strict_types=1);

namespace Scrada\CashBook\Create\Request;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;
use Scrada\CashBook\Create\CreateCashBook;
use Scrada\Company\Type\Primitive\CompanyId;

/** @internal */
final class CreateCashBookRequest extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly CompanyId $companyId,
        private readonly CreateCashBook $data,
    ) {}

    /**
     * @return array<string, bool|float|int|string>
     */
    protected function defaultBody(): array
    {
        return $this->data->toArray();
    }

    public function resolveEndpoint(): string
    {
        $companyId = $this->companyId->toString();

        return "company/{$companyId}/cashBook";
    }
}
