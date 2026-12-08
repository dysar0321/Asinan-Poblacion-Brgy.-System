<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class ResidentValidationTest extends TestCase
{
    private function valid(array $override = []): array
    {
        return $override + [
            'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'birthdate' => '1985-03-12',
            'sex' => 'Male', 'civil_status' => 'Married', 'address' => 'Block 1 Lot 4',
            'contact_number' => '0917 123 4567',
        ];
    }

    public function testValidDataHasNoErrors(): void
    {
        $this->assertSame([], Resident::validateFields($this->valid()));
    }

    public function testFutureBirthdateIsRejected(): void
    {
        $errors = Resident::validateFields($this->valid(['birthdate' => date('Y-m-d', strtotime('+1 day'))]));
        $this->assertArrayHasKey('birthdate', $errors);
    }

    public function testImpossibleDateIsRejected(): void
    {
        $this->assertArrayHasKey('birthdate', Resident::validateFields($this->valid(['birthdate' => '2001-02-30'])));
    }

    public function testPhoneNumberRules(): void
    {
        $this->assertArrayNotHasKey('contact_number', Resident::validateFields($this->valid(['contact_number' => '+63 917-123-4567'])));
        $this->assertArrayHasKey('contact_number', Resident::validateFields($this->valid(['contact_number' => 'call me'])));
        $this->assertArrayHasKey('contact_number', Resident::validateFields($this->valid(['contact_number' => '123'])));
    }

    public function testErrorsAreKeyedByField(): void
    {
        $errors = Resident::validateFields(['first_name' => '', 'last_name' => '', 'birthdate' => '', 'sex' => '', 'civil_status' => '', 'address' => '']);
        foreach (['first_name', 'last_name', 'birthdate', 'sex', 'civil_status', 'address'] as $f) {
            $this->assertArrayHasKey($f, $errors);
        }
        $this->assertCount(6, Resident::validate([]), 'the old list form still works');
    }
}
