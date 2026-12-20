<?php

declare(strict_types=1);

namespace App\Features\Upstream\Enums;

enum ParseFailureEnum: string
{
    case BodyTooLarge = 'body_too_large';
    case NotJson = 'not_json';
    case NotObject = 'not_object';
    case UsernameMismatch = 'username_mismatch';
    case LikesMissing = 'likes_missing';
    case LikesNotInteger = 'likes_not_integer';
    case LikesNegative = 'likes_negative';
    case LikesConflict = 'likes_conflict';
    case RevisionMissing = 'revision_missing';
    case RevisionNotInteger = 'revision_not_integer';
    case RevisionNotPositive = 'revision_not_positive';
}
