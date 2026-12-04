<?php declare(strict_types=1);

namespace Scrada\CashBook\LinkJournal\Request;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasStringBody;
use Scrada\CashBook\Type\Primitive\CashBookId;
use Scrada\Company\Type\Primitive\CompanyId;
use Scrada\Core\Http\Idempotent;
use Scrada\Journal\Type\Primitive\JournalId;

/** @internal */
final class LinkJournalRequest extends Request implements HasBody, Idempotent
{
    // the body is a bare JSON string (the cash book ID) or `null` to unlink, which HasJsonBody cannot express
    use HasStringBody;

    protected Method $method = Method::PUT;

    public function __construct(
        private readonly CompanyId $companyId,
        private readonly JournalId $journalId,
        private readonly ?CashBookId $cashBookId,
    ) {}

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return ['Content-Type' => 'application/json'];
    }

    protected function defaultBody(): string
    {
        return json_encode($this->cashBookId?->toString(), JSON_THROW_ON_ERROR);
    }

    public function resolveEndpoint(): string
    {
        $companyId = $this->companyId->toString();
        $journalId = $this->journalId->toString();

        return "company/{$companyId}/journal/{$journalId}/link";
    }
}
