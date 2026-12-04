<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests\Fixtures\Entity;

enum Status: string
{
    case Active = 'active';
    case Blocked = 'blocked';
}
