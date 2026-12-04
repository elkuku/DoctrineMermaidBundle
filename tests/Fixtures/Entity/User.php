<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests\Fixtures\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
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

    #[ORM\Column(length: 20, enumType: Status::class, options: ['default' => 'active'])]
    public Status $status = Status::Active;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, options: ['comment' => 'in USD'])]
    public string $balance = '0.00';

    #[ORM\Column(options: ['default' => true])]
    public bool $newsletter = true;

    #[ORM\Embedded(class: Address::class)]
    public Address $address;

    /**
     * @var Collection<int, Post>
     */
    #[ORM\OneToMany(targetEntity: Post::class, mappedBy: 'author')]
    public Collection $posts;

    public function __construct()
    {
        $this->posts = new ArrayCollection();
    }
}
