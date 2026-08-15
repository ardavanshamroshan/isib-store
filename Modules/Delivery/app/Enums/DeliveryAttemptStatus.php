<?php

namespace Modules\Delivery\Enums;

enum DeliveryAttemptStatus: string
{
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}
