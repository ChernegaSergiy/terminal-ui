<?php

declare(strict_types=1);

namespace ChernegaSergiy\TerminalUi\Component;

use ChernegaSergiy\TerminalUi\Terminal\Ansi;
use ChernegaSergiy\TerminalUi\Terminal\Key;

/**
 * Provides an interactive menu for terminal applications.
 */
class Menu extends AbstractComponent
{
    /**
     * @var list<string>
     */
    private array $items;
    private int $selected = 0;
    private ?string $navigationInstruction;

    /**
     * Menu constructor.
     *
     * @param string        $title                 The title of the menu.
     * @param array<string> $items                 An array of menu items (strings).
     * @param string|null   $navigationInstruction Instructions displayed below the items; a default is shown when null.
     * @param bool          $allowEsc              Whether Esc cancels the menu.
     */
    public function __construct(
        string $title,
        array $items,
        ?string $navigationInstruction = null,
        bool $allowEsc = true
    ) {
        parent::__construct($title);
        $this->allowEsc = $allowEsc;
        $this->items = array_values($items);
        $this->navigationInstruction = $navigationInstruction;
    }

    public function handleKey(Key|string $key) : void
    {
        if ($this->handleCancel($key)) {
            return;
        }

        if (Key::Up === $key && $this->selected > 0) {
            $this->selected--;
        } elseif (Key::Down === $key && $this->selected < count($this->items) - 1) {
            $this->selected++;
        } elseif (Key::Home === $key) {
            $this->selected = 0;
        } elseif (Key::End === $key) {
            $this->selected = max(0, count($this->items) - 1);
        } elseif (Key::Enter === $key) {
            $this->done = true;
        }
    }

    /**
     * @return int|null The index of the chosen item, or null if the menu was cancelled with ESC.
     */
    public function getResult() : ?int
    {
        return $this->cancelled ? null : $this->selected;
    }

    /**
     * Renders the menu.
     */
    public function render() : string
    {
        $lines = [Ansi::style(Ansi::BOLD_CYAN, $this->label), ''];

        foreach ($this->items as $index => $item) {
            $lines[] = $index === $this->selected
                ? Ansi::style(Ansi::BOLD_GREEN, "▶ {$item}")
                : "  {$item}";
        }

        $lines[] = '';
        $lines[] = Ansi::style(Ansi::GRAY, $this->navigationInstruction ?? 'Use ↑↓ to navigate, Enter to select' . $this->escHint());

        return implode("\n", $lines);
    }
}
