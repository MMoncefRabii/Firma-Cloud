<?php

namespace App\Entity;

use App\Entity\Enum\State;
use App\Entity\Enum\Priority;
use App\Entity\Enum\TaskType;

use App\Repository\TaskRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TaskRepository::class)]
class Task
{


    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'integer', enumType: State::class)]
    private State $state;

    #[ORM\Column(type: 'integer', enumType: Priority::class)]
    private Priority $priority;

    #[ORM\Column(type: 'integer', enumType: TaskType::class)]
    private TaskType $type;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $startDate = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $endDate = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    private ?float $estimatedHours = null;

    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    private ?float $actualHours = null;

    #[ORM\ManyToOne(targetEntity: Project::class, inversedBy: "tasks")]
    #[ORM\JoinColumn(nullable: false)]
    private ?Project $project;

    /**
     * @var Collection<int, Employes>
     */
    #[ORM\ManyToMany(targetEntity: Employes::class, inversedBy: 'tasks')]
    #[ORM\JoinTable(name: 'task_employe')]
    #[ORM\JoinColumn(name: 'task_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'employe_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private Collection $employees;

    public function __construct()
    {
        $this->employees = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getEstimatedHours(): ?float
    {
        return $this->estimatedHours;
    }

    public function setEstimatedHours(?float $estimatedHours): static
    {
        $this->estimatedHours = $estimatedHours;

        return $this;
    }

    public function getActualHours(): ?float
    {
        return $this->actualHours;
    }

    public function setActualHours(?float $actualHours): static
    {
        $this->actualHours = $actualHours;

        return $this;
    }

    public function getState(): ?State
    {
        return $this->state;
    }

    public function setState(State $state): static
    {
        $this->state = $state;

        return $this;
    }

    public function getPriority(): ?Priority
    {
        return $this->priority;
    }

    public function setPriority(Priority $priority): static
    {
        $this->priority = $priority;

        return $this;
    }

    public function getType(): ?TaskType
    {
        return $this->type;
    }

    public function setType(TaskType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getStartDate(): ?\DateTimeInterface
    {
        return $this->startDate;
    }

    public function setStartDate(\DateTimeInterface $startDate): static
    {
        $this->startDate = $startDate;

        return $this;
    }

    public function getEndDate(): ?\DateTimeInterface
    {
        return $this->endDate;
    }

    public function setEndDate(\DateTimeInterface $endDate): static
    {
        $this->endDate = $endDate;

        return $this;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(?Project $project): static
    {
        $this->project = $project;

        return $this;
    }

    public function getEmploye(): ?Employes
    {
        return $this->employees->first() ?: null;
    }

    public function setEmploye(?Employes $employe): static
    {
        foreach ($this->employees->toArray() as $existingEmployee) {
            $this->removeEmployee($existingEmployee);
        }
        if ($employe !== null) {
            $this->addEmployee($employe);
        }

        return $this;
    }

    /**
     * @return Collection<int, Employes>
     */
    public function getEmployees(): Collection
    {
        return $this->employees;
    }

    public function addEmployee(Employes $employee): static
    {
        if (!$this->employees->contains($employee)) {
            $this->employees->add($employee);
            $employee->addTask($this);
        }

        return $this;
    }

    public function removeEmployee(Employes $employee): static
    {
        if ($this->employees->removeElement($employee)) {
            $employee->getTasks()->removeElement($this);
        }

        return $this;
    }

    public function clearEmployees(): static
    {
        foreach ($this->employees->toArray() as $employee) {
            $this->removeEmployee($employee);
        }

        return $this;
    }

    public function getAssignee(): ?Employes
    {
        return $this->getEmploye();
    }

    public function setAssignee(?Employes $assignee): static
    {
        return $this->setEmploye($assignee);
    }
}
