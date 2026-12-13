<?php

declare(strict_types=1);

namespace ChernegaSergiy\TerminalUi\Component;

use ChernegaSergiy\TerminalUi\Terminal\Ansi;
use ChernegaSergiy\TerminalUi\Terminal\Key;

/**
 * A component that manages a collection of other components, allowing navigation and submission.
 */
class Form extends AbstractComponent
{
    /** @var list<Component> The fields in the order they are shown. */
    private array $components = [];
    /** @var list<string> The name of each field, in the same order as $components. */
    private array $names = [];
    private int $focusedIndex = 0;
    private bool $submitFailed = false;

    /**
     * Form constructor.
     *
     * @param  string                    $title    The title of the form.
     * @param  array<string, Component>  $fields   The fields keyed by name; the name is the key of the field in getResult().
     * @param  bool                      $allowEsc Whether Esc cancels the whole form.
     * @throws \InvalidArgumentException If a field is not keyed by a non-empty string name.
     */
    public function __construct(string $title, array $fields = [], bool $allowEsc = false)
    {
        parent::__construct($title);
        $this->allowEsc = $allowEsc;

        foreach ($fields as $name => $component) {
            if (! is_string($name)) {
                throw new \InvalidArgumentException('Form fields must be keyed by name, e.g. [\'age\' => $input]; use add() for numeric names.');
            }
            $this->add($name, $component);
        }
    }

    /**
     * Adds a field to the end of the form.
     *
     * @param  string                    $name      The name of the field: its key in the form's result.
     * @param  Component                 $component The component that collects the value.
     * @throws \InvalidArgumentException If the name is empty or already used by another field.
     */
    public function add(string $name, Component $component) : static
    {
        if ('' === $name) {
            throw new \InvalidArgumentException('A form field needs a non-empty name.');
        }
        if (in_array($name, $this->names, true)) {
            throw new \InvalidArgumentException("The form already has a field named '{$name}'.");
        }

        // Esc belongs to the form here, so a textarea must not offer it for submitting.
        if ($this->allowEsc && $component instanceof Textarea) {
            $component->allowEsc();
        }

        $this->names[] = $name;
        $this->components[] = $component;

        return $this;
    }

    public function handleKey(Key|string $key) : void
    {
        if ($this->handleCancel($key)) {
            return;
        }

        $this->submitFailed = false;

        $current_component = $this->components[$this->focusedIndex] ?? null;
        if (null === $current_component) {
            $this->done = empty($this->components);
            return;
        }

        if ($current_component instanceof Textarea) {
            if (Key::Tab === $key) {
                $this->focusedIndex = ($this->focusedIndex + 1) % count($this->components);
                return;
            }

            if (Key::Down === $key) {
                [$row] = $current_component->getCursorRowAndCol();
                if ($row >= $current_component->getLineCount() - 1) {
                    $this->focusedIndex = ($this->focusedIndex + 1) % count($this->components);
                    return;
                }
            } elseif (Key::Up === $key) {
                [$row] = $current_component->getCursorRowAndCol();
                if (0 === $row) {
                    $this->focusedIndex = ($this->focusedIndex - 1 + count($this->components)) % count($this->components);
                    return;
                }
            }

            if (! $this->passKey($current_component, $key)) {
                return;
            }

            if ($current_component->isDone() && $current_component->isValid()) {
                if ($this->focusedIndex === count($this->components) - 1) {
                    if ($this->isValid()) {
                        $this->done = true;
                    } else {
                        $this->submitFailed = true;
                        $this->focusFirstInvalid();
                    }
                } else {
                    $this->focusedIndex = ($this->focusedIndex + 1) % count($this->components);
                }
            }
            return;
        }

        if (Key::Down === $key || Key::Tab === $key) {
            // Move focus to the next component
            $this->focusedIndex = ($this->focusedIndex + 1) % count($this->components);
        } elseif (Key::Up === $key) {
            // Move focus to the previous component
            $this->focusedIndex = ($this->focusedIndex - 1 + count($this->components)) % count($this->components);
        } elseif (Key::Enter === $key) {
            if (! $this->passKey($current_component, $key)) {
                return;
            }

            if ($current_component->isValid()) {
                // If current component is valid, try to move to the next or submit
                if ($this->focusedIndex === count($this->components) - 1) {
                    // If it's the last component, check if the whole form is valid
                    if ($this->isValid()) {
                        $this->done = true;
                    } else {
                        // Do not submit: send the user to the first field that needs fixing.
                        $this->submitFailed = true;
                        $this->focusFirstInvalid();
                    }
                } else {
                    // Move to the next component
                    $this->focusedIndex = ($this->focusedIndex + 1) % count($this->components);
                }
            }
            // If current component is not valid, focus remains on it.
        } else {
            // Pass other keys to the currently focused component
            $this->passKey($current_component, $key);
        }
    }

    /**
     * Passes a key to a field. A field that gets cancelled cancels the whole form.
     *
     * @return bool False if the form has been cancelled.
     */
    private function passKey(Component $component, Key|string $key) : bool
    {
        $component->handleKey($key);

        if ($component instanceof AbstractComponent && $component->isCancelled()) {
            $this->cancelled = true;
            $this->done = true;
        }

        return ! $this->cancelled;
    }

    private function focusFirstInvalid() : void
    {
        foreach ($this->components as $index => $component) {
            if (! $component->isValid()) {
                $this->focusedIndex = (int) $index;
                return;
            }
        }
    }

    public function isValid() : bool
    {
        foreach ($this->components as $component) {
            if (! $component->isValid()) {
                return false;
            }
        }
        return true;
    }

    public function getResult() : mixed
    {
        if ($this->cancelled) {
            return null;
        }

        $results = [];
        foreach ($this->components as $index => $component) {
            $name = $this->names[$index] ?? (string) $index;
            $results[$name] = $component->getResult();
        }
        return $results;
    }

    public function render() : string
    {
        $lines = [Ansi::style(Ansi::BOLD_CYAN, $this->label), ''];

        foreach ($this->components as $index => $component) {
            // The marker sits on the first line of the focused field; the rest is aligned under it.
            $marker = $index === $this->focusedIndex ? Ansi::style(Ansi::BOLD_YELLOW, '▶') . ' ' : '  ';

            foreach (explode("\n", $component->render()) as $i => $line) {
                $lines[] = '' === $line ? '' : (0 === $i ? $marker : '  ') . $line;
            }
            $lines[] = '';
        }

        $lines[] = Ansi::style(Ansi::GRAY, 'Use ↑↓/Tab to navigate, Enter to confirm and move on' . $this->escHint());
        if ($this->submitFailed) {
            $lines[] = Ansi::style(Ansi::RED, '✗ Please fix the errors in the form.');
        }

        return implode("\n", $lines);
    }
}
