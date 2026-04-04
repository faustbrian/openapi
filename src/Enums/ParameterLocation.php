<?php declare(strict_types=1);

namespace Cline\OpenApi\Enums;

enum ParameterLocation: string
{
    case Query = 'query';
    case Header = 'header';
    case Path = 'path';
    case Cookie = 'cookie';
}
