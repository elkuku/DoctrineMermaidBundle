<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Profile
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\OneToOne]
    public ?User $user = null;
}
