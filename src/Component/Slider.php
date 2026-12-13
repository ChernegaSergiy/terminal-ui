<?php

declare(strict_types=1);

namespace ChernegaSergiy\TerminalUi\Component;

use ChernegaSergiy\TerminalUi\Terminal\Ansi;
use ChernegaSergiy\TerminalUi\Terminal\Key;

/**
 * Provides an interactive slider input for terminal applications.
 */
class Slider extends AbstractComponent
{
    /**
     * Width of the progress bar in terminal cells.
     */
    private const BAR_WIDTH = 50;
    private const BAR_FILLED = '█';
    private const BAR_EMPTY = '░';

    private int $min;
    private int $max;
    private int $value;
    private int $step;
    private string $typed = '';
    private ?string $changeValueInstruction;
    private string $quickInputInstruction;

    /**
     * Slider constructor.
     *
     * @param  string                    $label   The label for the slider.
     * @param  int                       $min     The minimum value of the slider.
     * @param  int                       $max     The maximum value of the slider.
     * @param  int|null                  $default The default value of the slider (clamped to the range).
     * @param  int                       $step    The step increment/decrement for the slider.
     * @throws \InvalidArgumentException If $min is greater than $max or $step is less than 1.
     */
    public function __construct(
        string $label,
        int $min,
        int $max,
        ?int $default = null,
        int $step = 1,
        ?string $changeValueInstruction = null,
        string $quickInputInstruction = 'Or type a digit for quick input',
        bool $allowEsc = false
    ) {
        if ($min > $max) {
            throw new \InvalidArgumentException("Slider minimum ({$min}) must not exceed its maximum ({$max}).");
        }
        if ($step < 1) {
            throw new \InvalidArgumentException("Slider step must be at least 1, {$step} given.");
        }

        parent::__construct($label);
        $this->min = $min;
        $this->max = $max;
        $this->value = $this->clamp($default ?? $min);
        $this->step = $step;
        $this->changeValueInstruction = $changeValueInstruction;
        $this->quickInputInstruction = $quickInputInstruction;
        $this->allowEsc = $allowEsc;
    }

    public function handleKey(Key|string $key) : void
    {
        if ($this->handleCancel($key)) {
            return;
        }

        if (Key::Left === $key || Key::Right === $key) {
            $this->typed = '';
            $this->value = Key::Left === $key
                ? max($this->min, $this->value - $this->step)
                : min($this->max, $this->value + $this->step);
        } elseif (Key::Home === $key || Key::End === $key) {
            $this->typed = '';
            $this->value = Key::Home === $key ? $this->min : $this->max;
        } elseif (Key::Enter === $key) {
            $this->done = true;
        } elseif (is_string($key) && ctype_digit($key)) {
            // Quick number input: digits are collected in place and clamped
            // to the slider's range, Enter confirms as usual.
            $this->typed = substr($this->typed . $key, 0, strlen((string) $this->max));
            $this->value = $this->clamp((int) $this->typed);
        } elseif (Key::Backspace === $key && '' !== $this->typed) {
            $this->typed = substr($this->typed, 0, -1);
            if ('' !== $this->typed) {
                $this->value = $this->clamp((int) $this->typed);
            }
        }
    }

    private function clamp(int $value) : int
    {
        return min($this->max, max($this->min, $value));
    }

    public function getResult() : mixed
    {
        if ($this->cancelled) {
            return null;
        }

        return $this->value;
    }

    /**
     * Renders the slider.
     */
    public function render() : string
    {
        // Progress bar
        $range = $this->max - $this->min;
        $percentage = $range > 0 ? ($this->value - $this->min) / $range : 1.0;
        $filled = (int) (self::BAR_WIDTH * $percentage);

        $bar = Ansi::style(Ansi::CYAN, str_repeat(self::BAR_FILLED, $filled))
            . Ansi::style(Ansi::GRAY, str_repeat(self::BAR_EMPTY, self::BAR_WIDTH - $filled));

        return implode("\n", [
            $this->label,
            '',
            $bar,
            '',
            Ansi::style(Ansi::BOLD_YELLOW, (string) $this->value) . " / {$this->max}",
            '',
            Ansi::style(Ansi::GRAY, $this->changeValueInstruction ?? '← → to change the value, Enter to confirm' . $this->escHint()),
            Ansi::style(Ansi::GRAY, $this->quickInputInstruction),
        ]);
    }
}
