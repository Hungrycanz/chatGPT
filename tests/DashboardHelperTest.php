<?php

namespace Tests;

use App\DashboardHelper;
use PHPUnit\Framework\TestCase;

class DashboardHelperTest extends TestCase
{
    // ---------------------------------------------------------------
    // getCategories()
    // ---------------------------------------------------------------

    public function testGetCategoriesReturnsExactlySixEntries(): void
    {
        $categories = DashboardHelper::getCategories();
        $this->assertCount(6, $categories);
    }

    public function testGetCategoriesKeysAreExpectedSlugs(): void
    {
        $expected = ['quran', 'project', 'subject', 'book', 'religious', 'electrical'];
        $this->assertSame($expected, array_keys(DashboardHelper::getCategories()));
    }

    public function testGetCategoriesValuesAreStrings(): void
    {
        foreach (DashboardHelper::getCategories() as $key => $label) {
            $this->assertIsString($label, "Label for '$key' should be a string");
            $this->assertNotEmpty($label, "Label for '$key' should not be empty");
        }
    }

    // ---------------------------------------------------------------
    // getIcons()
    // ---------------------------------------------------------------

    public function testGetIconsMatchesCategoryKeys(): void
    {
        $this->assertSame(
            array_keys(DashboardHelper::getCategories()),
            array_keys(DashboardHelper::getIcons())
        );
    }

    public function testGetIconsValuesAreNonEmptyStrings(): void
    {
        foreach (DashboardHelper::getIcons() as $key => $icon) {
            $this->assertIsString($icon);
            $this->assertNotEmpty($icon, "Icon for '$key' should not be empty");
        }
    }

    // ---------------------------------------------------------------
    // resolveDisplayDate()
    // ---------------------------------------------------------------

    public function testResolveDisplayDateWithValidDate(): void
    {
        $this->assertSame('2025-06-15', DashboardHelper::resolveDisplayDate('2025-06-15'));
    }

    public function testResolveDisplayDateWithDifferentFormats(): void
    {
        $this->assertSame('2025-01-01', DashboardHelper::resolveDisplayDate('January 1 2025'));
        $this->assertSame('2025-12-25', DashboardHelper::resolveDisplayDate('2025-12-25'));
    }

    public function testResolveDisplayDateWithNullReturnsToday(): void
    {
        $this->assertSame(date('Y-m-d'), DashboardHelper::resolveDisplayDate(null));
    }

    public function testResolveDisplayDateWithInvalidStringReturnsToday(): void
    {
        $this->assertSame(date('Y-m-d'), DashboardHelper::resolveDisplayDate('not-a-date'));
    }

    public function testResolveDisplayDateWithEmptyStringReturnsToday(): void
    {
        $this->assertSame(date('Y-m-d'), DashboardHelper::resolveDisplayDate(''));
    }

    // ---------------------------------------------------------------
    // getAdjacentDates()
    // ---------------------------------------------------------------

    public function testGetAdjacentDatesReturnsCorrectPrevAndNext(): void
    {
        $adj = DashboardHelper::getAdjacentDates('2025-06-15');
        $this->assertSame('2025-06-14', $adj['prev']);
        $this->assertSame('2025-06-16', $adj['next']);
    }

    public function testGetAdjacentDatesAtMonthBoundary(): void
    {
        $adj = DashboardHelper::getAdjacentDates('2025-07-01');
        $this->assertSame('2025-06-30', $adj['prev']);
        $this->assertSame('2025-07-02', $adj['next']);
    }

    public function testGetAdjacentDatesAtYearBoundary(): void
    {
        $adj = DashboardHelper::getAdjacentDates('2026-01-01');
        $this->assertSame('2025-12-31', $adj['prev']);
        $this->assertSame('2026-01-02', $adj['next']);
    }

    public function testGetAdjacentDatesLeapDay(): void
    {
        $adj = DashboardHelper::getAdjacentDates('2024-02-29');
        $this->assertSame('2024-02-28', $adj['prev']);
        $this->assertSame('2024-03-01', $adj['next']);
    }

    // ---------------------------------------------------------------
    // fillMissingTasks()
    // ---------------------------------------------------------------

    public function testFillMissingTasksAddsMissingCategories(): void
    {
        $categories = ['a' => 'Alpha', 'b' => 'Beta'];
        $tasks = [
            'a' => ['task' => 'Do A', 'status' => 50, 'notes' => 'n'],
        ];

        $filled = DashboardHelper::fillMissingTasks($categories, $tasks);

        $this->assertArrayHasKey('a', $filled);
        $this->assertArrayHasKey('b', $filled);
        $this->assertSame('Do A', $filled['a']['task']);
        $this->assertSame('(No task set)', $filled['b']['task']);
        $this->assertSame(0, $filled['b']['status']);
        $this->assertSame('', $filled['b']['notes']);
    }

    public function testFillMissingTasksDoesNotOverwriteExisting(): void
    {
        $categories = ['x' => 'X'];
        $tasks = ['x' => ['task' => 'Existing', 'status' => 80, 'notes' => 'keep']];

        $filled = DashboardHelper::fillMissingTasks($categories, $tasks);

        $this->assertSame('Existing', $filled['x']['task']);
        $this->assertSame(80, $filled['x']['status']);
        $this->assertSame('keep', $filled['x']['notes']);
    }

