<?php

namespace VentureDrake\SiteKit\Doctor;

class Result
{
    /**
     * @param  list<string>  $messages
     */
    public function __construct(
        public string $check,
        public Status $status,
        public array $messages = [],
    ) {}

    /**
     * Fail when there are failures, warn when there are only warnings, else pass.
     *
     * @param  list<string>  $failures
     * @param  list<string>  $warnings
     */
    public static function from(string $check, array $failures, array $warnings = []): self
    {
        if ($failures !== []) {
            return new self($check, Status::Fail, [...$failures, ...$warnings]);
        }

        return new self($check, $warnings === [] ? Status::Pass : Status::Warn, $warnings);
    }

    public static function skip(string $check, string $reason): self
    {
        return new self($check, Status::Skip, [$reason]);
    }

    /**
     * @return array{check: string, status: string, messages: list<string>}
     */
    public function toArray(): array
    {
        return ['check' => $this->check, 'status' => $this->status->value, 'messages' => $this->messages];
    }
}
