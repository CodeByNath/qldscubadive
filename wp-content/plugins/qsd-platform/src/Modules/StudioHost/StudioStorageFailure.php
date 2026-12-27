<?php

namespace QSD\Platform\Modules\StudioHost;

/** A Studio record could not be read or durably written. Never carries record content. */
final class StudioStorageFailure extends \RuntimeException
{
    /** @param int $status the HTTP status the request is answered with */
    public function __construct(string $message, public readonly int $status = 500)
    {
        parent::__construct($message);
    }
}