    public function testFillMissingTasksWithAllEmpty(): void
    {
        $categories = DashboardHelper::getCategories();
        $filled = DashboardHelper::fillMissingTasks($categories, []);

        foreach ($categories as $key => $label) {
            $this->assertSame('(No task set)', $filled[$key]['task']);
            $this->assertSame(0, $filled[$key]['status']);
        }
    }

    public function testFillMissingTasksWithAllPresent(): void
    {
        $categories = ['a' => 'A'];
        $tasks = ['a' => ['task' => 'T', 'status' => 10, 'notes' => '']];

        $filled = DashboardHelper::fillMissingTasks($categories, $tasks);
        $this->assertSame($tasks, $filled);
    }

    // ---------------------------------------------------------------
    // progressToDash()
    // ---------------------------------------------------------------

    public function testProgressToDashNormal(): void
    {
        $result = DashboardHelper::progressToDash(40);
        $this->assertSame(40, $result['pct']);
        $this->assertEqualsWithDelta(40.0, $result['dash'], 0.001);
    }

    public function testProgressToDashZero(): void
    {
        $result = DashboardHelper::progressToDash(0);
        $this->assertSame(0, $result['pct']);
        $this->assertEqualsWithDelta(0.0, $result['dash'], 0.001);
    }

    public function testProgressToDashHundred(): void
    {
        $result = DashboardHelper::progressToDash(100);
        $this->assertSame(100, $result['pct']);
        $this->assertEqualsWithDelta(100.0, $result['dash'], 0.001);
    }

    public function testProgressToDashClampsNegative(): void
    {
        $result = DashboardHelper::progressToDash(-20);
        $this->assertSame(0, $result['pct']);
        $this->assertEqualsWithDelta(0.0, $result['dash'], 0.001);
    }

    public function testProgressToDashClampsAbove100(): void
    {
        $result = DashboardHelper::progressToDash(250);
        $this->assertSame(100, $result['pct']);
        $this->assertEqualsWithDelta(100.0, $result['dash'], 0.001);
    }

    /**
     * @dataProvider progressDataProvider
     */
    public function testProgressToDashWithDataProvider(int $input, int $expectedPct, float $expectedDash): void
    {
        $result = DashboardHelper::progressToDash($input);
        $this->assertSame($expectedPct, $result['pct']);
        $this->assertEqualsWithDelta($expectedDash, $result['dash'], 0.001);
    }

    public function progressDataProvider(): array
    {
        return [
            'zero'        => [0, 0, 0.0],
            'quarter'     => [25, 25, 25.0],
            'half'        => [50, 50, 50.0],
            'three-quarter' => [75, 75, 75.0],
            'full'        => [100, 100, 100.0],
            'negative'    => [-5, 0, 0.0],
            'over'        => [120, 100, 100.0],
        ];
    }

    // ---------------------------------------------------------------
    // iconFor()
    // ---------------------------------------------------------------

    public function testIconForKnownCategory(): void
    {
        $this->assertSame('📖', DashboardHelper::iconFor('quran'));
        $this->assertSame('💻', DashboardHelper::iconFor('project'));
    }

    public function testIconForUnknownCategoryReturnsBullet(): void
    {
        $this->assertSame('•', DashboardHelper::iconFor('unknown'));
        $this->assertSame('•', DashboardHelper::iconFor(''));
    }

    // ---------------------------------------------------------------
    // buildPlaceholders()
    // ---------------------------------------------------------------

    public function testBuildPlaceholdersWithSixCategories(): void
    {
        $categories = DashboardHelper::getCategories();
        $this->assertSame('?,?,?,?,?,?', DashboardHelper::buildPlaceholders($categories));
    }

    public function testBuildPlaceholdersWithOneCategory(): void
    {
        $this->assertSame('?', DashboardHelper::buildPlaceholders(['a' => 'A']));
    }

    public function testBuildPlaceholdersWithEmpty(): void
    {
        $this->assertSame('', DashboardHelper::buildPlaceholders([]));
    }

    // ---------------------------------------------------------------
    // buildBindTypes()
    // ---------------------------------------------------------------

    public function testBuildBindTypesWithSixCategories(): void
    {
        $categories = DashboardHelper::getCategories();
        $this->assertSame('sssssss', DashboardHelper::buildBindTypes($categories));
        $this->assertSame(7, strlen(DashboardHelper::buildBindTypes($categories)));
    }

    public function testBuildBindTypesWithOneCategory(): void
    {
        $this->assertSame('ss', DashboardHelper::buildBindTypes(['a' => 'A']));
    }

    // ---------------------------------------------------------------
    // formatDisplayDate()
    // ---------------------------------------------------------------

    public function testFormatDisplayDateFormat(): void
    {
        $formatted = DashboardHelper::formatDisplayDate('2025-06-15');
        $this->assertSame('Sunday, 15 Jun 2025', $formatted);
    }

    public function testFormatDisplayDateAnotherDate(): void
    {
        $formatted = DashboardHelper::formatDisplayDate('2024-12-25');
        $this->assertSame('Wednesday, 25 Dec 2024', $formatted);
    }

    public function testFormatDisplayDateLeapDay(): void
    {
        $formatted = DashboardHelper::formatDisplayDate('2024-02-29');
        $this->assertSame('Thursday, 29 Feb 2024', $formatted);
    }
}
