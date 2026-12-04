<?php declare(strict_types=1);

namespace Scrada\Core\Http;

use JsonException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Exceptions\SaloonException;
use Saloon\Http\Request;
use Saloon\RateLimitPlugin\Exceptions\RateLimitReachedException;
use Scrada\Authentication\Failure\CouldNotAuthenticate;
use Scrada\Core\Failure\Mapping\MapsScradaErrors;
use Scrada\Core\Failure\UnknownException;
use Scrada\Core\Failure\ValidationException;
use Scrada\RateLimiting\Failure\Throttled;

/** @internal */
abstract readonly class ScradaResource
{
    use MapsScradaErrors;

    public function __construct(protected ScradaConnector $client) {}

    /**
     * @param Request $request
     * @param class-string<ValidationException> $onFailure
     *
     * @throws CouldNotAuthenticate
     * @throws Throttled
     * @throws UnknownException
     * @throws ValidationException
     */
    protected function send(Request $request, string $onFailure): array|string
    {
        try {
            $response = $this->client->send($request);
        } catch (RequestException $ex) {
            $response = $ex->getResponse();
        } catch (RateLimitReachedException $ex) {
            throw Throttled::retryLater($ex);
        } catch (SaloonException $ex) {
            throw UnknownException::sorry($ex);
        }

        try {
            // not $response->json(): Saloon only stores arrays, some endpoints return a bare JSON string (e.g. a created ID)
            $data = json_decode($response->body() ?: '[]', true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $ex) {
            throw UnknownException::sorry($ex);
        }

        if ($response->successful()) {
            return $data;
        }

        if ($response->status() === 401) {
            throw CouldNotAuthenticate::becauseTheApiKeyAndOrPasswordIsWrong();
        }

        throw new $onFailure($this->toScradaError($data));
    }
}
