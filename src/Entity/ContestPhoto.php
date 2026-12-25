<?php
/*
 * This file is part of the F0ska/AutoGridTest package.
 *
 * (c) Victor Shvets
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace F0ska\AutoGridTestBundle\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use F0ska\AutoGridBundle\Attribute\Entity\ActionFormType;
use F0ska\AutoGridBundle\Attribute\Entity\Searchable;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;
use F0ska\AutoGridBundle\Attribute\EntityField\FormOptions;
use F0ska\AutoGridBundle\Attribute\EntityField\FormType;
use F0ska\AutoGridBundle\Attribute\EntityField\Sortable;
use F0ska\AutoGridBundle\Attribute\EntityField\ViewTemplate;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridTestBundle\Form\EditPhotoType;
use F0ska\AutoGridTestBundle\Form\SendPhotoType;
use F0ska\AutoGridTestBundle\Query\ContestPhotoSearch;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ActionFormType(SendPhotoType::class, actions: ['create'])]
#[ActionFormType(EditPhotoType::class, actions: ['edit'])]
#[Searchable(fields: ['title', 'participant'], service: ContestPhotoSearch::class, minLength: 3)]
#[Permission('create', allow: false, gridId: 'moderation')]
#[Permission('grid', allow: false, gridId: 'submission')]
#[Permission('delete', allow: false, gridId: 'submission')]
class ContestPhoto
{
    public const string PENDING = 'pending';
    public const string APPROVED = 'approved';
    public const string REJECTED = 'rejected';

    private const array STATUSES = [
        'Pending' => self::PENDING,
        'Approved' => self::APPROVED,
        'Rejected' => self::REJECTED,
    ];

    private const array CATEGORIES = [
        'Landscape' => 'landscape',
        'City' => 'city',
        'Night' => 'night',
        'Water' => 'water',
        'Minimalism' => 'minimalism',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Permission(allow: false)]
    private ?int $id = null; // @phpstan-ignore property.unusedType

    /**
     * @var resource|string|null JPEG; Doctrine loads it as a stream.
     */
    #[ORM\Column(type: Types::BLOB, length: 16777215)]
    #[ViewTemplate('@F0skaAutoGridTest/photo_contest/photo.html.twig')]
    private mixed $photo = null; // @phpstan-ignore property.unusedType

    #[ORM\Column(length: 64)]
    private ?string $title = null;

    #[ORM\Column(length: 64)]
    private ?string $participant = null;

    /**
     * @var list<string>
     */
    #[ORM\Column]
    #[FormType(ChoiceType::class)]
    #[FormOptions(['choices' => self::CATEGORIES, 'multiple' => true, 'expanded' => true])]
    #[Assert\Count(min: 1, minMessage: 'Choose at least one category.')]
    #[Filterable(formOptions: ['expanded' => false])]
    private array $categories = [];

    #[ORM\Column(length: 16)]
    #[FormType(ChoiceType::class)]
    #[FormOptions(['choices' => self::STATUSES])]
    #[Filterable]
    #[Permission('create', allow: false)]
    #[Permission('edit', allow: false, gridId: 'submission')]
    private string $status = self::PENDING;

    #[ORM\Column]
    #[Permission('create', allow: false)]
    #[Permission('edit', allow: false)]
    #[Sortable(direction: 'asc')]
    private DateTimeImmutable $sentAt;

    #[ORM\Column(nullable: true)]
    #[Permission(allow: false)]
    #[Permission('view', gridId: 'moderation')]
    private ?DateTimeImmutable $moderatedAt = null;

    public function __construct()
    {
        $this->sentAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPhoto(): ?string
    {
        if (is_resource($this->photo)) {
            $this->photo = (string) stream_get_contents($this->photo);
        }

        return $this->photo;
    }

    public function setPhoto(string $photo): static
    {
        $this->photo = $photo;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getParticipant(): ?string
    {
        return $this->participant;
    }

    public function setParticipant(?string $participant): static
    {
        $this->participant = $participant;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getCategories(): array
    {
        return $this->categories;
    }

    /**
     * @param list<string> $categories
     */
    public function setCategories(array $categories): static
    {
        $this->categories = $categories;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getSentAt(): DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function setSentAt(DateTimeImmutable $sentAt): static
    {
        $this->sentAt = $sentAt;

        return $this;
    }

    public function getModeratedAt(): ?DateTimeImmutable
    {
        return $this->moderatedAt;
    }

    public function setModeratedAt(?DateTimeImmutable $moderatedAt): static
    {
        $this->moderatedAt = $moderatedAt;

        return $this;
    }
}
