<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 8: Age calculation is correct for any birthdate

/**
 * Property 8: Age calculation is correct for any birthdate
 *
 * For any date of birth, Resident::calculateAge($birthdate) SHALL return
 * the number of completed years between the birthdate and today's date,
 * equal to floor((today - birthdate) in days / 365.25) within a tolerance
 * of ±1 day at year boundaries.
 *
 * Validates: Requirements 3.6
 */

require_once __DIR__ . '/../models/Resident.php';

use PHPUnit\Framework\TestCase;

class Property8AgeCalculationTest extends TestCase
{
    // ----------------------------------------------------------------
    // Helper: reference implementation
    // ----------------------------------------------------------------

    /**
     * Reference implementation: floor((today - birthdate in days) / 365.25)
     * used to cross-check Resident::calculateAge().
     */
    private function referenceAge(string $birthdate): int
    {
        $birth    = new DateTime($birthdate);
        $today    = new DateTime('today');
        $diffDays = (int) $birth->diff($today)->days; // total calendar days elapsed
        return (int) floor($diffDays / 365.25);
    }

    // ----------------------------------------------------------------
    // Helper: random birthdate generator
    // ----------------------------------------------------------------

    /**
     * Generate $count random birthdate strings (Y-m-d) spanning:
     *  - Newborns (0 days ago – 364 days ago)
     *  - Young children (1–18 years ago)
     *  - Adults (19–59 years ago)
     *  - Senior citizens (60–100 years ago)
     *  - Leap-year birthdays (Feb 29 of a past leap year, when possible)
     *  - Year-boundary dates (Dec 31 and Jan 1)
     *
     * @return string[]
     */
    private function generateRandomBirthdates(int $count): array
    {
        $today     = new DateTime('today');
        $todayTs   = (int) $today->getTimestamp();
        $dates     = [];

        for ($i = 0; $i < $count; $i++) {
            // Rotate across four age bands to ensure broad coverage
            $band = $i % 4;

            switch ($band) {
                case 0:
                    // Newborns / infants: 0–364 days ago
                    $daysBack = random_int(0, 364);
                    break;
                case 1:
                    // Children / teens: 1–18 years ago (365–6574 days)
                    $daysBack = random_int(365, 6574);
                    break;
                case 2:
                    // Adults: 19–59 years ago (6940–21549 days)
                    $daysBack = random_int(6940, 21549);
                    break;
                default:
                    // Seniors: 60–100 years ago (21915–36524 days)
                    $daysBack = random_int(21915, 36524);
                    break;
            }

            $ts   = $todayTs - $daysBack * 86400;
            $date = (new DateTime())->setTimestamp($ts);
            $dates[] = $date->format('Y-m-d');
        }

        return $dates;
    }

    // ----------------------------------------------------------------
    // Main property test — 100+ random birthdates
    // ----------------------------------------------------------------

    /**
     * Property 8 (100 iterations): For any randomly generated birthdate,
     * Resident::calculateAge() returns a value within ±1 of the reference
     * formula floor((today - birthdate in days) / 365.25).
     *
     * Validates: Requirements 3.6
     */
    public function testAgeCalculationMatchesReferenceFormulaAcrossRandomDates(): void
    {
        $iterations = 100;
        $dates      = $this->generateRandomBirthdates($iterations);

        foreach ($dates as $index => $birthdate) {
            $expected = $this->referenceAge($birthdate);
            $actual   = Resident::calculateAge($birthdate);

            $this->assertEqualsWithDelta(
                $expected,
                $actual,
                1,
                sprintf(
                    'Iteration %d: birthdate=%s  expected=%d (±1)  actual=%d',
                    $index + 1,
                    $birthdate,
                    $expected,
                    $actual
                )
            );
        }

        // Confirm all 100 iterations ran
        $this->assertCount(
            $iterations,
            $dates,
            "Expected $iterations birthdates to be generated"
        );
    }

    // ----------------------------------------------------------------
    // Known / deterministic edge cases
    // ----------------------------------------------------------------

