<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Car;
use App\Model\Identity;
use App\Repository\CarRepository;

final class CarService
{
    public function __construct(private readonly CarRepository $cars)
    {
    }

    public function add(Identity $client, array $fields): int
    {
        $plate = strtoupper(str_replace(' ', '', $this->text($fields['plate'] ?? null)));
        $make = trim($this->text($fields['make'] ?? null));
        $model = trim($this->text($fields['model'] ?? null));
        $year = $this->integer($fields['productionYear'] ?? null, 1900, 2100);
        $mileage = $this->integer($fields['mileage'] ?? null, 0, 2147483647);

        $errors = [];
        if (!preg_match('/\A[A-Z0-9]{1,12}\z/', $plate)) {
            $errors['plate'] = 'Wpisz od 1 do 12 liter A–Z lub cyfr. Możesz użyć spacji.';
        }
        if ($make === '' || mb_strlen($make) > 60) {
            $errors['make'] = 'Podaj markę (od 1 do 60 znaków).';
        }
        if ($model === '' || mb_strlen($model) > 60) {
            $errors['model'] = 'Podaj model (od 1 do 60 znaków).';
        }
        if ($year === null) {
            $errors['productionYear'] = 'Wpisz rok od 1900 do 2100.';
        }
        if ($mileage === null) {
            $errors['mileage'] = 'Wpisz pełne kilometry od 0 do 2 147 483 647.';
        }
        if ($errors !== []) {
            throw new ClientRequestException(422, $errors);
        }

        $id = $this->cars->createForOwner(new Car(
            ownerId: $client->getId(),
            plate: $plate,
            make: $make,
            model: $model,
            productionYear: $year,
            mileage: $mileage,
        ));
        if ($id === null) {
            throw new ClientRequestException(409, ['plate' => 'Nie można dodać auta o tej rejestracji.']);
        }

        return $id;
    }

    private function text(mixed $value): string
    {
        return is_string($value) && !str_contains($value, "\0") && mb_check_encoding($value, 'UTF-8')
            ? $value : '';
    }

    private function integer(mixed $value, int $min, int $max): ?int
    {
        if (!is_string($value) || !preg_match('/\A[0-9]+\z/', $value)) {
            return null;
        }
        $number = (int) $value;

        return $number >= $min && $number <= $max ? $number : null;
    }
}
