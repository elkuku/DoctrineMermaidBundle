<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests\Fixtures\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: '`user`')]
class User extends Timestamped
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(unique: true)]
    public string $email = '';

    #[ORM\Column(length: 50, nullable: true)]
    public ?string $nickname = null;

    #[ORM\Embedded(class: Address::class)]
    public Address $address;
}