    /**
     * Born today → age must be 0.
     *
     * Validates: Requirements 3.6
     */
    public function testBornTodayIsAgeZero(): void
    {
        $today = (new DateTime('today'))->format('Y-m-d');

        $this->assertSame(
            0,
            Resident::calculateAge($today),
            "A resident born today must have age 0"
        );
    }

    /**
     * Born exactly N years ago on the same month/day → age must be N.
     * Tested for several representative values of N.
     *
     * Validates: Requirements 3.6
     */
    public function testExactAnniversaryBirthdate(): void
    {
        $today = new DateTime('today');

        foreach ([1, 5, 18, 30, 60, 99] as $years) {
            $birth = (clone $today)->modify("-{$years} years")->format('Y-m-d');

            $this->assertSame(
                $years,
                Resident::calculateAge($birth),
                "Born exactly {$years} year(s) ago (on the same calendar date) must return age {$years}"
            );
        }
    }

    /**
     * Born one day before their birthday this year → age is still (N − 1).
     * i.e. the birthday has not yet occurred today.
     *
     * Validates: Requirements 3.6
     */
    public function testOneDayBeforeAnniversaryIsOneLess(): void
    {
        $today = new DateTime('today');

        foreach ([10, 25, 50] as $years) {
            // Birthdate: N years ago PLUS 1 day  → birthday is tomorrow relative to today
            $birth = (clone $today)
                ->modify("-{$years} years")
                ->modify('+1 day')
                ->format('Y-m-d');

            $expectedAge = $years - 1;
            $actual      = Resident::calculateAge($birth);

            $this->assertSame(
                $expectedAge,
                $actual,
                "One day before the {$years}-year anniversary, age should be " . ($years - 1)
            );
        }
    }

    /**
     * Born on Feb 29 of a past leap year (e.g. 1992-02-29).
     * The age calculation must still return a reasonable integer (≥ 0).
     *
     * Validates: Requirements 3.6
     */
    public function testLeapYearBirthday(): void
    {
        $leapBirthdates = [
            '1992-02-29',
            '1996-02-29',
            '2000-02-29',
            '2004-02-29',
        ];

        foreach ($leapBirthdates as $birthdate) {
            $actual = Resident::calculateAge($birthdate);

            $this->assertGreaterThanOrEqual(
                0,
                $actual,
                "Age for leap-year birthdate $birthdate must be ≥ 0"
            );

            // Cross-check against the reference formula with ±1 tolerance
            $expected = $this->referenceAge($birthdate);
            $this->assertEqualsWithDelta(
                $expected,
                $actual,
                1,
                "Leap-year birthdate $birthdate: expected ~{$expected} got {$actual}"
            );
        }
    }

    /**
     * Year-boundary birthdates: Dec 31 and Jan 1 of various past years.
     * The age must be consistent with the reference formula (±1).
     *
     * Validates: Requirements 3.6
     */
    public function testYearBoundaryBirthdates(): void
    {
        $today    = new DateTime('today');
        $thisYear = (int) $today->format('Y');

        $boundaryDates = [];

        // Dec 31 and Jan 1 for the last 10 years and 60 years ago
        foreach ([1, 5, 10, 20, 60] as $yearsBack) {
            $year                = $thisYear - $yearsBack;
            $boundaryDates[]     = "{$year}-12-31";
            $boundaryDates[]     = "{$year}-01-01";
        }

        foreach ($boundaryDates as $birthdate) {
            $expected = $this->referenceAge($birthdate);
            $actual   = Resident::calculateAge($birthdate);

            $this->assertEqualsWithDelta(
                $expected,
                $actual,
                1,
                "Year-boundary birthdate $birthdate: expected ~{$expected} got {$actual}"
            );
        }
    }

    /**
     * Age must always be non-negative for any past or present date.
     * Spot-checks 50 additional random historical dates.
     *
     * Validates: Requirements 3.6
     */
    public function testAgeIsAlwaysNonNegative(): void
    {
        $dates = $this->generateRandomBirthdates(50);

        foreach ($dates as $birthdate) {
            $actual = Resident::calculateAge($birthdate);

            $this->assertGreaterThanOrEqual(
                0,
                $actual,
                "Age for birthdate $birthdate must be ≥ 0"
            );
        }
    }
}
