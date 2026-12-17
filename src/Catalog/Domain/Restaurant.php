<?php

namespace App\Entity;

use App\Repository\RestaurantRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RestaurantRepository::class)]
class Restaurant
{
    /** Types de cuisine proposés => emoji "planète" (affichage). */
    public const CUISINES = [
        'Française' => '🥖',
        'Italienne' => '🍝',
        'Pizza' => '🍕',
        'Burger' => '🍔',
        'Japonaise' => '🍣',
        'Indienne' => '🍛',
        'Libanaise' => '🧆',
        'Mexicaine' => '🌮',
        'Végétarienne' => '🥗',
        'Autre' => '🍽️',
    ];

    /** Photo par défaut de chaque type de cuisine (public/img/photos/<nom>.jpg). */
    public const CUISINE_PHOTOS = [
        'Française' => 'bistrot', 'Italienne' => 'italienne', 'Pizza' => 'pizza', 'Burger' => 'burger-cat',
        'Japonaise' => 'japonaise', 'Indienne' => 'indienne', 'Libanaise' => 'libanaise',
        'Mexicaine' => 'mexicaine', 'Végétarienne' => 'vegetarienne', 'Autre' => 'autre',
    ];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    private string $name = '';

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "L'adresse est obligatoire.")]
    private string $address = '';

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'Le type de cuisine est obligatoire.')]
    private string $cuisineType = 'Autre';

    /** R-07 : minimum de commande, en centimes. */
    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'Le minimum ne peut pas être négatif.')]
    private int $minimumOrderCents = 0;

    /** R-04 : ouvert / fermé. Un nouveau restaurant est fermé tant que son responsable ne l'ouvre pas. */
    #[ORM\Column]
    private bool $open = false;

    /** Photo de couverture (chemin relatif à /public/img/). Sinon, photo par défaut du type de cuisine. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    /** R-01 / R-02 : un restaurateur = un seul restaurant, créé par un admin. */
    #[ORM\OneToOne(inversedBy: 'restaurant', targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, unique: true)]
    private ?User $owner = null;

    /** @var Collection<int, Product> */
    #[ORM\OneToMany(mappedBy: 'restaurant', targetEntity: Product::class)]
    #[ORM\OrderBy(['name' => 'ASC'])]
    private Collection $products;

    /** @var Collection<int, OpeningSlot> */
    #[ORM\OneToMany(mappedBy: 'restaurant', targetEntity: OpeningSlot::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['dayOfWeek' => 'ASC', 'opensAt' => 'ASC'])]
    private Collection $slots;

    public function __construct()
    {
        $this->products = new ArrayCollection();
        $this->slots = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getAddress(): string { return $this->address; }
    public function setAddress(string $address): static { $this->address = $address; return $this; }

    public function getCuisineType(): string { return $this->cuisineType; }
    public function setCuisineType(string $cuisineType): static { $this->cuisineType = $cuisineType; return $this; }

    public function getEmoji(): string { return self::CUISINES[$this->cuisineType] ?? '🍽️'; }

    public function getMinimumOrderCents(): int { return $this->minimumOrderCents; }
    public function setMinimumOrderCents(int $cents): static { $this->minimumOrderCents = $cents; return $this; }

    public function getImage(): ?string { return $this->image; }
    public function setImage(?string $image): static { $this->image = $image; return $this; }

    /** Photo affichée : la sienne, sinon celle de sa cuisine. */
    public function getCoverPhoto(): string
    {
        return $this->image ?? self::cuisinePhoto($this->cuisineType);
    }

    public static function cuisinePhoto(string $cuisine): string
    {
        return 'photos/' . (self::CUISINE_PHOTOS[$cuisine] ?? 'autre') . '.jpg';
    }

    /** Interrupteur manuel du restaurateur (R-04). Pour savoir s'il prend des commandes maintenant : isOpenAt(). */
    public function isOpen(): bool { return $this->open; }
    public function setOpen(bool $open): static { $this->open = $open; return $this; }

    /** @return Collection<int, OpeningSlot> */
    public function getSlots(): Collection { return $this->slots; }

    public function hasSchedule(): bool { return !$this->slots->isEmpty(); }

    /**
     * Remplace tous les créneaux.
     *
     * @param list<array{day: int, opens: string, closes: string}> $slots
     */
    public function setSchedule(array $slots): void
    {
        $this->slots->clear();
        foreach ($slots as $slot) {
            $this->slots->add(new OpeningSlot($this, $slot['day'], $slot['opens'], $slot['closes']));
        }
    }

    /** @return array<int, list<OpeningSlot>> créneaux groupés par jour (1 = lundi … 7 = dimanche) */
    public function getHoursByDay(): array
    {
        $days = array_fill(1, 7, []);
        foreach ($this->slots as $slot) {
            $days[$slot->getDayOfWeek()][] = $slot;
        }

        return $days;
    }

    /** Sans horaires renseignés, seul l'interrupteur compte. */
    public function isWithinHours(\DateTimeInterface $now): bool
    {
        return $this->currentSlot($now) !== null || !$this->hasSchedule();
    }

    /** R-04 / R-05 : prend des commandes si l'interrupteur est sur « ouvert » ET qu'on est dans les horaires. */
    public function isOpenAt(\DateTimeInterface $now): bool
    {
        return $this->open && $this->isWithinHours($now);
    }

    /** Créneau en cours, s'il y en a un. */
    public function currentSlot(\DateTimeInterface $now): ?OpeningSlot
    {
        $day = (int) $now->format('N');
        $time = $now->format('H:i');
        foreach ($this->slots as $slot) {
            if ($slot->getDayOfWeek() === $day && $slot->contains($time)) {
                return $slot;
            }
        }

        return null;
    }

    public function getOwner(): ?User { return $this->owner; }
    public function setOwner(User $owner): static { $this->owner = $owner; return $this; }

    /** @return Collection<int, Product> */
    public function getProducts(): Collection { return $this->products; }

    /**
     * R-11 / R-12 : la carte visible par un client, groupée par rubrique,
     * sans les produits masqués (en rupture).
     *
     * @return array<string, list<Product>> clé = libellé de la rubrique
     */
    public function getMenu(): array
    {
        $menu = [];
        foreach (ProductCategory::cases() as $category) {
            $items = [];
            foreach ($this->products as $product) {
                if ($product->getCategory() === $category && $product->isAvailable()) {
                    $items[] = $product;
                }
            }
            if ($items) {
                $menu[$category->value] = $items;
            }
        }

        return $menu;
    }
}
