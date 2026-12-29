<?php

namespace HiEvents\Services\Infrastructure\DomainEvents\Events;

use HiEvents\Services\Infrastructure\DomainEvents\Enums\DomainEventType;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class AttendeeEvent extends BaseDomainEvent implements ShouldDispatchAfterCommit
{
    public function __construct(
        public DomainEventType $type,
        public int $attendeeId,
    ) {}
}
