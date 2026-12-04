<?php declare(strict_types=1);

namespace Scrada\Journal\AddLines\Request;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;
use Scrada\Company\Type\Primitive\CompanyId;
use Scrada\Core\Http\Idempotent;
use Scrada\Journal\AddLines\AddJournalLines;
use Scrada\Journal\Type\Primitive\JournalId;

/** @internal */
final class AddJournalLinesRequest extends Request implements HasBody, Idempotent
{
    use HasJsonBody;

    protected Method $method = Method::PUT;

    public function __construct(
        private readonly CompanyId $companyId,
        private readonly JournalId $journalId,
        private readonly AddJournalLines $data,
    ) {}

    /** Without lastJournalLineID, Scrada books a replayed request twice. */
    public function handleRetry(FatalRequestException|RequestException $exception, Request $request): bool
    {
        return $this->data->lastJournalLineID !== null;
    }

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
        $journalId = $this->journalId->toString();

        return "company/{$companyId}/journal/{$journalId}/lines";
    }
}
