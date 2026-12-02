<?php
declare(strict_types=1);
namespace App\Entity;

use App\Repository\SupplierRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SupplierRepository::class)]
#[UniqueEntity(fields: ['supplierNumber'], message: 'This supplier already exists.')]
class Supplier
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    #[Assert\NotBlank(message: 'Supplier number is required and cannot be blank')]
    #[Assert\Length(max: 20)]
    #[Assert\Regex(pattern: '/^S-\d{3,}$/', message: 'Supplier number must look like S-101.')]
    private ?string $supplierNumber = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Supplier name is required and cannot be blank')]
    #[Assert\Length(max: 255)]
    private ?string $supplierName = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Email is required and cannot be blank')]
    #[Assert\Length(max: 255)]
    #[Assert\Email(message: 'Email is not a valid email address')]
    private ?string $emailAddress = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Address is required and cannot be blank')]
    #[Assert\Length(max: 255)]
    private ?string $address = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Assert\Length(max: 30)]
    private ?string $phoneNumber = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSupplierNumber(): ?string
    {
        return $this->supplierNumber;
    }

    public function setSupplierNumber(string $supplierNumber): static
    {
        $this->supplierNumber = $supplierNumber;

        return $this;
    }

    public function getSupplierName(): ?string
    {
        return $this->supplierName;
    }

    public function setSupplierName(string $supplierName): static
    {
        $this->supplierName = $supplierName;

        return $this;
    }

    public function getEmailAddress(): ?string
    {
        return $this->emailAddress;
    }

    public function setEmailAddress(string $emailAddress): static
    {
        $this->emailAddress = $emailAddress;

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phoneNumber;
    }

    public function setPhoneNumber(?string $phoneNumber): static
    {
        $this->phoneNumber = $phoneNumber;

        return $this;
    }
}
