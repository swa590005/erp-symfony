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
