<?php

namespace App\Enums;

enum KnowledgeStatus: string
{
    case Processing = 'processing';
    case Indexed = 'indexed';
}
