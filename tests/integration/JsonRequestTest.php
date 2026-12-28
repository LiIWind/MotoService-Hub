<?php

declare(strict_types=1);

use App\JsonRequest;

require __DIR__ . '/IntegrationTest.php';

final class JsonRequestTest extends IntegrationTest
{
    public function run(): void
    {
        $this->check(JsonRequest::parse('application/json; charset=utf-8', '{}') === [], 'Pusty obiekt.');
        $fields = JsonRequest::parse(' Application/JSON ; charset=UTF-8 ', '{"id":"1","flag":false,"n":1,"text":null}');
        $this->check($fields === ['id' => '1', 'flag' => false, 'n' => 1, 'text' => null], 'Typy pól JSON.');

        foreach (['', 'text/plain', 'application/jsonp', 'application/x-www-form-urlencoded'] as $type) {
            $this->reject($type, '{', 415);
        }
        foreach (['', '{', 'null', '123', '[]', 'false', '"tekst"', '{"a":1}{}', '{"a":"' . "\xff" . '"}'] as $raw) {
            $this->reject('application/json', $raw, 400);
        }
        echo "OK: typ treści, obiekt JSON, zachowanie typów i odrzucanie błędnych żądań.\n";
    }

    private function reject(string $type, string $raw, int $status): void
    {
        try {
            JsonRequest::parse($type, $raw);
        } catch (InvalidArgumentException $error) {
            $this->check($error->getCode() === $status, "Oczekiwano HTTP $status.");
            return;
        }

        throw new RuntimeException("Nie odrzucono żądania kodem $status.");
    }
}

(new JsonRequestTest())->run();
