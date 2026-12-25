<?php

namespace App\Livewire;

use App\Services\ReviewStats;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Rückblick: Jahresrückblick in Szenen, Jahres- und Monatsstatistik und die gesehenen Filme des Zeitraums.
 */
#[Title('Rückblick')]
class Review extends Component
{
    private const int MOVIES_PER_PAGE = 24;

    #[Url(as: 'jahr', except: '')]
    public string $year = '';

    #[Url(as: 'monat', except: '')]
    public string $month = '';

    public int $movieLimit = self::MOVIES_PER_PAGE;

    /**
     * @return list<int>
     */
    #[Computed]
    public function years(): array
    {
        return ReviewStats::years();
    }

    /**
     * Gewähltes Jahr; ohne (gültige) Auswahl das aktuelle, sonst das jüngste mit Sichtungen.
     */
    #[Computed]
    public function selectedYear(): ?int
    {
        $currentYear = (int) now(config('app.timezone'))->format('Y');

        return match (true) {
            in_array((int) $this->year, $this->years, true) => (int) $this->year,
            in_array($currentYear, $this->years, true) => $currentYear,
            default => $this->years[0] ?? null,
        };
    }

    #[Computed]
    public function selectedMonth(): ?int
    {
        $month = (int) $this->month;

        return $month >= 1 && $month <= 12 ? $month : null;
    }

    #[Computed]
    public function stats(): ?ReviewStats
    {
        return $this->selectedYear !== null ? new ReviewStats($this->selectedYear, $this->selectedMonth) : null;
    }

    public function chooseYear(int $year): void
    {
        $this->year = (string) $year;
        $this->month = '';
        $this->movieLimit = self::MOVIES_PER_PAGE;
        unset($this->selectedYear, $this->selectedMonth, $this->stats);
    }

    public function chooseMonth(int $month): void
    {
        $this->month = $month >= 1 && $month <= 12 && $month !== $this->selectedMonth ? (string) $month : '';
        $this->movieLimit = self::MOVIES_PER_PAGE;
        unset($this->selectedMonth, $this->stats);
    }

    public function showMoreMovies(): void
    {
        $this->movieLimit += self::MOVIES_PER_PAGE;
    }

    public function render(): View
    {
        return view('livewire.review');
    }
}
