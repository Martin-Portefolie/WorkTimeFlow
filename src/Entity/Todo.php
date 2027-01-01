<?php

namespace App\Entity;

use App\Enum\TodoStatus;
use App\Repository\TodoRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TodoRepository::class)]
class Todo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $dateStart = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $dateEnd = null;

    #[ORM\ManyToOne(inversedBy: 'todos')]
    private ?Project $project = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $assignee = null;

    /**
     * @var Collection<int, Timelog>
     */
    #[ORM\OneToMany(targetEntity: Timelog::class, mappedBy: 'todo')]
    private Collection $timelogs;

    #[ORM\Column(type: 'string', length: 50, enumType: TodoStatus::class, options: ['default' => 'Pending'])]
    private TodoStatus $status = TodoStatus::PENDING;

    public function __construct()
    {
        $this->timelogs = new ArrayCollection();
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

    public function getDateStart(): ?\DateTimeInterface
    {
        return $this->dateStart;
    }

    public function setDateStart(?\DateTimeInterface $dateStart): static
    {
        $this->dateStart = $dateStart;

        return $this;
    }

    public function getDateEnd(): ?\DateTimeInterface
    {
        return $this->dateEnd;
    }

    public function setDateEnd(?\DateTimeInterface $dateEnd): static
    {
        $this->dateEnd = $dateEnd;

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

    /**
     * @return Collection<int, Timelog>
     */
    public function getTimelogs(): Collection
    {
        return $this->timelogs;
    }

    public function addTimelog(Timelog $timelog): static
    {
        if (!$this->timelogs->contains($timelog)) {
            $this->timelogs->add($timelog);
            $timelog->setTodo($this);
        }

        return $this;
    }

    public function removeTimelog(Timelog $timelog): static
    {
        if ($this->timelogs->removeElement($timelog)) {
            // set the owning side to null (unless already changed)
            if ($timelog->getTodo() === $this) {
                $timelog->setTodo(null);
            }
        }

        return $this;
    }

    public function getStatus(): TodoStatus
    {
        return $this->status;
    }

    public function getAssignee(): ?User
    {
        return $this->assignee;
    }

    public function boardColumn(User $viewer): string
    {
        // Mine and Team are two views of the same stored status.
        if ($this->status->isActive()) {
            if ($this->assignee === null) {
                return TodoStatus::PENDING->value;
            }
            return $this->assignee === $viewer ? TodoStatus::IN_PROGRESS->value : 'team';
        }

        // Keep historical pauses visible without rewriting them as Pending.
        return $this->status === TodoStatus::PAUSED ? TodoStatus::PENDING->value : $this->status->value;
    }

    public function isWorkedOnByAnother(User $user): bool
    {
        return $this->status->isActive() && $this->assignee !== null && $this->assignee !== $user;
    }

    /** @return list<string> Board destinations used by both the UI and the write endpoint. */
    public function availableMoves(User $actor): array
    {
        if ($this->isWorkedOnByAnother($actor)) {
            return [];
        }

        // Existing active cards without an owner must be claimed before advancing.
        if ($this->status->isActive() && $this->assignee === null) {
            return ['in progress', 'pending', 'backlog'];
        }

        return match ($this->status) {
            TodoStatus::BACKLOG => ['in progress'],
            TodoStatus::PREPARING => ['backlog', 'pending'],
            TodoStatus::PENDING, TodoStatus::PAUSED => ['backlog', 'in progress'],
            TodoStatus::IN_PROGRESS => ['pending', 'backlog', 'review'],
            TodoStatus::REVIEW => ['in progress'],
            TodoStatus::REVIEWING => ['pending', 'review', 'completed'],
            TodoStatus::COMPLETED => ['in progress'],
        };
    }

    public function moveTo(TodoStatus $status, User $actor): void
    {
        if ($this->isWorkedOnByAnother($actor)) {
            throw new \DomainException('already_taken');
        }
        if (!in_array($status->value, $this->availableMoves($actor), true)) {
            throw new \DomainException('invalid_move');
        }

        if ($status === TodoStatus::IN_PROGRESS) {
            // Remember which step the owner picked up, including across page reloads.
            $status = match ($this->status) {
                TodoStatus::BACKLOG => TodoStatus::PREPARING,
                TodoStatus::REVIEW => TodoStatus::REVIEWING,
                default => TodoStatus::IN_PROGRESS,
            };
            $this->assignee = $actor;
        } elseif ($status === TodoStatus::PENDING || $status === TodoStatus::BACKLOG) {
            $this->assignee = null;
        }
        $this->status = $status;
    }

    public function setStatus(TodoStatus $status): self
    {
        $this->status = $status;

        return $this;
    }
}
