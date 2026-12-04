<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Dog extends Animal
{
    #[ORM\Column]
    public bool $goodBoy = true;
}
