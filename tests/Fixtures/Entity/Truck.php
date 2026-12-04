<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Truck extends Vehicle
{
    #[ORM\Column(type: 'float')]
    public float $payload = 0.0;
}
