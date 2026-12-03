<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * تعارض قفل الاستوديو (HTTP 423 Locked).
 *
 * يحمل هوية حائز القفل ونهاية صلاحيته عند توفرهما لبناء استجابة الخطأ الموحدة.
 */
class StudioLockConflictException extends RuntimeException
{
    public function __construct(
        public readonly ?string $lockedBy = null,
        public readonly ?string $expiresAt = null,
        string $message = 'القفل محجوز لمستخدم آخر',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 423, $previous);
    }
}
