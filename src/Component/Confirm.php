<?php

declare(strict_types=1);

namespace ChernegaSergiy\TerminalUi\Component;

use ChernegaSergiy\TerminalUi\Terminal\Ansi;
use ChernegaSergiy\TerminalUi\Terminal\Key;

/**
 * An interactive yes/no confirmation prompt for terminal applications.
 */
class Confirm extends AbstractComponent
{
    private bool $value;
    private string $yes;
    private string $no;
    private ?string $instruction;

    /**
     * @param string      $label       The question/prompt to confirm.
     * @param bool        $default     The initial selection (true for yes, false for no).
     * @param string      $yes         Custom label for the affirmative option.
     * @param string      $no          Custom label for the negative option.
     * @param string|null $instruction Navigation instructions shown below the options; a default is shown when null.
     * @param bool        $allowEsc    Whether Esc cancels the confirmation.
     */
    public function __construct(
        string $label,
        bool $default = true,
        string $yes = 'Yes',
        string $no = 'No',
        ?string $instruction = null,
        bool $allowEsc = false
    ) {
        parent::__construct($label);
        $this->value = $default;
        $this->yes = $yes;
        $this->no = $no;
        $this->instruction = $instruction;
        $this->allowEsc = $allowEsc;
    }

    public function handleKey(Key|string $key) : void
    {
        if ($this->handleCancel($key)) {
            return;
        }

        if (Key::Left === $key || Key::Up === $key) {
            $this->value = true;
        } elseif (Key::Right === $key || Key::Down === $key) {
            $this->value = false;
        } elseif (Key::Tab === $key || ' ' === $key) {
            $this->value = ! $this->value;
        } elseif (Key::Enter === $key) {
            $this->done = true;
        } elseif (is_string($key)) {
            $lowerKey = mb_strtolower($key);
            $firstYes = mb_substr(mb_strtolower($this->yes), 0, 1);
            $firstNo = mb_substr(mb_strtolower($this->no), 0, 1);

            if ('y' === $lowerKey) {
                $this->value = true;
            } elseif ('n' === $lowerKey) {
                $this->value = false;
            } elseif ('' !== $firstYes && $lowerKey === $firstYes) {
                $this->value = true;
            } elseif ('' !== $firstNo && $lowerKey === $firstNo) {
                $this->value = false;
            }
        }
    }

    public function getResult() : ?bool
    {
        if ($this->cancelled) {
            return null;
        }

        return $this->value;
    }

    public function getValue() : bool
    {
        return $this->value;
    }

    public function getYes() : string
    {
        return $this->yes;
    }

    public function getNo() : string
    {
        return $this->no;
    }

    public function getInstruction() : string
    {
        return $this->instruction ?? 'Use ← → / y/n to select, Enter to confirm' . $this->escHint();
    }

    public function render() : string
    {
        $yesFormatted = $this->value
            ? Ansi::style(Ansi::BOLD_GREEN, "● {$this->yes}")
            : Ansi::style(Ansi::GRAY, "○ {$this->yes}");

        $noFormatted = ! $this->value
            ? Ansi::style(Ansi::BOLD_RED, "● {$this->no}")
            : Ansi::style(Ansi::GRAY, "○ {$this->no}");

        $choices = "{$yesFormatted}  {$noFormatted}";

        $lines = [
            $this->label,
            '',
            $choices,
        ];

        $instruction = $this->getInstruction();
        if ('' !== $instruction) {
            $lines[] = '';
            $lines[] = Ansi::style(Ansi::GRAY, $instruction);
        }

        return implode("\n", $lines);
    }
}
