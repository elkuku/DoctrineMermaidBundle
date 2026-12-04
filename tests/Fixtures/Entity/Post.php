<?php

declare(strict_types=1);

namespace KuKu\DoctrineMermaidBundle\Tests\Fixtures\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Post
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(type: 'text')]
    public string $body = '';

    #[ORM\ManyToOne(inversedBy: 'posts'), ORM\JoinColumn(nullable: false)]
    public User $author;

    #[ORM\ManyToOne]
    public ?User $editor = null;

    /**
     * @var Collection<int, Tag>
     */
    #[ORM\ManyToMany(targetEntity: Tag::class)]
    public Collection $tags;

    public function __construct()
    {
        $this->tags = new ArrayCollection();
    }
}
