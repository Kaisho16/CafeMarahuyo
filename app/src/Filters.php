<?php

declare(strict_types=1);

namespace App;

/** Query filters shared by list endpoints and CSV exports. */
final class Filters
{
    public const MOVEMENT_REASONS = [
        'purchase', 'opening', 'return', 'adjustment',
        'used', 'sold', 'spoiled', 'expired', 'damaged', 'returned',
        'usage', 'waste',
    ];

    /** @return array<string, scalar|null> parameters for usp_Movement_List / usp_Report_Movements */
    public static function movements(Validator $v): array
    {
        $from = $v->date('dateFrom', false, 'From date');
        $to = $v->date('dateTo', false, 'To date');
        if ($from !== null && $to !== null && $from > $to) {
            $v->addError('dateTo', 'The end date must be on or after the start date.');
        }
        return [
            'DateFrom' => $from,
            'DateTo' => $to,
            'Type' => $v->oneOf('type', ['IN', 'OUT'], false, null, 'type'),
            'Reason' => $v->oneOf('reason', self::MOVEMENT_REASONS, false, null, 'reason'),
            'ItemId' => $v->int('itemId', false, 1, label: 'Item'),
            'CategoryId' => $v->int('categoryId', false, 1, label: 'Category'),
            'Search' => $v->string('search', false, 100),
        ];
    }
}
