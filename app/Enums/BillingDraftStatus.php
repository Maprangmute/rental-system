<?php

namespace App\Enums;

enum BillingDraftStatus: string
{
    case Draft = 'DRAFT';
    case NeedsReview = 'NEEDS_REVIEW';
    case Ready = 'READY';
    case Confirmed = 'CONFIRMED';
    case Cancelled = 'CANCELLED';
}
