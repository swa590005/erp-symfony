<?php
declare(strict_types=1);
namespace App\Controller\Api;

use App\Entity\Supplier;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class SupplierApiController extends AbstractController
{
    /**
     * Creates a new supplier from a JSON body (used by other systems, e.g. an import tool).
     *
     * Missing fields become empty string, so the validator can report them
     * instead of the setters failing with a TypeError.
     * All rules live on the Supplier entity as #[Assert] attributes and
     * #[UniqueEntity]; this action only runs them and formats the result.
     *
     * Returns 422 with {"errors": {field: [messages]}} if any rule fails,
     * otherwise 201 with the saved supplier's fields.
     */
    #[Route('/api/suppliers', name: 'app_api_suppliers', methods: ['POST'])]
    public function createSupplier(Request $request, EntityManagerInterface $entityManager, ValidatorInterface $validator): JsonResponse
    {
        $data = $request->toArray();
        $supplier = new Supplier();
        $supplier->setSupplierName($data['supplierName'] ?? '');
        $supplier->setSupplierNumber($data['supplierNumber'] ?? '');
        $supplier->setEmailAddress($data['emailAddress'] ?? '');
        $supplier->setAddress($data['address'] ?? '');
        $supplier->setPhoneNumber($data['phoneNumber'] ?? null);

        $violations = $validator->validate($supplier);
        if ($violations->count() > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[$violation->getPropertyPath()][] = $violation->getMessage();
            }
            return $this->json(['errors' => $errors], 422);
        }
        $entityManager->persist($supplier);
        $entityManager->flush();

        $output = [
            'supplierName' => $supplier->getSupplierName(),
            'supplierNumber' => $supplier->getSupplierNumber(),
            'emailAddress' => $supplier->getEmailAddress(),
            'address' => $supplier->getAddress(),
            'phoneNumber' => $supplier->getPhoneNumber(),
        ];

        return $this->json($output, 201);
    }
}
