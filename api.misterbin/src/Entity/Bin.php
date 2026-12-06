<?php

namespace App\Entity;

use App\Repository\BinRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BinRepository::class)]
#[ORM\Index(name: 'idx_bin_imported_name', columns: ['imported', 'name'])]
class Bin
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private $id;

    /**
     * For imported bins: the open-data identifier (id_cav), used to match records between two
     * imports. For bins added in the admin: any label.
     */
    #[ORM\Column(type: Types::STRING, length: 255)]
    private $Name;

    #[ORM\Column(type: Types::TEXT)]
    private $adress;

    #[ORM\Column(type: Types::FLOAT)]
    private $lat;

    #[ORM\Column(type: Types::FLOAT)]
    private $lon;

    /**
     * True when the bin comes from the open-data import. Only imported bins are updated or
     * removed by the next import; bins added by hand in the admin are never touched by it.
     */
    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $imported = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->Name;
    }

    public function setName(string $Name): self
    {
        $this->Name = $Name;

        return $this;
    }

    public function getAdress(): ?string
    {
        return $this->adress;
    }

    public function setAdress(string $adress): self
    {
        $this->adress = $adress;

        return $this;
    }

    // lat/lon are stored as floats but exposed as strings: /getAllBin has
    // always returned them as JSON strings ("lat":"43.6047") and the front relies on that payload.
    public function getLat(): ?string
    {
        return null === $this->lat ? null : (string) $this->lat;
    }

    public function setLat(string $lat): self
    {
        $this->lat = (float) $lat;

        return $this;
    }

    public function getLon(): ?string
    {
        return null === $this->lon ? null : (string) $this->lon;
    }

    public function setLon(string $lon): self
    {
        $this->lon = (float) $lon;

        return $this;
    }

    public function isImported(): bool
    {
        return $this->imported;
    }

    public function setImported(bool $imported): self
    {
        $this->imported = $imported;

        return $this;
    }
}
