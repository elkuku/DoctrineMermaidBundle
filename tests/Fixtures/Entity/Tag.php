<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Tag
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    public string $name = '';
}
