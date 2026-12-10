<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Finder;

/**
 * A message in the `<SearchResult>` of a Finder response, e.g.
 * `Error OptionNotAllowed: Optie foo is niet toegestaan.` with parameters `['foo']`.
 */
final readonly class FinderMessage
{
    /** Use this to act on a message; null for a code that Twinfield added after this version, see `codeName`. */
    public ?FinderErrorCode $code;

    /** The code as Twinfield sent it, e.g. `OptionNotAllowed`, also when `code` is null. */
    public string $codeName;

    /**
     * @param list<string> $parameters E.g. `['field', '0', '4']` for `ParameterOutOfRange`.
     */
    public function __construct(
        public FinderMessageType $type,
        FinderErrorCode|string $code,
        /** Readable text, in the language of the user. Only for logging or showing to the user. */
        public string $text,
        public array $parameters,
    ) {
        $this->code = $code instanceof FinderErrorCode ? $code : FinderErrorCode::tryFrom($code);
        $this->codeName = $code instanceof FinderErrorCode ? $code->value : $code;
    }
}
