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
use F0ska\AutoGridBundle\Attribute\Entity\ActionButtonDisplay;
use F0ska\AutoGridBundle\Attribute\Entity\AdvancedFilter;
use F0ska\AutoGridBundle\Attribute\Entity\Fieldset;
use F0ska\AutoGridBundle\Attribute\Entity\RedirectOnSubmit;
use F0ska\AutoGridBundle\Attribute\EntityField\AddToFieldset;
use F0ska\AutoGridBundle\Attribute\EntityField\Filterable;
use F0ska\AutoGridBundle\Attribute\EntityField\FormOptions;
use F0ska\AutoGridBundle\Attribute\EntityField\FormType;
use F0ska\AutoGridBundle\Attribute\EntityField\Sortable;
use F0ska\AutoGridBundle\Attribute\Permission;
use F0ska\AutoGridBundle\Attribute\Permission\DisallowActionsByDefault;
use F0ska\AutoGridBundle\Attribute\Permission\DisallowFieldsByDefault;
use F0ska\AutoGridBundle\Query\Filter\RangeCondition;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[DisallowActionsByDefault]
#[DisallowFieldsByDefault]
#[Permission('grid')]
#[Permission('view')]
#[Permission('advanced_filter')]
#[Permission('create', role: 'ROLE_DEMO_HR')]
#[Permission('edit', role: 'ROLE_DEMO_HR')]
#[ActionButtonDisplay('edit', displayOnGrid: false)]
#[AdvancedFilter]
#[RedirectOnSubmit('grid')]
#[Fieldset('Job')]
#[Fieldset('Contact')]
#[Fieldset('Confidential')]
class Employee
{
    private const array DEPARTMENTS = [
        'Customer support' => 'Customer support',
        'Engineering' => 'Engineering',
        'Finance' => 'Finance',
        'Marketing' => 'Marketing',
        'Sales' => 'Sales',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null; // @phpstan-ignore property.unusedType

    #[ORM\Column(length: 32)]
    #[FormType(ChoiceType::class)]
    #[FormOptions(['choices' => self::DEPARTMENTS])]
    #[Filterable]
    #[Sortable(direction: 'asc', priority: 2)]
    #[Permission]
    #[AddToFieldset('Job')]
    private ?string $department = null;

    #[ORM\Column(length: 64)]
    #[Filterable]
    #[Sortable(direction: 'asc', priority: 1)]
    #[Permission]
    #[AddToFieldset('Job')]
    private ?string $name = null;

    #[ORM\Column(length: 64)]
    #[Filterable]
    #[Permission]
    #[AddToFieldset('Job')]
    private ?string $jobTitle = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Permission]
    #[Permission('grid', allow: false)]
    #[AddToFieldset('Job')]
    private ?DateTimeImmutable $startedOn = null;

    #[ORM\Column(length: 128)]
    #[Assert\Email]
    #[Permission]
    #[AddToFieldset('Contact')]
    private ?string $email = null;

    #[ORM\Column(length: 32)]
    #[Permission]
    #[AddToFieldset('Contact')]
    private ?string $phone = null;

    #[ORM\Column]
    #[Filterable(condition: RangeCondition::class)]
    #[Sortable]
    #[Permission(role: 'ROLE_DEMO_HR')]
    #[AddToFieldset('Confidential')]
    private ?int $salary = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Permission(role: 'ROLE_DEMO_HR')]
    #[Permission('grid', allow: false)]
    #[AddToFieldset('Confidential')]
    private ?DateTimeImmutable $birthday = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Permission(role: 'ROLE_DEMO_HR')]
    #[Permission('grid', allow: false)]
    #[AddToFieldset('Confidential')]
    private ?string $appraisal = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDepartment(): ?string
    {
        return $this->department;
    }

    public function setDepartment(?string $department): static
    {
        $this->department = $department;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getJobTitle(): ?string
    {
        return $this->jobTitle;
    }

    public function setJobTitle(?string $jobTitle): static
    {
        $this->jobTitle = $jobTitle;

        return $this;
    }

    public function getStartedOn(): ?DateTimeImmutable
    {
        return $this->startedOn;
    }

    public function setStartedOn(?DateTimeImmutable $startedOn): static
    {
        $this->startedOn = $startedOn;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getSalary(): ?int
    {
        return $this->salary;
    }

    public function setSalary(?int $salary): static
    {
        $this->salary = $salary;

        return $this;
    }

    public function getBirthday(): ?DateTimeImmutable
    {
        return $this->birthday;
    }

    public function setBirthday(?DateTimeImmutable $birthday): static
    {
        $this->birthday = $birthday;

        return $this;
    }

    public function getAppraisal(): ?string
    {
        return $this->appraisal;
    }

    public function setAppraisal(?string $appraisal): static
    {
        $this->appraisal = $appraisal;

        return $this;
    }
}
